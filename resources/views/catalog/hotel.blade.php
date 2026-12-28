<x-layout :title="$hotel->name">
    <h1>{{ $hotel->name }}</h1>
    <p class="lead-text">{{ $hotel->address }}, {{ $hotel->city }}</p>
    @if ($hotel->description)<p class="lead-text text-body preserve">{{ $hotel->description }}</p>@endif
    <form class="row g-3 align-items-end my-4" method="GET">
        <div class="col-md-3"><label class="form-label" for="masuk">Check-in</label><input class="form-control" id="masuk" name="masuk" type="date" min="{{ $today }}" value="{{ $checkIn }}" required></div>
        <div class="col-md-3"><label class="form-label" for="keluar">Check-out</label><input class="form-control" id="keluar" name="keluar" type="date" min="{{ $today }}" value="{{ $checkOut }}" required></div>
        <div class="col-md-3"><button class="btn btn-outline-ink w-100">Periksa kamar</button></div>
    </form>
    <p>Kamar untuk <x-tanggal :value="$checkIn" /> sampai <x-tanggal :value="$checkOut" /></p>
    @foreach ($rooms as $room)
        <article class="offer">
            <div class="offer-main"><h2>{{ $room->name }}</h2><p class="mb-0">Maksimal {{ $room->capacity }} tamu per kamar<br><x-rupiah :value="$room->price_per_night" /> per malam</p></div>
            <div class="offer-side">
                <strong class="price"><x-rupiah :value="$room->priceFor($checkIn, $checkOut)" /></strong><span class="text-secondary">per kamar untuk {{ (int) Carbon\CarbonImmutable::parse($checkIn)->diffInDays($checkOut) }} malam</span>
                @include('catalog._order', ['type' => 'room_type', 'product' => $room, 'available' => $room->availableUnits($checkIn, $checkOut), 'unit' => 'kamar', 'startsOn' => $checkIn, 'endsOn' => $checkOut])
            </div>
        </article>
    @endforeach
</x-layout>
