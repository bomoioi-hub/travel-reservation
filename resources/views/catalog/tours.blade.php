<x-layout title="Tur">
    <h1 class="mb-4">Paket tur</h1>
    <form class="row g-3 align-items-end mb-5" method="GET" role="search">
        <div class="col-md-6"><label class="form-label" for="tujuan">Tujuan atau nama paket</label><input class="form-control" id="tujuan" name="tujuan" value="{{ $filters['tujuan'] ?? '' }}" maxlength="100"></div>
        <div class="col-md-3"><button class="btn btn-primary w-100">Cari paket</button></div>
    </form>
    @forelse ($packages as $package)
        <article class="offer">
            <div class="offer-main"><h2>{{ $package->name }}</h2><p class="mb-0">{{ $package->destination }}, {{ $package->duration_days }} hari<br><span class="text-secondary">{{ str($package->description)->squish()->limit(140) }}</span></p></div>
            <div class="offer-side">
                <span class="text-secondary">Mulai</span><strong class="price"><x-rupiah :value="$package->departures_min_price" /></strong><span class="text-secondary">per peserta</span>
                <a class="btn btn-primary mt-2" href="{{ route('catalog.tour', $package) }}" aria-label="Lihat tanggal {{ $package->name }}">Lihat tanggal</a>
            </div>
        </article>
    @empty
        <p class="lead-text">Tidak ada paket yang cocok. Coba tujuan lain atau kosongkan pencarian.</p>
    @endforelse
    {{ $packages->links() }}
</x-layout>
