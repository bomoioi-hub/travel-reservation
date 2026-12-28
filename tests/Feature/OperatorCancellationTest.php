<?php

namespace Tests\Feature;

use App\Enums\BookingEvent;
use App\Enums\BookingStatus;
use App\Enums\ReviewStatus;
use App\Enums\RoleName;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\CancellationRequest;
use App\Models\Flight;
use App\Models\RoomType;
use App\Models\User;
use App\Notifications\BookingNotification;
use App\Services\BookingService;
use App\Services\Settings;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OperatorCancellationTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $owner;

    private Flight $flight;

    private RoomType $room;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->travelTo('2027-01-04 03:00:00');
        $this->seed(RbacSeeder::class);
        app(Settings::class)->update([Settings::BANK_NAME => 'Bank A', Settings::ACCOUNT_NUMBER => '123', Settings::ACCOUNT_HOLDER => 'PT Travel']);
        $this->customer = User::factory()->create();
        $this->owner = User::factory()->role(RoleName::Owner)->create();
        $this->flight = Flight::factory()->create();
        $this->room = RoomType::factory()->create();
    }

    /**
     * Penerbangan 1.200.000, dan bila diminta satu malam hotel 500.000.
     */
    private function booking(bool $withRoom = true, bool $confirmed = true): Booking
    {
        $lines = ['f' => ['type' => 'flight', 'id' => $this->flight->id, 'quantity' => 1, 'starts_on' => null, 'ends_on' => null]];

        if ($withRoom) {
            $lines['r'] = ['type' => 'room_type', 'id' => $this->room->id, 'quantity' => 1, 'starts_on' => '2027-01-14', 'ends_on' => '2027-01-15'];
        }

        $service = app(BookingService::class);
        $booking = $service->create($this->customer, $lines, array_map(fn () => ['A'], $lines), $withRoom ? 1_700_000 : 1_200_000);
        $service->submitPayment($booking, 'x.jpg');

        if ($confirmed) {
            $service->approvePayment($booking->payments()->firstOrFail(), $this->owner);
        }

        return $booking->fresh();
    }

    private function flightItem(Booking $booking): BookingItem
    {
        return $booking->items()->where('bookable_type', 'flight')->firstOrFail();
    }

    private function sent(User $user, BookingEvent $event): int
    {
        return Notification::sent($user, BookingNotification::class, fn (BookingNotification $notification) => $notification->event === $event)->count();
    }

    public function test_only_the_operators_part_is_cancelled(): void
    {
        $booking = $this->booking();
        $item = $this->flightItem($booking);
        $this->actingAs($this->flight->operator);
        $this->get(route('bookings.assigned'))->assertSee('Ajukan batal');
        $this->get(route('bookings.assigned.cancel', $item))->assertOk()->assertSee('Batalkan seluruh penerbangan ini');
        $this->post(route('bookings.assigned.cancel.store', $item), [])->assertSessionHasErrors('reason');
        $this->post(route('bookings.assigned.cancel.store', $item), ['reason' => 'Pesawat rusak'])->assertRedirect(route('bookings.assigned'));
        $this->post(route('bookings.assigned.cancel.store', $item), ['reason' => 'Lagi'])->assertSessionHasErrors('booking');
        $this->get(route('bookings.assigned'))->assertSee('Pembatalan diperiksa Owner')->assertDontSee('Ajukan batal');
        $this->assertTrue($this->flight->fresh()->is_active);
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertSame(1, $this->sent($this->owner, BookingEvent::OperatorCancellationRequested));

        $this->actingAs($this->customer)->get(route('bookings.show', $booking))->assertOk()->assertDontSee('Pesawat rusak');
        $this->post(route('bookings.request-cancellation', $booking), ['reason' => 'x'])->assertSessionHasErrors('booking');

        $request = CancellationRequest::firstOrFail();
        $this->actingAs($this->owner)->get(route('admin.bookings.show', $booking))->assertSee('Pesawat rusak')->assertSee('Pembatalan dari operator');
        $this->post(route('admin.cancellations.decide', $request), ['decision' => 'approve', 'decision_note' => 'Dana kursi dikembalikan'])->assertSessionHasNoErrors();

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertSame(0, $this->flight->fresh()->seats_booked);
        $this->assertSame(2, $this->room->availableUnits('2027-01-14', '2027-01-15'));
        $this->assertSame(1, $this->sent($this->customer, BookingEvent::ItemCancelled));
        $this->assertSame(1, $this->sent($this->flight->operator, BookingEvent::ItemCancelled));
        $this->assertSame(0, $this->sent($this->room->hotel->operator, BookingEvent::ItemCancelled));
        $this->actingAs($this->customer)->get(route('bookings.show', $booking))->assertSee('Dana kursi dikembalikan')->assertSee('Rp500.000');

        $report = $this->actingAs($this->owner)->get(route('admin.reports.index'))->assertOk();
        $this->assertSame(['received' => 1_700_000, 'received_count' => 1, 'cancelled' => 1_200_000, 'cancelled_count' => 1, 'net' => 500_000], $report->viewData('summary'));
        $this->assertSame(0, $report->viewData('types')['flight']['net']);
        $this->assertSame(500_000, $report->viewData('types')['room_type']['net']);
        $this->assertStringContainsString('Pembatalan operator', $this->get(route('admin.reports.export'))->streamedContent());
    }

    public function test_customer_cancelling_the_rest_does_not_release_or_count_twice(): void
    {
        $booking = $this->booking();
        $service = app(BookingService::class);
        $service->requestItemCancellation($this->flightItem($booking), $this->flight->operator, 'Batal');
        $service->decideCancellation(CancellationRequest::firstOrFail(), $this->owner, true, 'Ya');
        $this->flight->refresh()->reserve(3, '', '');

        $service->requestCancellation($booking->fresh(), 'Tidak jadi');
        $service->decideCancellation(CancellationRequest::latest('id')->firstOrFail(), $this->owner, true, 'Ya');

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertSame(3, $this->flight->fresh()->seats_booked);
        $this->assertSame(3, $this->room->availableUnits('2027-01-14', '2027-01-15'));
        $summary = $this->actingAs($this->owner)->get(route('admin.reports.index'))->viewData('summary');
        $this->assertSame(1_700_000, $summary['cancelled']);
        $this->assertSame(0, $summary['net']);
    }

    public function test_booking_is_cancelled_when_no_part_remains(): void
    {
        $booking = $this->booking(withRoom: false);
        $service = app(BookingService::class);
        $service->requestItemCancellation($this->flightItem($booking), $this->flight->operator, 'Batal');
        $service->decideCancellation(CancellationRequest::firstOrFail(), $this->owner, true, 'Ya');

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
    }

    public function test_whole_flight_is_requested_and_decided_together(): void
    {
        $first = $this->booking();
        $second = $this->booking(withRoom: false);
        $unreviewed = $this->booking(withRoom: false, confirmed: false);
        $this->actingAs($this->flight->operator)
            ->post(route('bookings.assigned.cancel.store', $this->flightItem($first)), ['reason' => 'Cuaca', 'whole_product' => 1])
            ->assertSessionHas('status', fn (string $status) => str_contains($status, '2 pesanan diajukan') && str_contains($status, '1 yang menunggu validasi'));

        $this->assertFalse($this->flight->fresh()->is_active);
        $this->assertSame(2, CancellationRequest::count());
        $this->assertSame(1, $this->sent($this->owner, BookingEvent::OperatorCancellationRequested));

        $request = $first->cancellationRequests()->firstOrFail();
        $this->actingAs($this->owner)->get(route('admin.bookings.show', $first))->assertSee('1 pengajuan lain untuk produk yang sama');
        $this->post(route('admin.cancellations.decide', $request), ['decision' => 'approve', 'decision_note' => 'Cuaca', 'whole_product' => 1])->assertSessionHasNoErrors();

        $this->assertSame(0, CancellationRequest::where('status', ReviewStatus::Pending)->count());
        $this->assertSame(BookingStatus::Confirmed, $first->fresh()->status);
        $this->assertSame(BookingStatus::Cancelled, $second->fresh()->status);
        $this->assertSame(BookingStatus::WaitingForValidation, $unreviewed->fresh()->status);
        $this->assertSame(1, $this->flight->fresh()->seats_booked);
    }

    public function test_rejection_keeps_the_order_and_allows_a_new_request(): void
    {
        $booking = $this->booking();
        $item = $this->flightItem($booking);
        $service = app(BookingService::class);
        $service->requestItemCancellation($item, $this->flight->operator, 'Batal');
        $service->decideCancellation(CancellationRequest::firstOrFail(), $this->owner, false, 'Cari pesawat lain');

        $this->assertSame(1, $this->flight->fresh()->seats_booked);
        $this->assertFalse($item->fresh()->isCancelled());
        $this->actingAs($this->flight->operator)->get(route('bookings.assigned'))->assertSee('Cari pesawat lain')->assertSee('Ajukan batal');
        $this->actingAs($this->customer)->get(route('bookings.show', $booking))->assertDontSee('Cari pesawat lain');
        $service->requestItemCancellation($item->fresh(), $this->flight->operator, 'Tetap batal');
        $this->assertSame(2, CancellationRequest::count());
    }

    public function test_operator_cannot_touch_other_orders_or_wrong_states(): void
    {
        $booking = $this->booking();
        $item = $this->flightItem($booking);
        $other = User::factory()->role(RoleName::FlightOperator)->create();
        $this->actingAs($other)->get(route('bookings.assigned.cancel', $item))->assertNotFound();
        $this->post(route('bookings.assigned.cancel.store', $item), ['reason' => 'x'])->assertNotFound();
        $this->actingAs($this->customer)->post(route('bookings.assigned.cancel.store', $item), ['reason' => 'x'])->assertForbidden();

        $unreviewed = $this->flightItem($this->booking(withRoom: false, confirmed: false));
        $this->actingAs($this->flight->operator)->get(route('bookings.assigned.cancel', $unreviewed))->assertOk()->assertSee('masih divalidasi');
        $this->post(route('bookings.assigned.cancel.store', $unreviewed), ['reason' => 'x'])->assertSessionHasErrors('booking');

        $this->travelTo('2027-01-14 20:00:00');
        $this->assertFalse($item->fresh()->canOperatorCancel());
        $this->assertFalse($unreviewed->fresh()->canWithdrawProduct());
        $this->assertSame(0, CancellationRequest::count());
    }

    public function test_booking_completes_based_on_the_remaining_parts(): void
    {
        $this->room->update(['rooms_total' => 5]);
        $booking = $this->booking();
        $hotelItem = $booking->items()->where('bookable_type', 'room_type')->firstOrFail();
        $service = app(BookingService::class);
        $service->requestItemCancellation($hotelItem, $this->room->hotel->operator, 'Tutup');
        $service->decideCancellation(CancellationRequest::firstOrFail(), $this->owner, true, 'Ya');
        $this->assertTrue($this->room->fresh()->is_active);

        // Hotel berakhir tanggal 15, tetapi sudah batal; penerbangan berakhir tanggal 14.
        $this->travelTo('2027-01-15 02:00:00');
        $service->syncDue();
        $this->assertSame(BookingStatus::Completed, $booking->fresh()->status);
    }

    private function withdrawFlight(Booking $booking): void
    {
        $this->actingAs($this->flight->operator)
            ->post(route('bookings.assigned.cancel.store', $this->flightItem($booking)), ['reason' => 'Cuaca buruk', 'whole_product' => 1])
            ->assertSessionHasNoErrors();
    }

    public function test_withdrawing_a_flight_cancels_unpaid_bookings_entirely(): void
    {
        $confirmed = $this->booking(withRoom: false);
        $service = app(BookingService::class);
        $unpaid = $service->create($this->customer, [
            'f' => ['type' => 'flight', 'id' => $this->flight->id, 'quantity' => 1, 'starts_on' => null, 'ends_on' => null],
            'r' => ['type' => 'room_type', 'id' => $this->room->id, 'quantity' => 1, 'starts_on' => '2027-01-14', 'ends_on' => '2027-01-15'],
        ], ['f' => ['A'], 'r' => ['A']], 1_700_000);

        $this->withdrawFlight($confirmed);

        $this->assertSame(BookingStatus::Cancelled, $unpaid->fresh()->status);
        $this->assertSame(1, $this->flight->fresh()->seats_booked);
        $this->assertSame(3, $this->room->availableUnits('2027-01-14', '2027-01-15'));
        $this->assertSame(1, $this->sent($this->customer, BookingEvent::ProductWithdrawn));
        $this->assertSame(BookingStatus::Confirmed, $confirmed->fresh()->status);
    }

    public function test_approving_a_flagged_payment_opens_the_cancellation_automatically(): void
    {
        $booking = $this->booking(confirmed: false);
        $this->withdrawFlight($booking);
        $this->assertSame(BookingStatus::WaitingForValidation, $booking->fresh()->status);
        $this->assertSame(0, CancellationRequest::count());
        $this->assertFalse($this->flightItem($booking)->canWithdrawProduct());

        $this->actingAs($this->owner)->get(route('admin.bookings.show', $booking))->assertSee('Operator sudah membatalkan produk ini')->assertSee('Cuaca buruk');
        $this->post(route('admin.payments.approve', $booking->payments()->firstOrFail()))->assertSessionHas('status', fn (string $status) => str_contains($status, 'Putuskan juga'));

        $request = CancellationRequest::firstOrFail();
        $this->assertSame(ReviewStatus::Pending, $request->status);
        $this->assertSame($this->flight->operator_id, $request->requested_by);
        app(BookingService::class)->decideCancellation($request, $this->owner, true, 'Ya');
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertSame(500_000, $this->get(route('admin.reports.index'))->viewData('summary')['net']);
    }

    public function test_rejecting_a_flagged_payment_cancels_instead_of_asking_to_pay_again(): void
    {
        $booking = $this->booking(confirmed: false);
        $this->withdrawFlight($booking);
        $this->actingAs($this->owner)->post(route('admin.payments.reject', $booking->payments()->firstOrFail()), ['review_note' => 'Palsu'])->assertSessionHasNoErrors();

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertSame(0, $this->flight->fresh()->seats_booked);
        $this->assertSame(0, $this->sent($this->customer, BookingEvent::PaymentRejected));
        $this->assertSame(1, $this->sent($this->customer, BookingEvent::ProductWithdrawn));
    }

    public function test_owner_keeping_the_flight_clears_the_flags(): void
    {
        $confirmed = $this->booking(withRoom: false);
        $waiting = $this->booking(withRoom: false, confirmed: false);
        $this->withdrawFlight($confirmed);
        $this->assertTrue($this->flightItem($waiting)->isWithdrawn());

        app(BookingService::class)->decideCancellation(CancellationRequest::firstOrFail(), $this->owner, false, 'Tetap terbang');

        $this->assertFalse($this->flightItem($waiting)->isWithdrawn());
        app(BookingService::class)->approvePayment($waiting->payments()->firstOrFail(), $this->owner);
        $this->assertSame(1, CancellationRequest::count());
    }
}
