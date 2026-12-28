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
        <button class="btn btn-primary">Simpan pengaturan</button>
    </form>
</x-layout>
