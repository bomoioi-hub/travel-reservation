<x-layout title="Hotel">
    <h1 class="mb-4">Hotel</h1>
    <form class="row g-3 align-items-end mb-5" method="GET" role="search">
        <div class="col-md-6"><label class="form-label" for="kota">Kota</label><input class="form-control" id="kota" name="kota" value="{{ $filters['kota'] ?? '' }}" maxlength="100"></div>
        <div class="col-md-3"><button class="btn btn-primary w-100">Cari hotel</button></div>
    </form>
    @forelse ($hotels as $hotel)
        <article class="offer">
            <div class="offer-main"><h2>{{ $hotel->name }}</h2><p class="mb-0">{{ $hotel->city }}<br><span class="text-secondary">{{ $hotel->address }}</span></p></div>
            <div class="offer-side">
                <span class="text-secondary">Mulai</span><strong class="price"><x-rupiah :value="$hotel->room_types_min_price_per_night" /></strong><span class="text-secondary">per malam</span>
                <a class="btn btn-primary mt-2" href="{{ route('catalog.hotel', $hotel) }}" aria-label="Lihat kamar {{ $hotel->name }}">Lihat kamar</a>
            </div>
        </article>
    @empty
        <p class="lead-text">Tidak ada hotel yang cocok. Coba nama kota lain atau kosongkan pencarian.</p>
    @endforelse
    {{ $hotels->links() }}
</x-layout>
