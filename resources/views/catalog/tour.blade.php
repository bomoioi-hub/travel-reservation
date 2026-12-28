<x-layout :title="$package->name">
    <h1>{{ $package->name }}</h1>
    <p class="lead-text">{{ $package->destination }}, {{ $package->duration_days }} hari</p>
    <p class="preserve lead-text text-body">{{ $package->description }}</p>
    <h2 class="mt-5 mb-3">Tanggal keberangkatan</h2>
    @forelse ($departures as $departure)
        <article class="offer">
            <div class="offer-main"><h2><x-tanggal :value="$departure->departs_on" /></h2><p class="mb-0">Kembali <x-tanggal :value="$departure->departs_on->addDays($package->duration_days - 1)" /></p></div>
            <div class="offer-side">
                <strong class="price"><x-rupiah :value="$departure->price" /></strong><span class="text-secondary">per peserta</span>
                @include('catalog._order', ['type' => 'tour_departure', 'product' => $departure, 'available' => $departure->quota - $departure->quota_booked, 'unit' => 'tempat'])
            </div>
        </article>
    @empty
        <p class="lead-text">Belum ada tanggal keberangkatan yang dibuka untuk paket ini.</p>
    @endforelse
</x-layout>
