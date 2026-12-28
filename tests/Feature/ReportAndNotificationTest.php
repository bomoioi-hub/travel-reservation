<?php

namespace Tests\Feature;

use App\Enums\BookingEvent;
use App\Enums\BookingStatus;
use App\Enums\RoleName;
use App\Models\Booking;
use App\Models\Flight;
use App\Models\RoomType;
use App\Models\User;
use App\Notifications\BookingNotification;
use App\Services\BookingService;
use App\Services\Settings;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ReportAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $owner;

    private Flight $flight;

    private RoomType $room;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-01-04 03:00:00');
        $this->seed(RbacSeeder::class);
        app(Settings::class)->update([Settings::BANK_NAME => 'Bank A', Settings::ACCOUNT_NUMBER => '123', Settings::ACCOUNT_HOLDER => 'PT Travel']);
        $this->customer = User::factory()->create(['name' => '=HYPERLINK("x")']);
        $this->owner = User::factory()->role(RoleName::Owner)->create();
        $this->flight = Flight::factory()->create(['departs_at' => '2027-03-20 01:00:00', 'arrives_at' => '2027-03-20 03:00:00']);
        $this->room = RoomType::factory()->create();
    }

    /**
     * Satu booking berisi penerbangan 1.200.000 dan hotel satu malam 500.000.
     */
    private function book(): Booking
    {
        $room = "room_type-{$this->room->id}-2027-03-20-2027-03-21";
        $this->actingAs($this->customer);
        $this->post(route('cart.store'), ['type' => 'flight', 'id' => $this->flight->id, 'quantity' => 1]);
        $this->post(route('cart.store'), ['type' => 'room_type', 'id' => $this->room->id, 'quantity' => 1, 'starts_on' => '2027-03-20', 'ends_on' => '2027-03-21']);
        $this->post(route('bookings.store'), ['expected_total' => 1_700_000, 'guests' => ["flight-{$this->flight->id}" => ['A'], $room => ['A']]])->assertSessionHasNoErrors();

        return Booking::latest('id')->firstOrFail();
    }

    private function pay(Booking $booking): void
    {
        $this->actingAs($this->customer)->post(route('bookings.pay', $booking), ['proof' => UploadedFile::fake()->image('b.jpg')])->assertSessionHasNoErrors();
    }

    private function approve(Booking $booking): void
    {
        $this->pay($booking);
        app(BookingService::class)->approvePayment($booking->payments()->firstOrFail(), $this->owner);
    }

    private function cancel(Booking $booking): void
    {
        app(BookingService::class)->requestCancellation($booking->fresh(), 'Batal');
        app(BookingService::class)->decideCancellation($booking->cancellationRequests()->firstOrFail(), $this->owner, true, 'Setuju');
    }

    private function assertNotified(User $user, BookingEvent $event, int $times = 1): void
    {
        $sent = Notification::sent($user, BookingNotification::class, fn (BookingNotification $notification) => $notification->event === $event);
        $this->assertCount($times, $sent, "{$event->name} untuk {$user->role->name}");
    }

    public function test_each_step_notifies_the_right_people(): void
    {
        Notification::fake();
        $booking = $this->book();
        $this->assertNotified($this->customer, BookingEvent::Created);

        $this->pay($booking);
        $this->assertNotified($this->owner, BookingEvent::PaymentSubmitted);

        $this->actingAs($this->owner)->post(route('admin.payments.reject', $booking->payments()->first()), ['review_note' => 'Buram']);
        $this->assertNotified($this->customer, BookingEvent::PaymentRejected);
        $this->assertNotified($this->flight->operator, BookingEvent::Confirmed, 0);

        $this->pay($booking);
        $this->actingAs($this->owner)->post(route('admin.payments.approve', $booking->payments()->first()));
        $this->assertNotified($this->customer, BookingEvent::Confirmed);
        $this->assertNotified($this->flight->operator, BookingEvent::Confirmed);
        $this->assertNotified($this->room->hotel->operator, BookingEvent::Confirmed);

        $this->actingAs($this->customer)->post(route('bookings.request-cancellation', $booking), ['reason' => 'Sakit']);
        $this->assertNotified($this->owner, BookingEvent::CancellationRequested);
        $this->actingAs($this->owner)->post(route('admin.cancellations.decide', $booking->cancellationRequests()->first()), ['decision' => 'approve', 'decision_note' => 'Oke']);
        $this->assertNotified($this->customer, BookingEvent::Cancelled);
        $this->assertNotified($this->flight->operator, BookingEvent::Cancelled);
    }

    public function test_expiry_notifies_the_customer_even_when_someone_else_triggers_it(): void
    {
        Notification::fake();
        $this->book();
        $this->travel(61)->minutes();
        $this->post(route('logout'));
        $this->get(route('catalog.flights'))->assertOk();
        $this->get(route('catalog.flights'))->assertOk();

        $this->assertNotified($this->customer, BookingEvent::Expired);
    }

    public function test_failed_or_refused_booking_sends_nothing(): void
    {
        Notification::fake();
        $this->actingAs($this->customer)->post(route('cart.store'), ['type' => 'flight', 'id' => $this->flight->id, 'quantity' => 1]);
        $this->post(route('bookings.store'), ['expected_total' => 1, 'guests' => ["flight-{$this->flight->id}" => ['A']]])->assertSessionHasErrors('booking');

        Notification::assertNothingSent();
    }

    public function test_mail_server_failure_does_not_break_the_booking(): void
    {
        Mail::shouldReceive('mailer')->andThrow(new RuntimeException('SMTP mati'));

        $this->assertSame(BookingStatus::WaitingForPayment, $this->book()->status);
    }

    public function test_mail_content_fits_the_recipient(): void
    {
        $booking = $this->book();
        $render = fn (User $user, BookingEvent $event, ?string $note = null): string => (string) (new BookingNotification($booking->fresh(), $event, $note))->toMail($user)->render();

        $created = $render($this->customer, BookingEvent::Created);
        $this->assertStringContainsString('Rp1.700.000', $created);
        $this->assertStringContainsString('11.00 WIB', $created);
        $this->assertStringContainsString(route('bookings.show', $booking), $created);
        $this->assertStringContainsString('Buram', $render($this->customer, BookingEvent::PaymentRejected, 'Buram'));

        $operator = $render($this->flight->operator, BookingEvent::Confirmed);
        $this->assertStringContainsString('Nusantara Air', $operator);
        $this->assertStringNotContainsString($this->room->hotel->name, $operator);
        $this->assertStringContainsString(route('admin.bookings.show', $booking), $render($this->owner, BookingEvent::PaymentSubmitted));
    }

    public function test_report_counts_payments_and_cancellations_in_their_own_period(): void
    {
        Notification::fake();
        $kept = $this->book();
        $this->approve($kept);
        $cancelledLater = $this->book();
        $this->approve($cancelledLater);
        $unpaid = $this->book();
        $this->pay($unpaid);
        $this->travelTo('2027-02-10 03:00:00');
        $this->cancel($cancelledLater);
        $this->cancel($unpaid);

        $this->actingAs($this->owner);
        $january = $this->get(route('admin.reports.index', ['dari' => '2027-01-01', 'sampai' => '2027-01-31']))->assertOk();
        $this->assertSame(['received' => 3_400_000, 'received_count' => 2, 'cancelled' => 0, 'cancelled_count' => 0, 'net' => 3_400_000], $january->viewData('summary'));
        $this->assertSame(['received' => 2_400_000, 'cancelled' => 0, 'net' => 2_400_000], $january->viewData('types')['flight']);
        $this->assertSame(1_000_000, $january->viewData('operators')[$this->room->hotel->operator_id]['net']);

        $february = $this->get(route('admin.reports.index'))->assertOk()->assertSee('-Rp1.700.000');
        $this->assertSame(['received' => 0, 'received_count' => 0, 'cancelled' => 1_700_000, 'cancelled_count' => 1, 'net' => -1_700_000], $february->viewData('summary'));
        $this->assertSame($february->viewData('summary')['net'], $february->viewData('types')->sum('net'));
    }

    public function test_report_period_uses_the_system_timezone(): void
    {
        Notification::fake();
        $this->travelTo('2027-01-31 17:30:00');
        $this->approve($this->book());
        $this->actingAs($this->owner);

        $this->assertSame(0, $this->get(route('admin.reports.index', ['dari' => '2027-01-31', 'sampai' => '2027-01-31']))->viewData('summary')['received']);
        $this->assertSame(1_700_000, $this->get(route('admin.reports.index', ['dari' => '2027-02-01', 'sampai' => '2027-02-01']))->viewData('summary')['received']);
        $this->assertSame(1_700_000, $this->get(route('admin.reports.index', ['dari' => '2027-02-02', 'sampai' => '2027-02-01']))->viewData('summary')['received']);
    }

    public function test_csv_export_is_safe_and_audited(): void
    {
        Notification::fake();
        $booking = $this->book();
        $this->approve($booking);
        $this->cancel($booking);

        $csv = $this->actingAs($this->owner)->get(route('admin.reports.export'))->assertOk()->assertDownload('laporan-keuangan-2027-01-01-2027-01-04.csv')->streamedContent();

        $this->assertStringStartsWith("\u{FEFF}Tanggal;", $csv);
        $this->assertStringContainsString("Pembayaran;{$booking->code};\"'=HYPERLINK(\"\"x\"\")\";1700000", $csv);
        $this->assertStringContainsString(';-1700000', $csv);
        $this->assertDatabaseHas('audit_logs', ['action' => 'report.exported', 'user_id' => $this->owner->id]);
    }

    public function test_only_owner_sees_reports(): void
    {
        foreach ([$this->customer, $this->flight->operator] as $user) {
            $this->actingAs($user)->get(route('admin.reports.index'))->assertForbidden();
            $this->get(route('admin.reports.export'))->assertForbidden();
        }
    }
}
