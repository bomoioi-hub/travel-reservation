@php($isBooked = $departure->quota_booked > 0)
<x-layout :title="$departure->exists ? 'Ubah keberangkatan' : 'Tambah keberangkatan'">
    <h1>{{ $departure->exists ? 'Ubah keberangkatan' : 'Tambah keberangkatan' }}</h1>
    <p class="lead-text mb-4">{{ $package->name }}, {{ $package->duration_days }} hari</p>
    <form class="form-narrow" method="POST" action="{{ $departure->exists ? route('manage.tours.departures.update', [$package, $departure]) : route('manage.tours.departures.store', $package) }}">
        @csrf
        @if ($departure->exists) @method('PUT') @endif
        <x-field name="departs_on" label="Tanggal berangkat" type="date" :value="$departure->departs_on?->toDateString()" :disabled="$isBooked" :required="! $isBooked"
            :hint="$isBooked ? 'Tanggal tidak dapat diubah karena sudah ada peserta.' : null" />
        <x-field name="price" label="Harga per peserta (Rp)" type="number" :value="$departure->price" min="1" required />
        <x-field name="quota" label="Kuota peserta" type="number" :value="$departure->quota" :min="max(1, $departure->quota_booked)" required />
        <x-aktif :value="$departure->is_active" />
        <button class="btn btn-primary">Simpan tanggal</button>
        <a class="btn btn-link" href="{{ route('manage.tours.edit', $package) }}">Batal</a>
    </form>
</x-layout>
