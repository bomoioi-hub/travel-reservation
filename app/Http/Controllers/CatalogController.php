<?php

namespace App\Http\Controllers;

use App\Models\Flight;
use App\Models\Hotel;
use App\Models\TourPackage;
use App\Services\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public const MAX_NIGHTS = 30;

    public function __construct(private Settings $settings) {}

    public function flights(Request $request): View
    {
        $filters = $request->validate([
            'asal' => ['nullable', 'string', 'max:100'],
            'tujuan' => ['nullable', 'string', 'max:100'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $flights = Flight::published()
            ->where('departs_at', '>', now())
            ->when($filters['asal'] ?? null, fn (Builder $query, string $origin) => $query->where('origin', 'like', $this->contains($origin)))
            ->when($filters['tujuan'] ?? null, fn (Builder $query, string $destination) => $query->where('destination', 'like', $this->contains($destination)))
            ->when($filters['tanggal'] ?? null, function (Builder $query, string $date): void {
                $start = CarbonImmutable::parse($date, $this->settings->timezone());
                $query->where('departs_at', '>=', $start->utc())->where('departs_at', '<', $start->addDay()->utc());
            })
            ->orderBy('departs_at')
            ->paginate(20)
            ->withQueryString();

        return view('catalog.flights', compact('flights', 'filters'));
    }

    public function hotels(Request $request): View
    {
        $filters = $request->validate(['kota' => ['nullable', 'string', 'max:100']]);

        $hotels = Hotel::published()
            ->whereHas('roomTypes', fn (Builder $query) => $query->where('is_active', true))
            ->withMin(['roomTypes' => fn (Builder $query) => $query->where('is_active', true)], 'price_per_night')
            ->when($filters['kota'] ?? null, fn (Builder $query, string $city) => $query->where('city', 'like', $this->contains($city)))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('catalog.hotels', compact('hotels', 'filters'));
    }

    public function hotel(Request $request, int $hotel): View
    {
        $hotel = Hotel::published()->findOrFail($hotel);
        $today = CarbonImmutable::parse($this->settings->today());
        $checkIn = $this->date($request->query('masuk')) ?? $today->addDay();
        $checkIn = $checkIn->lt($today) ? $today : $checkIn;
        $checkOut = $this->date($request->query('keluar')) ?? $checkIn->addDay();

        if ($checkOut->lte($checkIn) || $checkIn->diffInDays($checkOut) > self::MAX_NIGHTS) {
            $checkOut = $checkIn->addDay();
        }

        return view('catalog.hotel', [
            'hotel' => $hotel,
            'rooms' => $hotel->roomTypes()->where('is_active', true)->orderBy('price_per_night')->get(),
            'today' => $today->toDateString(),
            'checkIn' => $checkIn->toDateString(),
            'checkOut' => $checkOut->toDateString(),
        ]);
    }

    public function tours(Request $request): View
    {
        $filters = $request->validate(['tujuan' => ['nullable', 'string', 'max:100']]);

        $packages = TourPackage::published()
            ->whereHas('departures', fn (Builder $query) => $query->upcoming())
            ->withMin(['departures' => fn (Builder $query) => $query->upcoming()], 'price')
            ->when($filters['tujuan'] ?? null, fn (Builder $query, string $destination) => $query->whereAny(['destination', 'name'], 'like', $this->contains($destination)))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('catalog.tours', compact('packages', 'filters'));
    }

    public function tour(int $tour): View
    {
        $package = TourPackage::published()->findOrFail($tour);

        return view('catalog.tour', ['package' => $package, 'departures' => $package->departures()->upcoming()->orderBy('departs_on')->get()]);
    }

    private function contains(string $term): string
    {
        return '%'.addcslashes($term, '%_\\').'%';
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        return is_string($value) && CarbonImmutable::hasFormat($value, 'Y-m-d') ? CarbonImmutable::parse($value) : null;
    }
}
