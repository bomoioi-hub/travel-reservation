<?php

namespace App\Contracts;

/**
 * Produk yang dapat dipesan. Tanggal selalu berupa string Y-m-d menurut zona waktu sistem.
 */
interface Bookable
{
    /**
     * Apakah produk (dan operatornya) masih dijual.
     */
    public function isSellable(): bool;

    /**
     * Tanggal mulai dan selesai pemakaian. Hanya kamar hotel yang memakai tanggal pilihan customer.
     *
     * @return array{string, string}
     */
    public function period(?string $startsOn, ?string $endsOn): array;

    /**
     * Sisa stok. Gunakan $lock di dalam transaksi agar nilai yang dibaca selalu yang terbaru.
     */
    public function availableUnits(string $startsOn, string $endsOn, bool $lock = false): int;

    public function reserve(int $quantity, string $startsOn, string $endsOn): void;

    public function release(int $quantity, string $startsOn, string $endsOn): void;

    /**
     * Harga satu unit untuk seluruh periode, dalam rupiah.
     */
    public function priceFor(string $startsOn, string $endsOn): int;

    public function bookingDescription(): string;

    public function operatorId(): int;

    /**
     * Sebutan satu unit stok: kursi, kamar, atau peserta.
     */
    public function unitLabel(): string;
}
