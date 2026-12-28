<?php

namespace App\Notifications;

use App\Enums\BookingEvent;
use App\Enums\RoleName;
use App\Models\Booking;
use App\Models\User;
use App\Services\Settings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Isi email menyesuaikan peran penerima. Teks bebas dari customer sengaja tidak disertakan
 * agar tidak dapat dipakai menyisipkan tautan ke email Owner atau operator.
 */
class BookingNotification extends Notification
{
    public function __construct(
        public Booking $booking,
        public BookingEvent $event,
        public ?string $note = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $role = $notifiable->roleName();
        [$subject, $lines] = match (true) {
            $role === RoleName::Owner => $this->ownerContent(),
            $role->isOperator() => $this->operatorContent($notifiable),
            default => $this->customerContent(),
        };

        $mail = (new MailMessage)->subject("{$subject} ({$this->booking->code})")->greeting("Halo, {$notifiable->name}");

        foreach ($lines as $line) {
            $mail->line($line);
        }

        return $mail->action('Lihat booking', match (true) {
            $role === RoleName::Owner => route('admin.bookings.show', $this->booking),
            $role->isOperator() => route('bookings.assigned'),
            default => route('bookings.show', $this->booking),
        });
    }

    /**
     * @return array{string, list<string>}
     */
    private function customerContent(): array
    {
        $code = $this->booking->code;
        $total = $this->total();

        return match ($this->event) {
            BookingEvent::Created => ['Selesaikan pembayaran', [
                "Booking {$code} sudah dibuat dengan total {$total}.",
                "Unggah bukti bayar sebelum {$this->deadline()}. Lewat dari itu, booking kedaluwarsa otomatis.",
            ]],
            BookingEvent::Confirmed => ['Booking terkonfirmasi', ["Pembayaran {$total} untuk booking {$code} sudah disetujui. Booking Anda terkonfirmasi."]],
            BookingEvent::PaymentRejected => ['Bukti bayar ditolak', [
                "Bukti bayar booking {$code} ditolak. Alasan: {$this->note}",
                "Unggah bukti yang benar sebelum {$this->deadline()}.",
            ]],
            BookingEvent::Expired => ['Booking kedaluwarsa', ["Booking {$code} kedaluwarsa karena bukti bayar tidak diunggah sampai batas waktunya. Silakan pesan ulang bila masih memerlukannya."]],
            BookingEvent::CancellationRejected => ['Pembatalan ditolak', ["Pengajuan pembatalan booking {$code} ditolak, sehingga booking tetap berlaku. Catatan: {$this->note}"]],
            BookingEvent::Cancelled => ['Booking dibatalkan', ["Pengajuan pembatalan booking {$code} disetujui dan booking sudah dibatalkan. Catatan: {$this->note}"]],
            BookingEvent::ItemCancelled => ['Sebagian booking dibatalkan', [
                "Bagian berikut dari booking {$code} dibatalkan oleh penyedia layanan: {$this->itemDescription()}",
                "Catatan: {$this->note}",
                'Bagian lain dari booking ini, bila ada, tetap berlaku.',
            ]],
            BookingEvent::ProductWithdrawn => ['Booking dibatalkan penyedia layanan', [
                "Booking {$code} dibatalkan karena penyedia layanan membatalkan produk berikut: {$this->itemDescription()}",
                'Jangan melakukan pembayaran untuk booking ini. Jika Anda terlanjur mentransfer, hubungi kami dengan menyebutkan kode booking.',
                'Produk lain dalam booking ini, bila ada, dapat dipesan ulang.',
            ]],
            default => ['Booking diperbarui', ["Ada perubahan pada booking {$code}."]],
        };
    }

    /**
     * @return array{string, list<string>}
     */
    private function ownerContent(): array
    {
        return match ($this->event) {
            BookingEvent::CancellationRequested => ['Pengajuan pembatalan perlu diputuskan', ["Customer mengajukan pembatalan booking {$this->booking->code} senilai {$this->total()}."]],
            BookingEvent::OperatorCancellationRequested => ['Operator mengajukan pembatalan', ["Operator mengajukan pembatalan pesanan pada booking {$this->booking->code}. Pengajuan lain untuk produk yang sama, bila ada, dapat diputuskan sekaligus."]],
            default => ['Bukti bayar perlu diperiksa', ["Customer mengunggah bukti bayar {$this->total()} untuk booking {$this->booking->code}."]],
        };
    }

    /**
     * Operator hanya melihat bagian booking miliknya.
     *
     * @return array{string, list<string>}
     */
    private function operatorContent(User $operator): array
    {
        $items = $this->booking->items->where('operator_id', $operator->id)
            ->map(fn ($item) => "{$item->description}: {$item->quantity}")->values()->all();

        return match ($this->event) {
            BookingEvent::ItemCancelled => ['Pembatalan disetujui', ['Pengajuan pembatalan Anda disetujui untuk pesanan berikut:', ...$items, "Catatan: {$this->note}"]],
            BookingEvent::ItemCancellationRejected => ['Pembatalan ditolak', ['Pengajuan pembatalan Anda ditolak, sehingga pesanan berikut tetap harus dilayani:', ...$items, "Catatan: {$this->note}"]],
            BookingEvent::Cancelled => ['Pesanan dibatalkan', ['Pesanan berikut dibatalkan dan stoknya sudah dikembalikan:', ...$items]],
            default => ['Pesanan baru terkonfirmasi', ['Pesanan berikut sudah dibayar dan terkonfirmasi:', ...$items]],
        };
    }

    /**
     * Kurung siku dibuang agar nama produk tidak terbaca sebagai tautan markdown.
     */
    private function itemDescription(): string
    {
        return str_replace(['[', ']'], '', (string) $this->booking->items->first()?->description);
    }

    private function total(): string
    {
        return 'Rp'.number_format($this->booking->total, 0, ',', '.');
    }

    private function deadline(): string
    {
        return app(Settings::class)->formatDateTime($this->booking->expires_at);
    }
}
