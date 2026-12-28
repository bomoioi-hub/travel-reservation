<?php

namespace App\Enums;

/**
 * Status pemeriksaan Owner, dipakai bukti bayar dan pengajuan pembatalan.
 */
enum ReviewStatus: string
{
    case Pending = 'PENDING';
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu diperiksa',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }
}
