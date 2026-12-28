<?php

namespace App\Services;

use App\Models\SystemSetting;
use Carbon\CarbonInterface;

/**
 * Akses tunggal ke tabel system_settings. Nilai dibaca sekali per request.
 */
class Settings
{
    public const BOOKING_EXPIRY = 'booking.expiry_minutes';

    public const TIMEZONE = 'app.timezone';

    public const BANK_NAME = 'payment.bank_name';

    public const ACCOUNT_NUMBER = 'payment.account_number';

    public const ACCOUNT_HOLDER = 'payment.account_holder';

    public const TIMEZONES = [
        'Asia/Jakarta' => 'WIB',
        'Asia/Makassar' => 'WITA',
        'Asia/Jayapura' => 'WIT',
    ];

    /** @var array<string, ?string>|null */
    private ?array $values = null;

    public function get(string $key, ?string $default = null): ?string
    {
        $this->values ??= SystemSetting::pluck('value', 'key')->all();

        return $this->values[$key] ?? $default;
    }

    /**
     * Simpan beberapa pengaturan dan kembalikan hanya yang benar-benar berubah.
     *
     * @param  array<string, string>  $values
     * @return array<string, array{from: ?string, to: string}>
     */
    public function update(array $values): array
    {
        $changes = [];

        foreach ($values as $key => $value) {
            $previous = $this->get($key);

            if ($previous === $value) {
                continue;
            }

            SystemSetting::updateOrCreate(['key' => $key], [
                'value' => $value,
                'group' => str($key)->before('.')->toString() === 'app' ? 'general' : str($key)->before('.')->toString(),
            ]);

            $changes[$key] = ['from' => $previous, 'to' => $value];
        }

        $this->values = null;

        return $changes;
    }

    /**
     * Batas waktu booking berstatus WAITING_FOR_PAYMENT sebelum kedaluwarsa.
     */
    public function bookingExpiryMinutes(): int
    {
        return (int) $this->get(self::BOOKING_EXPIRY, '60');
    }

    /**
     * Tanpa rekening tujuan, customer tidak dapat membayar sehingga pemesanan ditutup.
     */
    public function hasBankAccount(): bool
    {
        return filled($this->get(self::BANK_NAME)) && filled($this->get(self::ACCOUNT_NUMBER)) && filled($this->get(self::ACCOUNT_HOLDER));
    }

    public function timezone(): string
    {
        return $this->get(self::TIMEZONE, 'Asia/Jakarta');
    }

    /**
     * Tanggal hari ini (Y-m-d) menurut zona waktu sistem.
     */
    public function today(): string
    {
        return now($this->timezone())->toDateString();
    }

    /**
     * Waktu disimpan dalam UTC dan hanya diubah ke zona setempat saat ditampilkan.
     */
    public function formatDateTime(?CarbonInterface $value): string
    {
        if ($value === null) {
            return '-';
        }

        return $value->setTimezone($this->timezone())->translatedFormat('j M Y, H.i')
            .' '.(self::TIMEZONES[$this->timezone()] ?? '');
    }
}
