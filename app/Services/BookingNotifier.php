<?php

namespace App\Services;

use App\Enums\BookingEvent;
use App\Enums\RoleName;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\User;
use App\Notifications\BookingNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Mengirim email setelah transaksi tersimpan dan respons selesai, tanpa memerlukan queue worker.
 * Gangguan server email hanya dicatat di log dan tidak pernah menggagalkan booking.
 */
class BookingNotifier
{
    public function toCustomer(Booking $booking, BookingEvent $event, ?string $note = null): void
    {
        $this->send($booking, $event, $note, fn () => User::whereKey($booking->customer_id)->get());
    }

    public function toOwners(Booking $booking, BookingEvent $event): void
    {
        $this->send($booking, $event, null, fn () => User::whereRelation('role', 'name', '=', RoleName::Owner->value)->get());
    }

    public function toOperators(Booking $booking, BookingEvent $event): void
    {
        // Bagian yang sudah batal sebelumnya tidak dikabarkan lagi.
        $items = $booking->items()->active()->get();
        $snapshot = (clone $booking)->setRelation('items', $items);

        $this->send($snapshot, $event, null, fn () => User::whereKey($items->pluck('operator_id')->unique())->get());
    }

    /**
     * Kabar tentang satu bagian booking, untuk customer atau operator pemilik produknya.
     */
    public function aboutItem(BookingItem $item, BookingEvent $event, int $recipientId, ?string $note): void
    {
        $snapshot = (clone $item->booking)->setRelation('items', $item->newCollection([$item]));

        $this->send($snapshot, $event, $note, fn () => User::whereKey($recipientId)->get());
    }

    /**
     * @param  callable(): Collection<int, User>  $recipients
     */
    private function send(Booking $booking, BookingEvent $event, ?string $note, callable $recipients): void
    {
        // Salinan menjaga isi email sesuai keadaan saat kejadian, walaupun booking berubah lagi sesudahnya.
        $snapshot = clone $booking;

        DB::afterCommit(fn () => defer(function () use ($snapshot, $event, $note, $recipients): void {
            foreach ($recipients()->where('is_active', true) as $user) {
                try {
                    $user->notify(new BookingNotification($snapshot, $event, $note));
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        })->always());
    }
}
