<?php

namespace App\Services;

use App\Enums\BookingEvent;
use App\Enums\BookingStatus;
use App\Enums\ReviewStatus;
use App\Exceptions\BookingException;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\CancellationRequest;
use App\Models\Payment;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya tempat status booking berubah. Setiap perubahan mengunci baris booking lebih dahulu
 * dan memeriksa ulang statusnya, sehingga dua permintaan bersamaan tidak dapat memproses booking dua kali.
 */
class BookingService
{
    private const ATTEMPTS = 3;

    private const SYNC_LIMIT = 100;

    public function __construct(private Settings $settings, private AuditLogger $audit, private BookingNotifier $notifier) {}

    /**
     * @param  array<string, array{type: string, id: int, quantity: int, starts_on: ?string, ends_on: ?string}>  $lines
     * @param  array<string, list<string>>  $guests  nama per baris keranjang
     */
    public function create(User $customer, array $lines, array $guests, int $expectedTotal): Booking
    {
        if ($lines === []) {
            throw new BookingException('Keranjang Anda kosong.');
        }

        if (! $this->settings->hasBankAccount()) {
            throw new BookingException('Pemesanan belum dibuka karena rekening pembayaran belum diatur. Silakan hubungi kami.');
        }

        $this->syncDue();

        return DB::transaction(function () use ($customer, $lines, $guests, $expectedTotal): Booking {
            $resolved = [];
            $total = 0;

            foreach ($lines as $key => $data) {
                $line = BookingLine::resolve($data, lock: true) ?? throw new BookingException('Salah satu produk di keranjang sudah tidak ada.');

                if ($problem = $line->problem(lock: true)) {
                    throw new BookingException($problem);
                }

                // Stok dikurangi per baris agar baris berikutnya untuk kamar yang sama melihat sisa terbaru.
                $line->product->reserve($line->quantity, $line->startsOn, $line->endsOn);
                $resolved[$key] = $line;
                $total += $line->subtotal();
            }

            if ($total !== $expectedTotal) {
                throw new BookingException('Harga berubah sejak keranjang dibuka. Periksa total terbaru, lalu pesan lagi.');
            }

            $booking = Booking::create([
                'code' => $this->generateCode(),
                'customer_id' => $customer->id,
                'status' => BookingStatus::WaitingForPayment,
                'total' => $total,
                'expires_at' => $this->newDeadline(),
            ]);

            foreach ($resolved as $key => $line) {
                $item = $booking->items()->create([
                    'operator_id' => $line->product->operatorId(),
                    'bookable_type' => $line->type,
                    'bookable_id' => $line->product->getKey(),
                    'description' => str($line->product->bookingDescription())->limit(250)->toString(),
                    'starts_on' => $line->startsOn,
                    'ends_on' => $line->endsOn,
                    'quantity' => $line->quantity,
                    'unit_price' => $line->unitPrice(),
                    'subtotal' => $line->subtotal(),
                ]);
                $item->guests()->createMany(array_map(fn (string $name): array => ['name' => $name], $guests[$key]));
            }

            $this->audit->record('booking.created', "Membuat booking {$booking->code}", $booking);
            $this->notifier->toCustomer($booking, BookingEvent::Created);

            return $booking;
        }, self::ATTEMPTS);
    }

    public function cancelUnpaid(Booking $booking): void
    {
        $this->locked($booking, function (Booking $booking): void {
            $this->requireStatus($booking, BookingStatus::WaitingForPayment);
            $this->close($booking, BookingStatus::Cancelled);
            $this->audit->record('booking.cancelled', "Membatalkan booking {$booking->code} yang belum dibayar", $booking);
        });
    }

    /**
     * Mengunggah bukti menghentikan batas waktu pembayaran.
     */
    public function submitPayment(Booking $booking, string $proofPath): void
    {
        $this->locked($booking, function (Booking $booking) use ($proofPath): void {
            if (! $booking->isPayable()) {
                throw new BookingException('Batas waktu pembayaran booking ini sudah lewat atau bukti sudah diunggah.');
            }

            $booking->payments()->create(['amount' => $booking->total, 'proof_path' => $proofPath, 'status' => ReviewStatus::Pending]);
            $booking->update(['status' => BookingStatus::WaitingForValidation, 'expires_at' => null]);
            $this->audit->record('payment.submitted', "Mengunggah bukti bayar booking {$booking->code}", $booking);
            $this->notifier->toOwners($booking, BookingEvent::PaymentSubmitted);
        });
    }

    public function approvePayment(Payment $payment, User $reviewer): void
    {
        $this->reviewPayment($payment, $reviewer, ReviewStatus::Approved, null, function (Booking $booking): void {
            $booking->update(['status' => BookingStatus::Confirmed]);
            $this->audit->record('payment.approved', "Menyetujui pembayaran booking {$booking->code}", $booking);
            $this->notifier->toCustomer($booking, BookingEvent::Confirmed);
            $this->notifier->toOperators($booking, BookingEvent::Confirmed);

            // Produk yang sudah dibatalkan operator langsung menjadi pengajuan agar dananya tidak terlewat.
            foreach ($booking->items()->active()->whereNotNull('withdrawal_reason')->get() as $item) {
                $this->createItemRequest($booking, $item, $item->operator_id, $item->withdrawal_reason);
            }
        });
    }

    /**
     * Bukti yang ditolak memberi customer batas waktu baru untuk mengunggah ulang.
     */
    public function rejectPayment(Payment $payment, User $reviewer, string $note): void
    {
        $this->reviewPayment($payment, $reviewer, ReviewStatus::Rejected, $note, function (Booking $booking) use ($note): void {
            $withdrawn = $booking->items()->active()->whereNotNull('withdrawal_reason')->first();

            // Jangan meminta customer membayar ulang produk yang sudah dibatalkan operator.
            if ($withdrawn) {
                $this->audit->record('payment.rejected', "Menolak pembayaran booking {$booking->code}", $booking);
                $this->closeWithdrawn($booking, $withdrawn);

                return;
            }

            $booking->update(['status' => BookingStatus::WaitingForPayment, 'expires_at' => $this->newDeadline()]);
            $this->audit->record('payment.rejected', "Menolak pembayaran booking {$booking->code}", $booking);
            $this->notifier->toCustomer($booking, BookingEvent::PaymentRejected, $note);
        });
    }

    public function requestCancellation(Booking $booking, string $reason): void
    {
        $this->locked($booking, function (Booking $booking) use ($reason): void {
            if (! $booking->canRequestCancellation()) {
                throw new BookingException('Booking ini tidak dapat diajukan untuk dibatalkan.');
            }

            $booking->cancellationRequests()->create(['requested_by' => $booking->customer_id, 'reason' => $reason, 'status' => ReviewStatus::Pending]);
            $this->audit->record('cancellation.requested', "Mengajukan pembatalan booking {$booking->code}", $booking);
            $this->notifier->toOwners($booking, BookingEvent::CancellationRequested);
        });
    }

    /**
     * Operator mengajukan pembatalan satu pesanan miliknya.
     */
    public function requestItemCancellation(BookingItem $item, User $operator, string $reason): void
    {
        $this->locked($item->booking, function (Booking $booking) use ($item, $operator, $reason): void {
            $item = $booking->items()->findOrFail($item->id);

            if (! $item->canOperatorCancel()) {
                throw new BookingException('Pesanan ini tidak dapat diajukan untuk dibatalkan, atau pengajuannya sedang diperiksa.');
            }

            $this->createItemRequest($booking, $item, $operator->id, $reason);
            $this->notifier->toOwners($booking, BookingEvent::OperatorCancellationRequested);
        });
    }

    /**
     * Operator membatalkan seluruh penerbangan atau keberangkatan tur. Pesanan terkonfirmasi diajukan ke Owner,
     * yang menunggu validasi ditandai, dan yang belum dibayar langsung dibatalkan.
     *
     * @return array{requested: int, flagged: int, closed: int}
     */
    public function withdrawProduct(BookingItem $item, User $operator, string $reason): array
    {
        if (! $item->canWithdrawProduct()) {
            throw new BookingException('Produk ini tidak dapat dibatalkan dari pesanan tersebut, atau pengajuannya sedang diperiksa.');
        }

        // Penjualan dihentikan lebih dahulu agar tidak ada pesanan baru yang masuk di tengah proses.
        $item->bookable->update(['is_active' => false]);
        $this->audit->record('product.updated', "Menghentikan penjualan {$item->description}", $item->bookable);
        $counts = ['requested' => 0, 'flagged' => 0, 'closed' => 0];

        foreach ($this->openItemsLike($item) as $sibling) {
            $this->locked($sibling->booking, function (Booking $booking) use ($sibling, $operator, $reason, &$counts): void {
                $sibling = $booking->items()->findOrFail($sibling->id);

                if ($booking->status === BookingStatus::WaitingForPayment) {
                    $this->closeWithdrawn($booking, $sibling);
                    $counts['closed']++;
                } elseif ($booking->status === BookingStatus::WaitingForValidation) {
                    $sibling->update(['withdrawal_reason' => $reason]);
                    $counts['flagged']++;
                } elseif ($sibling->canOperatorCancel()) {
                    $this->createItemRequest($booking, $sibling, $operator->id, $reason);
                    $counts['requested']++;
                }
            });
        }

        // Owner cukup menerima satu email untuk seluruh pengajuan.
        $this->notifier->toOwners($item->booking, BookingEvent::OperatorCancellationRequested);

        return $counts;
    }

    /**
     * Pesanan berjalan untuk produk yang sama, dari belum dibayar sampai terkonfirmasi.
     *
     * @return Collection<int, BookingItem>
     */
    public function openItemsLike(BookingItem $item): Collection
    {
        return BookingItem::active()
            ->where('bookable_type', $item->bookable_type)->where('bookable_id', $item->bookable_id)
            ->whereHas('booking', fn (Builder $booking) => $booking->whereIn('status', [
                BookingStatus::WaitingForPayment, BookingStatus::WaitingForValidation, BookingStatus::Confirmed,
            ]))
            ->with('booking')->orderBy('id')->get();
    }

    public function decideCancellation(CancellationRequest $request, User $owner, bool $approved, string $note): void
    {
        $this->locked($request->booking, function (Booking $booking) use ($request, $owner, $approved, $note): void {
            $request->refresh();

            if ($request->status !== ReviewStatus::Pending || ! $booking->status->isPaidAndOpen()) {
                throw new BookingException('Pengajuan ini sudah diputuskan.');
            }

            $request->update([
                'status' => $approved ? ReviewStatus::Approved : ReviewStatus::Rejected,
                'decided_by' => $owner->id,
                'decided_at' => now(),
                'decision_note' => $note,
            ]);

            $request->isFromOperator()
                ? $this->applyItemDecision($booking, $request, $approved, $note)
                : $this->applyBookingDecision($booking, $request, $approved, $note);

            $this->audit->record(
                $approved ? 'cancellation.approved' : 'cancellation.rejected',
                ($approved ? 'Menyetujui' : 'Menolak').' pembatalan '.($request->isFromOperator() ? 'dari operator pada ' : '')."booking {$booking->code}",
                $booking,
            );
        });
    }

    /**
     * Putuskan satu pengajuan operator beserta semua pengajuan lain untuk produk yang sama.
     *
     * @return int jumlah pengajuan yang diputuskan
     */
    public function decideForWholeProduct(CancellationRequest $request, User $owner, bool $approved, string $note): int
    {
        $others = $request->isFromOperator() ? CancellationRequest::pendingForSameProduct($request)->orderBy('id')->get() : collect();
        $this->decideCancellation($request, $owner, $approved, $note);

        foreach ($others as $other) {
            $this->decideCancellation($other, $owner, $approved, $note);
        }

        return $others->count() + 1;
    }

    /**
     * Tutup booking yang lewat batas bayar dan selesaikan yang perjalanannya sudah lewat.
     * Dijalankan penjadwal tiap menit, dan juga saat halaman terkait dibuka agar XAMPP tanpa penjadwal tetap benar.
     */
    public function syncDue(): int
    {
        $today = $this->settings->today();
        $changed = 0;

        $overdue = Booking::where('status', BookingStatus::WaitingForPayment)->where('expires_at', '<=', now())->orderBy('id')->limit(self::SYNC_LIMIT)->get();

        foreach ($overdue as $booking) {
            $this->locked($booking, function (Booking $booking) use (&$changed): void {
                if ($booking->status === BookingStatus::WaitingForPayment && $booking->expires_at->isPast()) {
                    $this->close($booking, BookingStatus::Expired);
                    $this->audit->record('booking.expired', "Booking {$booking->code} kedaluwarsa", $booking, bySystem: true);
                    $this->notifier->toCustomer($booking, BookingEvent::Expired);
                    $changed++;
                }
            });
        }

        $finished = Booking::where('status', BookingStatus::Confirmed)
            ->whereDoesntHave('items', fn (Builder $items) => $items->active()->whereDate('ends_on', '>=', $today))
            ->whereDoesntHave('cancellationRequests', fn (Builder $requests) => $requests->where('status', ReviewStatus::Pending))
            ->orderBy('id')->limit(self::SYNC_LIMIT)->get();

        foreach ($finished as $booking) {
            $this->locked($booking, function (Booking $booking) use (&$changed): void {
                if ($booking->status === BookingStatus::Confirmed && ! $booking->hasPendingCancellation()) {
                    $booking->update(['status' => BookingStatus::Completed]);
                    $this->audit->record('booking.completed', "Booking {$booking->code} selesai", $booking, bySystem: true);
                    $changed++;
                }
            });
        }

        return $changed;
    }

    private function reviewPayment(Payment $payment, User $reviewer, ReviewStatus $decision, ?string $note, Closure $apply): void
    {
        $this->locked($payment->booking, function (Booking $booking) use ($payment, $reviewer, $decision, $note, $apply): void {
            $payment->refresh();
            $this->requireStatus($booking, BookingStatus::WaitingForValidation);

            if ($payment->status !== ReviewStatus::Pending) {
                throw new BookingException('Bukti bayar ini sudah diperiksa.');
            }

            if ($booking->hasPendingCancellation()) {
                throw new BookingException('Putuskan pengajuan pembatalan booking ini lebih dahulu.');
            }

            $payment->update(['status' => $decision, 'reviewed_by' => $reviewer->id, 'reviewed_at' => now(), 'review_note' => $note]);
            $apply($booking);
        });
    }

    /**
     * @param  Closure(Booking): void  $callback
     */
    private function locked(Booking $booking, Closure $callback): void
    {
        DB::transaction(fn () => $callback(Booking::lockForUpdate()->findOrFail($booking->id)), self::ATTEMPTS);
    }

    private function requireStatus(Booking $booking, BookingStatus $expected): void
    {
        if ($booking->status !== $expected) {
            throw new BookingException("Status booking sudah berubah menjadi {$booking->status->label()}. Muat ulang halaman.");
        }
    }

    /**
     * Akhiri booking dan kembalikan stoknya, dengan urutan kunci yang sama seperti saat memesan.
     */
    private function close(Booking $booking, BookingStatus $status, ?CancellationRequest $request = null): void
    {
        $items = $booking->items()->active()->orderBy('bookable_type')->orderBy('bookable_id')->get();

        foreach ($items as $item) {
            $this->releaseItem($item, $request);
        }

        $booking->update(['status' => $status, 'expires_at' => null]);
    }

    private function releaseItem(BookingItem $item, ?CancellationRequest $request): void
    {
        $item->bookable->release($item->quantity, $item->starts_on->toDateString(), $item->ends_on->toDateString());

        if ($request) {
            $item->update(['cancellation_request_id' => $request->id]);
        }
    }

    private function createItemRequest(Booking $booking, BookingItem $item, int $operatorId, string $reason): void
    {
        $booking->cancellationRequests()->create([
            'booking_item_id' => $item->id, 'requested_by' => $operatorId, 'reason' => $reason, 'status' => ReviewStatus::Pending,
        ]);
        $this->audit->record('cancellation.requested', "Operator mengajukan pembatalan pesanan pada booking {$booking->code}", $booking);
    }

    /**
     * Booking yang belum dibayar dibatalkan seluruhnya, karena totalnya sudah tidak sesuai dengan isinya.
     */
    private function closeWithdrawn(Booking $booking, BookingItem $item): void
    {
        $this->close($booking, BookingStatus::Cancelled);
        $this->audit->record('booking.cancelled', "Booking {$booking->code} dibatalkan karena operator membatalkan produknya", $booking, bySystem: true);
        $this->notifier->aboutItem($item, BookingEvent::ProductWithdrawn, $booking->customer_id, null);
    }

    private function applyBookingDecision(Booking $booking, CancellationRequest $request, bool $approved, string $note): void
    {
        if ($approved) {
            // Operator baru diberi tahu saat booking terkonfirmasi, jadi pembatalan sebelumnya tidak perlu dikabarkan.
            if ($booking->status === BookingStatus::Confirmed) {
                $this->notifier->toOperators($booking, BookingEvent::Cancelled);
            }

            $this->close($booking, BookingStatus::Cancelled, $request);
        }

        $this->notifier->toCustomer($booking, $approved ? BookingEvent::Cancelled : BookingEvent::CancellationRejected, $note);
    }

    /**
     * Hanya bagian milik operator yang batal. Booking ikut batal bila tidak ada bagian lain yang tersisa.
     */
    private function applyItemDecision(Booking $booking, CancellationRequest $request, bool $approved, string $note): void
    {
        $item = $booking->items()->findOrFail($request->booking_item_id);

        if (! $approved) {
            // Produk tetap berjalan, jadi tanda pada booking yang masih divalidasi ikut dicabut.
            BookingItem::where('bookable_type', $item->bookable_type)->where('bookable_id', $item->bookable_id)->update(['withdrawal_reason' => null]);
            $this->notifier->aboutItem($item, BookingEvent::ItemCancellationRejected, $item->operator_id, $note);

            return;
        }

        $this->releaseItem($item, $request);

        if (! $booking->items()->active()->exists()) {
            $booking->update(['status' => BookingStatus::Cancelled, 'expires_at' => null]);
        }

        $this->notifier->aboutItem($item, BookingEvent::ItemCancelled, $booking->customer_id, $note);
        $this->notifier->aboutItem($item, BookingEvent::ItemCancelled, $item->operator_id, $note);
    }

    private function newDeadline(): \DateTimeInterface
    {
        return now()->addMinutes($this->settings->bookingExpiryMinutes());
    }

    /**
     * Tanpa huruf dan angka yang mudah tertukar, karena kode ini sering dibacakan.
     */
    private function generateCode(): string
    {
        do {
            $code = 'TR-';

            for ($position = 0; $position < 8; $position++) {
                $code .= 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'[random_int(0, 30)];
            }
        } while (Booking::where('code', $code)->exists());

        return $code;
    }
}
