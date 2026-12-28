<x-layout :title="$room->exists ? 'Ubah kamar' : 'Tambah kamar'">
    <h1>{{ $room->exists ? 'Ubah kamar' : 'Tambah kamar' }}</h1>
    <p class="lead-text mb-4">{{ $hotel->name }}, {{ $hotel->city }}</p>
    <form class="form-narrow" method="POST" action="{{ $room->exists ? route('manage.hotels.rooms.update', [$hotel, $room]) : route('manage.hotels.rooms.store', $hotel) }}">
        @csrf
        @if ($room->exists) @method('PUT') @endif
        <x-field name="name" label="Jenis kamar" :value="$room->name" maxlength="100" required />
        <x-field name="capacity" label="Kapasitas tamu per kamar" type="number" :value="$room->capacity" min="1" max="20" required />
        <x-field name="rooms_total" label="Jumlah kamar" type="number" :value="$room->rooms_total" min="1" required />
        <x-field name="price_per_night" label="Harga per malam (Rp)" type="number" :value="$room->price_per_night" min="1" required />
        <x-aktif :value="$room->is_active" />
        <button class="btn btn-primary">Simpan kamar</button>
        <a class="btn btn-link" href="{{ route('manage.hotels.edit', $hotel) }}">Batal</a>
    </form>
</x-layout>
