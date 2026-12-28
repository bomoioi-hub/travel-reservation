<?php

namespace App\Http\Controllers\Manage;

use App\Enums\RoleName;
use App\Models\Flight;
use App\Services\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FlightController extends ProductController
{
    public function list(Request $request): View
    {
        return view('manage.flights.index', [
            'flights' => Flight::managedBy($request->user())->with('operator')->orderByDesc('departs_at')->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new Flight(['is_active' => true]));
    }

    public function edit(Request $request, int $flight): View
    {
        return $this->form($request, $this->manageable(Flight::query(), $request, $flight));
    }

    public function store(Request $request, Settings $settings): RedirectResponse
    {
        return $this->save($request, $settings, new Flight);
    }

    public function update(Request $request, Settings $settings, int $flight): RedirectResponse
    {
        return $this->save($request, $settings, $this->manageable(Flight::query(), $request, $flight));
    }

    private function form(Request $request, Flight $flight): View
    {
        return view('manage.flights.form', ['flight' => $flight, 'operators' => $this->operators($request, RoleName::FlightOperator)]);
    }

    private function save(Request $request, Settings $settings, Flight $flight): RedirectResponse
    {
        $data = $request->validate([
            'airline' => ['required', 'string', 'max:100'],
            'flight_number' => ['required', 'string', 'max:20'],
            'origin' => ['required', 'string', 'max:100'],
            'destination' => ['required', 'string', 'max:100', 'different:origin'],
            'departs_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'arrives_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:departs_at'],
            'price' => ['required', 'integer', 'between:1,1000000000'],
            'seats_total' => ['required', 'integer', 'between:'.max(1, (int) $flight->seats_booked).',1000'],
        ], ['seats_total.between' => 'Jumlah kursi harus antara :min dan :max, dan tidak boleh kurang dari kursi yang sudah dipesan.']);

        foreach (['departs_at', 'arrives_at'] as $field) {
            $data[$field] = CarbonImmutable::createFromFormat('Y-m-d\TH:i', $data[$field], $settings->timezone())->startOfMinute()->utc();
        }

        $data['is_active'] = $request->boolean('is_active');
        $data['operator_id'] = $this->operatorId($request, RoleName::FlightOperator, $flight->operator_id);
        $this->persist($flight, $data, "penerbangan {$data['flight_number']}");

        return redirect()->route('manage.flights.index')->with('status', "Penerbangan {$flight->flight_number} disimpan.");
    }
}
