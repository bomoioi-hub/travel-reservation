@php($timezones = App\Services\Settings::TIMEZONES)
<x-layout title="Pengaturan">
    <h1 class="mb-4">Pengaturan</h1>
    <form method="POST" action="{{ route('admin.settings.update') }}" class="form-narrow">
        @csrf @method('PUT')
        <x-field name="booking_expiry_minutes" label="Batas waktu pembayaran (menit)" type="number" :value="$settings->bookingExpiryMinutes()" min="5" max="1440"
            hint="Booking yang menunggu pembayaran kedaluwarsa setelah waktu ini. Hitungan berhenti begitu bukti bayar diunggah." required />
        <div class="mb-4">
            <label class="form-label" for="timezone">Zona waktu tampilan</label>
            <select id="timezone" name="timezone" @class(['form-select', 'is-invalid' => $errors->has('timezone')])>
                @foreach ($timezones as $zone => $abbreviation)
                    <option value="{{ $zone }}" @selected(old('timezone', $settings->timezone()) === $zone)>{{ $abbreviation }} ({{ $zone }})</option>
                @endforeach
            </select>
            @error('timezone')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <h2 class="mt-5">Rekening pembayaran</h2>
        <p class="lead-text">Ditampilkan kepada customer setelah memesan. Pemesanan ditutup selama rekening belum diisi.</p>
        <x-field name="bank_name" label="Nama bank" :value="$settings->get(App\Services\Settings::BANK_NAME)" maxlength="100" required />
        <x-field name="account_number" label="Nomor rekening" :value="$settings->get(App\Services\Settings::ACCOUNT_NUMBER)" maxlength="50" inputmode="numeric" required />
        <x-field name="account_holder" label="Atas nama" :value="$settings->get(App\Services\Settings::ACCOUNT_HOLDER)" maxlength="150" required />
        <button class="btn btn-primary">Simpan pengaturan</button>
    </form>
</x-layout>
