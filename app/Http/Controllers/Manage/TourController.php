<?php

namespace App\Http\Controllers\Manage;

use App\Enums\RoleName;
use App\Models\TourDeparture;
use App\Models\TourPackage;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TourController extends ProductController
{
    public function list(Request $request): View
    {
        return view('manage.tours.index', [
            'packages' => TourPackage::managedBy($request->user())->with('operator')
                ->withCount(['departures' => fn ($query) => $query->upcoming()])->orderBy('name')->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new TourPackage(['is_active' => true]));
    }

    public function edit(Request $request, int $tour): View
    {
        return $this->form($request, $this->manageable(TourPackage::query(), $request, $tour));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new TourPackage);
    }

    public function update(Request $request, int $tour): RedirectResponse
    {
        return $this->save($request, $this->manageable(TourPackage::query(), $request, $tour));
    }

    public function createDeparture(Request $request, int $tour): View
    {
        return view('manage.tours.departure', [
            'package' => $this->manageable(TourPackage::query(), $request, $tour),
            'departure' => new TourDeparture(['is_active' => true]),
        ]);
    }

    public function editDeparture(Request $request, int $tour, int $departure): View
    {
        $package = $this->manageable(TourPackage::query(), $request, $tour);

        return view('manage.tours.departure', ['package' => $package, 'departure' => $package->departures()->findOrFail($departure)]);
    }

    public function storeDeparture(Request $request, Settings $settings, int $tour): RedirectResponse
    {
        $package = $this->manageable(TourPackage::query(), $request, $tour);

        return $this->saveDeparture($request, $settings, $package, $package->departures()->make());
    }

    public function updateDeparture(Request $request, Settings $settings, int $tour, int $departure): RedirectResponse
    {
        $package = $this->manageable(TourPackage::query(), $request, $tour);

        return $this->saveDeparture($request, $settings, $package, $package->departures()->findOrFail($departure));
    }

    private function form(Request $request, TourPackage $package): View
    {
        return view('manage.tours.form', [
            'package' => $package,
            'departures' => $package->exists ? $package->departures()->orderByDesc('departs_on')->get() : collect(),
            'operators' => $this->operators($request, RoleName::TourOperator),
        ]);
    }

    private function save(Request $request, TourPackage $package): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'destination' => ['required', 'string', 'max:100'],
            'duration_days' => ['required', 'integer', 'between:1,60'],
            'description' => ['required', 'string', 'max:5000'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['operator_id'] = $this->operatorId($request, RoleName::TourOperator, $package->operator_id);
        $this->persist($package, $data, "paket tur {$data['name']}");

        return redirect()->route('manage.tours.edit', $package)->with('status', "Paket {$package->name} disimpan.");
    }

    private function saveDeparture(Request $request, Settings $settings, TourPackage $package, TourDeparture $departure): RedirectResponse
    {
        $booked = (int) $departure->quota_booked;
        $rules = [
            'price' => ['required', 'integer', 'between:1,1000000000'],
            'quota' => ['required', 'integer', 'between:'.max(1, $booked).',1000'],
        ];

        // Tanggal keberangkatan yang sudah dipesan tidak boleh digeser diam-diam.
        if ($booked === 0) {
            $rules['departs_on'] = ['required', 'date_format:Y-m-d', 'after:'.$settings->today()];
        }

        $data = $request->validate($rules, ['quota.between' => 'Kuota harus antara :min dan :max, dan tidak boleh kurang dari peserta yang sudah memesan.']);
        $data['is_active'] = $request->boolean('is_active');
        $this->persist($departure, $data, "keberangkatan {$package->name}");

        return redirect()->route('manage.tours.edit', $package)->with('status', 'Tanggal keberangkatan disimpan.');
    }
}
