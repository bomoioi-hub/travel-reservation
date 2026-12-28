@inject('settings', App\Services\Settings::class)
@php
    $zone = App\Services\Settings::TIMEZONES[$settings->timezone()];
    $local = fn ($value) => $value?->setTimezone($settings->timezone())->format('Y-m-d\TH:i');
@endphp
<x-layout :title="$flight->exists ? 'Ubah penerbangan' : 'Tambah penerbangan'">
    <h1 class="mb-4">{{ $flight->exists ? 'Ubah penerbangan' : 'Tambah penerbangan' }}</h1>
    @if ($flight->seats_booked > 0)
        <div class="alert alert-warning form-medium">{{ $flight->seats_booked }} kursi sudah dipesan. Beri tahu customer bila Anda mengubah jadwal.</div>
    @endif
    <form class="form-medium" method="POST" action="{{ $flight->exists ? route('manage.flights.update', $flight) : route('manage.flights.store') }}">
        @csrf
        @if ($flight->exists) @method('PUT') @endif
        @include('manage._operator', ['current' => $flight->operator_id ? $flight->operator : null])
        <div class="row">
            <div class="col-sm-8"><x-field name="airline" label="Maskapai" :value="$flight->airline" maxlength="100" required /></div>
            <div class="col-sm-4"><x-field name="flight_number" label="Nomor" :value="$flight->flight_number" maxlength="20" required /></div>
            <div class="col-sm-6"><x-field name="origin" label="Kota asal" :value="$flight->origin" maxlength="100" required /></div>
            <div class="col-sm-6"><x-field name="destination" label="Kota tujuan" :value="$flight->destination" maxlength="100" required /></div>
            <div class="col-sm-6"><x-field name="departs_at" :label="'Berangkat ('.$zone.')'" type="datetime-local" :value="$local($flight->departs_at)" required /></div>
            <div class="col-sm-6"><x-field name="arrives_at" :label="'Tiba ('.$zone.')'" type="datetime-local" :value="$local($flight->arrives_at)" required /></div>
            <div class="col-sm-6"><x-field name="price" label="Harga per kursi (Rp)" type="number" :value="$flight->price" min="1" required /></div>
            <div class="col-sm-6"><x-field name="seats_total" label="Jumlah kursi" type="number" :value="$flight->seats_total" :min="max(1, $flight->seats_booked)" required /></div>
        </div>
        <x-aktif :value="$flight->is_active" />
        <button class="btn btn-primary">Simpan penerbangan</button>
        <a class="btn btn-link" href="{{ route('manage.flights.index') }}">Batal</a>
    </form>
</x-layout>
