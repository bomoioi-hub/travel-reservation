<?php

namespace App\Enums;

enum BookingStatus: string
{
    case WaitingForPayment = 'WAITING_FOR_PAYMENT';
    case WaitingForValidation = 'WAITING_FOR_VALIDATION';
    case Confirmed = 'CONFIRMED';
    case Completed = 'COMPLETED';
    case Expired = 'EXPIRED';
    case Cancelled = 'CANCELLED';

    public function label(): string
    {
        return match ($this) {
            self::WaitingForPayment => 'Menunggu pembayaran',
            self::WaitingForValidation => 'Menunggu validasi',
            self::Confirmed => 'Terkonfirmasi',
            self::Completed => 'Selesai',
            self::Expired => 'Kedaluwarsa',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Status setelah bukti bayar diunggah dan sebelum perjalanan selesai.
     */
    public function isPaidAndOpen(): bool
    {
        return in_array($this, [self::WaitingForValidation, self::Confirmed], true);
    }
}
