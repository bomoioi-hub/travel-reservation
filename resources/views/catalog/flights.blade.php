<x-layout title="Penerbangan">
    <h1 class="mb-4">Penerbangan</h1>
    <form class="row g-3 align-items-end mb-5" method="GET" role="search">
        <div class="col-md-3"><label class="form-label" for="asal">Dari</label><input class="form-control" id="asal" name="asal" value="{{ $filters['asal'] ?? '' }}" maxlength="100"></div>
        <div class="col-md-3"><label class="form-label" for="tujuan">Ke</label><input class="form-control" id="tujuan" name="tujuan" value="{{ $filters['tujuan'] ?? '' }}" maxlength="100"></div>
        <div class="col-md-3"><label class="form-label" for="tanggal">Tanggal</label><input class="form-control" id="tanggal" name="tanggal" type="date" value="{{ $filters['tanggal'] ?? '' }}"></div>
        <div class="col-md-3"><button class="btn btn-primary w-100">Cari penerbangan</button></div>
    </form>
    @forelse ($flights as $flight)
        <article class="offer">
            <div class="offer-main">
                <h2>{{ $flight->origin }} ke {{ $flight->destination }}</h2>
                <p class="mb-0">{{ $flight->airline }} {{ $flight->flight_number }}<br>Berangkat <x-waktu :value="$flight->departs_at" />, tiba <x-waktu :value="$flight->arrives_at" /></p>
            </div>
            <div class="offer-side">
                <strong class="price"><x-rupiah :value="$flight->price" /></strong><span class="text-secondary">per kursi</span>
                @include('catalog._order', ['type' => 'flight', 'product' => $flight, 'available' => $flight->seats_total - $flight->seats_booked, 'unit' => 'kursi'])
            </div>
        </article>
    @empty
        <p class="lead-text">Tidak ada penerbangan yang cocok. Coba tanggal lain atau kosongkan pencarian.</p>
    @endforelse
    {{ $flights->links() }}
</x-layout>
