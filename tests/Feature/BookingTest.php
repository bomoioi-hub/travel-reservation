<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\ReviewStatus;
use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Flight;
use App\Models\RoomType;
use App\Models\TourDeparture;
use App\Models\User;
use App\Services\Cart;
use App\Services\Settings;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-01-04 03:00:00');
        $this->seed(RbacSeeder::class);
        app(Settings::class)->update([Settings::BANK_NAME => 'Bank A', Settings::ACCOUNT_NUMBER => '123', Settings::ACCOUNT_HOLDER => 'PT Travel']);
        $this->customer = User::factory()->create();
        $this->owner = User::factory()->role(RoleName::Owner)->create();
    }

    private function book(Flight $flight, int $quantity = 2): Booking
    {
        $this->actingAs($this->customer);
        $this->post(route('cart.store'), ['type' => 'flight', 'id' => $flight->id, 'quantity' => $quantity])->assertRedirect(route('cart.index'));
        $this->post(route('bookings.store'), [
            'expected_total' => $flight->price * $quantity,
            'guests' => ["flight-{$flight->id}" => array_fill(0, $quantity, 'Penumpang')],
        ])->assertSessionHasNoErrors();

        return Booking::latest('id')->firstOrFail();
    }

    private function pay(Booking $booking): void
    {
        $this->actingAs($this->customer)
            ->post(route('bookings.pay', $booking), ['proof' => UploadedFile::fake()->image('bukti.jpg')])
            ->assertSessionHasNoErrors();
    }

    public function test_guest_fills_cart_and_one_booking_covers_several_products(): void
    {
        $flight = Flight::factory()->create();
        $room = RoomType::factory()->create();
        $departure = TourDeparture::factory()->create();

        $this->post(route('cart.store'), ['type' => 'flight', 'id' => $flight->id, 'quantity' => 2])->assertSessionHasNoErrors();
        $this->post(route('cart.store'), ['type' => 'room_type', 'id' => $room->id, 'quantity' => 1, 'starts_on' => '2027-01-14', 'ends_on' => '2027-01-16'])->assertSessionHasNoErrors();
        $this->post(route('cart.store'), ['type' => 'tour_departure', 'id' => $departure->id, 'quantity' => 1])->assertSessionHasNoErrors();
        $this->get(route('cart.index'))->assertOk()->assertSee('Masuk untuk memesan');
        $this->get(route('bookings.checkout'))->assertRedirect(route('login'));

        $this->post(route('login.store'), ['email' => $this->customer->email, 'password' => 'password']);
        $this->get(route('cart.index'))->assertOk()->assertSee('Rp4.300.000');
        $roomKey = "room_type-{$room->id}-2027-01-14-2027-01-16";
        $payload = ['expected_total' => 4_300_000, 'guests' => ["flight-{$flight->id}" => ['Ani', 'Budi'], $roomKey => ['Ani'], "tour_departure-{$departure->id}" => ['Budi']]];

        $this->post(route('bookings.store'), [...$payload, 'guests' => ["flight-{$flight->id}" => ['Ani']]])->assertSessionHasErrors(["guests.flight-{$flight->id}", "guests.{$roomKey}"]);
        $this->post(route('bookings.store'), $payload)->assertSessionHasNoErrors();

        $booking = Booking::firstOrFail();
        $this->assertSame(BookingStatus::WaitingForPayment, $booking->status);
        $this->assertSame(4_300_000, $booking->total);
        $this->assertSame('2027-01-04 04:00:00', $booking->expires_at->toDateTimeString());
        $this->assertCount(3, $booking->items);
        $this->assertSame(2, $flight->fresh()->seats_booked);
        $this->assertSame(2, $room->availableUnits('2027-01-14', '2027-01-16'));
        $this->assertSame(1, $departure->fresh()->quota_booked);
        $this->assertSame(0, app(Cart::class)->count());
        $this->get(route('bookings.show', $booking))->assertOk()->assertSee('PT Travel');
        $this->get(route('bookings.index'))->assertSee($booking->code);
        $this->get(route('dashboard'))->assertSee($booking->code);

        $flight->update(['price' => 9_999_999]);
        $this->assertSame(4_300_000, $booking->fresh()->total);
    }

    public function test_cart_rejects_unavailable_or_invalid_choices(): void
    {
        $flight = Flight::factory()->create(['seats_total' => 1]);
        $room = RoomType::factory()->create();

        $this->post(route('cart.store'), ['type' => 'flight', 'id' => $flight->id, 'quantity' => 2])->assertSessionHasErrors('booking');
        $this->post(route('cart.store'), ['type' => 'user', 'id' => 1, 'quantity' => 1])->assertSessionHasErrors('type');
        $this->post(route('cart.store'), ['type' => 'flight', 'id' => $flight->id, 'quantity' => 0])->assertSessionHasErrors('quantity');
        $this->post(route('cart.store'), ['type' => 'flight', 'id' => 999, 'quantity' => 1])->assertSessionHasErrors('booking');
        $this->post(route('cart.store'), ['type' => 'room_type', 'id' => $room->id, 'quantity' => 1])->assertSessionHasErrors(['starts_on', 'ends_on']);
        $this->post(route('cart.store'), ['type' => 'room_type', 'id' => $room->id, 'quantity' => 1, 'starts_on' => '2027-01-03', 'ends_on' => '2027-01-05'])->assertSessionHasErrors('starts_on');
        $this->post(route('cart.store'), ['type' => 'room_type', 'id' => $room->id, 'quantity' => 1, 'starts_on' => '2027-01-10', 'ends_on' => '2027-03-10'])->assertSessionHasErrors('ends_on');
        $this->assertSame(0, app(Cart::class)->count());
    }

    public function test_overlapping_stays_in_one_cart_cannot_exceed_the_rooms(): void
    {
        $room = RoomType::factory()->create(['rooms_total' => 1]);
        $this->actingAs($this->customer);
        $this->post(route('cart.store'), ['type' => 'room_type', 'id' => $room->id, 'quantity' => 1, 'starts_on' => '2027-01-10', 'ends_on' => '2027-01-12']);
        $this->post(route('cart.store'), ['type' => 'room_type', 'id' => $room->id, 'quantity' => 1, 'starts_on' => '2027-01-11', 'ends_on' => '2027-01-13']);

        $this->post(route('bookings.store'), ['expected_total' => 2_000_000, 'guests' => [
            "room_type-{$room->id}-2027-01-10-2027-01-12" => ['A'], "room_type-{$room->id}-2027-01-11-2027-01-13" => ['B'],
        ]])->assertSessionHasErrors('booking');

        $this->assertSame(0, Booking::count());
        $this->assertSame(1, $room->availableUnits('2027-01-10', '2027-01-13'));
    }

    public function test_checkout_stops_when_price_changed_or_stock_ran_out(): void
    {
        $flight = Flight::factory()->create(['seats_total' => 2]);
        $this->actingAs($this->customer)->post(route('cart.store'), ['type' => 'flight', 'id' => $flight->id, 'quantity' => 2]);
        $payload = ['expected_total' => 2_400_000, 'guests' => ["flight-{$flight->id}" => ['A', 'B']]];

        $flight->update(['price' => 1_300_000]);
        $this->post(route('bookings.store'), $payload)->assertSessionHasErrors('booking');
        $this->assertSame(0, $flight->fresh()->seats_booked);

        $flight->update(['price' => 1_200_000]);
        $flight->reserve(1, '', '');
        $this->post(route('bookings.store'), $payload)->assertSessionHasErrors('booking');
        $this->assertSame(1, $flight->fresh()->seats_booked);
        $this->assertSame(0, Booking::count());
    }

    public function test_booking_is_closed_until_a_bank_account_is_set(): void
    {
        app(Settings::class)->update([Settings::ACCOUNT_NUMBER => '']);
        $flight = Flight::factory()->create();
        $this->actingAs($this->customer)->post(route('cart.store'), ['type' => 'flight', 'id' => $flight->id, 'quantity' => 1]);

        $this->post(route('bookings.store'), ['expected_total' => $flight->price, 'guests' => ["flight-{$flight->id}" => ['A']]])->assertSessionHasErrors('booking');
        $this->assertSame(0, Booking::count());
    }

    public function test_unpaid_booking_expires_and_returns_stock_without_a_scheduler(): void
    {
        $flight = Flight::factory()->create();
        $booking = $this->book($flight);

        $this->travel(59)->minutes();
        $this->get(route('bookings.show', $booking))->assertSee('Menunggu pembayaran');
        $this->travel(2)->minutes();
        $this->get(route('bookings.show', $booking))->assertSee('Kedaluwarsa')->assertDontSee('Unggah bukti bayar');

        $this->assertSame(BookingStatus::Expired, $booking->fresh()->status);
        $this->assertSame(0, $flight->fresh()->seats_booked);
        $this->assertNull(AuditLog::where('action', 'booking.expired')->firstOrFail()->user_id);
        $this->post(route('bookings.pay', $booking), ['proof' => UploadedFile::fake()->image('b.jpg')])->assertSessionHasErrors('booking');
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_upload_stops_the_timer_and_owner_confirms(): void
    {
        $flight = Flight::factory()->create();
        $booking = $this->book($flight);
        $this->post(route('bookings.pay', $booking), ['proof' => UploadedFile::fake()->create('skrip.php', 1, 'text/x-php')])->assertSessionHasErrors('proof');
        $this->pay($booking);

        $this->travel(5)->hours();
        $this->artisan('bookings:sync')->assertSuccessful();
        $this->assertSame(BookingStatus::WaitingForValidation, $booking->fresh()->status);
        $this->post(route('bookings.cancel', $booking))->assertSessionHasErrors('booking');

        $payment = $booking->payments()->firstOrFail();
        $this->assertSame($booking->total, $payment->amount);
        $this->actingAs($this->owner)->get(route('dashboard'))->assertSee('1 bukti bayar');
        $this->get(route('admin.bookings.index', ['status' => 'WAITING_FOR_VALIDATION']))->assertSee($booking->code);
        $this->get(route('admin.bookings.show', $booking))->assertOk()->assertSee('Setujui pembayaran');
        $this->get(route('payments.proof', $payment))->assertOk();
        $this->post(route('admin.payments.approve', $payment))->assertSessionHasNoErrors();
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->post(route('admin.payments.reject', $payment), ['review_note' => 'x'])->assertSessionHasErrors('booking');
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    public function test_rejected_proof_gives_a_new_deadline(): void
    {
        $booking = $this->book(Flight::factory()->create());
        $this->pay($booking);
        $this->travel(3)->hours();
        $payment = $booking->payments()->firstOrFail();

        $this->actingAs($this->owner)->post(route('admin.payments.reject', $payment), [])->assertSessionHasErrors('review_note');
        $this->post(route('admin.payments.reject', $payment), ['review_note' => 'Nominal kurang'])->assertSessionHasNoErrors();

        $this->assertSame(BookingStatus::WaitingForPayment, $booking->fresh()->status);
        $this->assertTrue($booking->fresh()->expires_at->equalTo(now()->addHour()));
        $this->actingAs($this->customer)->get(route('bookings.show', $booking))->assertSee('Nominal kurang');
        $this->pay($booking);
        $this->assertSame(2, $booking->payments()->count());
    }

    public function test_unpaid_booking_can_be_cancelled_directly_once(): void
    {
        $flight = Flight::factory()->create();
        $booking = $this->book($flight);

        $this->post(route('bookings.request-cancellation', $booking), ['reason' => 'x'])->assertSessionHasErrors('booking');
        $this->post(route('bookings.cancel', $booking))->assertSessionHasNoErrors();
        $this->post(route('bookings.cancel', $booking))->assertSessionHasErrors('booking');

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertSame(0, $flight->fresh()->seats_booked);
    }

    public function test_paid_booking_is_cancelled_only_after_the_owner_agrees(): void
    {
        $flight = Flight::factory()->create();
        $booking = $this->book($flight);
        $this->pay($booking);
        $this->post(route('bookings.request-cancellation', $booking), ['reason' => 'Sakit'])->assertSessionHasNoErrors();
        $this->post(route('bookings.request-cancellation', $booking), ['reason' => 'Lagi'])->assertSessionHasErrors('booking');
        $this->assertSame(BookingStatus::WaitingForValidation, $booking->fresh()->status);

        $request = $booking->cancellationRequests()->firstOrFail();
        $this->post(route('admin.cancellations.decide', $request), ['decision' => 'approve', 'decision_note' => 'x'])->assertForbidden();
        $this->actingAs($this->owner)->get(route('admin.bookings.index', ['pembatalan' => 1]))->assertSee($booking->code);
        $this->post(route('admin.payments.approve', $booking->payments()->firstOrFail()))->assertSessionHasErrors('booking');
        $this->post(route('admin.cancellations.decide', $request), ['decision' => 'reject', 'decision_note' => 'Tidak bisa'])->assertSessionHasNoErrors();
        $this->assertSame(2, $flight->fresh()->seats_booked);
        $this->post(route('admin.payments.approve', $booking->payments()->firstOrFail()))->assertSessionHasNoErrors();

        $this->actingAs($this->customer)->post(route('bookings.request-cancellation', $booking), ['reason' => 'Tetap batal'])->assertSessionHasNoErrors();
        $second = $booking->cancellationRequests()->where('status', ReviewStatus::Pending)->firstOrFail();
        $this->actingAs($this->owner)->get(route('admin.bookings.show', $booking))->assertSee('Setujui pembatalan');
        $this->post(route('admin.cancellations.decide', $second), ['decision' => 'approve', 'decision_note' => 'Dana dikembalikan'])->assertSessionHasNoErrors();
        $this->post(route('admin.cancellations.decide', $second), ['decision' => 'approve', 'decision_note' => 'x'])->assertSessionHasErrors('booking');

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertSame(0, $flight->fresh()->seats_booked);
        $this->actingAs($this->customer)->get(route('bookings.show', $booking))->assertSee('Dana dikembalikan');
    }

    public function test_confirmed_booking_completes_after_the_trip(): void
    {
        $booking = $this->book(Flight::factory()->create());
        $this->pay($booking);
        $this->actingAs($this->owner)->post(route('admin.payments.approve', $booking->payments()->firstOrFail()));

        $this->travelTo('2027-01-14 16:00:00');
        $this->artisan('bookings:sync');
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->actingAs($this->customer)->post(route('bookings.request-cancellation', $booking), ['reason' => 'Terlambat'])->assertSessionHasErrors('booking');

        $this->travelTo('2027-01-14 17:30:00');
        $this->artisan('bookings:sync');
        $this->assertSame(BookingStatus::Completed, $booking->fresh()->status);
    }

    public function test_bookings_stay_private_to_the_people_involved(): void
    {
        $flight = Flight::factory()->create();
        $booking = $this->book($flight);

        $this->actingAs($flight->operator)->get(route('bookings.assigned'))->assertOk()->assertDontSee($booking->code);
        $this->pay($booking);
        $payment = $booking->payments()->firstOrFail();

        $this->actingAs($flight->operator)->get(route('bookings.assigned'))->assertSee($booking->code)->assertSee('Penumpang');
        $this->get(route('payments.proof', $payment))->assertNotFound();
        $this->get(route('admin.bookings.show', $booking))->assertForbidden();
        $this->get(route('bookings.index'))->assertForbidden();

        $otherOperator = User::factory()->role(RoleName::FlightOperator)->create();
        $this->actingAs($otherOperator)->get(route('bookings.assigned'))->assertDontSee($booking->code);

        $this->actingAs(User::factory()->create());
        $this->get(route('bookings.show', $booking))->assertNotFound();
        $this->post(route('bookings.cancel', $booking))->assertNotFound();
        $this->post(route('bookings.pay', $booking), ['proof' => UploadedFile::fake()->image('b.jpg')])->assertNotFound();
        $this->get(route('payments.proof', $payment))->assertNotFound();
        $this->post(route('admin.payments.approve', $payment))->assertForbidden();
    }

    public function test_owner_and_operators_cannot_book(): void
    {
        $flight = Flight::factory()->create();

        foreach ([$this->owner, $flight->operator] as $user) {
            $this->actingAs($user)->post(route('bookings.store'), ['expected_total' => 0])->assertForbidden();
        }
    }
}
