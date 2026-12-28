<?php

namespace App\Http\Controllers\Manage;

use App\Enums\RoleName;
use App\Models\Hotel;
use App\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HotelController extends ProductController
{
    public function list(Request $request): View
    {
        return view('manage.hotels.index', [
            'hotels' => Hotel::managedBy($request->user())->with('operator')->withCount('roomTypes')->orderBy('name')->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new Hotel(['is_active' => true]));
    }

    public function edit(Request $request, int $hotel): View
    {
        return $this->form($request, $this->manageable(Hotel::query(), $request, $hotel));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Hotel);
    }

    public function update(Request $request, int $hotel): RedirectResponse
    {
        return $this->save($request, $this->manageable(Hotel::query(), $request, $hotel));
    }

    public function createRoom(Request $request, int $hotel): View
    {
        return view('manage.hotels.room', ['hotel' => $this->manageable(Hotel::query(), $request, $hotel), 'room' => new RoomType(['is_active' => true])]);
    }

    public function editRoom(Request $request, int $hotel, int $room): View
    {
        $hotel = $this->manageable(Hotel::query(), $request, $hotel);

        return view('manage.hotels.room', ['hotel' => $hotel, 'room' => $hotel->roomTypes()->findOrFail($room)]);
    }

    public function storeRoom(Request $request, int $hotel): RedirectResponse
    {
        $hotel = $this->manageable(Hotel::query(), $request, $hotel);

        return $this->saveRoom($request, $hotel, $hotel->roomTypes()->make());
    }

    public function updateRoom(Request $request, int $hotel, int $room): RedirectResponse
    {
        $hotel = $this->manageable(Hotel::query(), $request, $hotel);

        return $this->saveRoom($request, $hotel, $hotel->roomTypes()->findOrFail($room));
    }

    private function form(Request $request, Hotel $hotel): View
    {
        return view('manage.hotels.form', [
            'hotel' => $hotel,
            'rooms' => $hotel->exists ? $hotel->roomTypes()->orderBy('price_per_night')->get() : collect(),
            'operators' => $this->operators($request, RoleName::HotelOperator),
        ]);
    }

    private function save(Request $request, Hotel $hotel): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:3000'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['operator_id'] = $this->operatorId($request, RoleName::HotelOperator, $hotel->operator_id);
        $this->persist($hotel, $data, "hotel {$data['name']}");

        return redirect()->route('manage.hotels.edit', $hotel)->with('status', "Hotel {$hotel->name} disimpan.");
    }

    private function saveRoom(Request $request, Hotel $hotel, RoomType $room): RedirectResponse
    {
        $minimumRooms = max(1, $room->exists ? $room->busiestUpcomingNight() : 0);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'between:1,20'],
            'rooms_total' => ['required', 'integer', "between:{$minimumRooms},1000"],
            'price_per_night' => ['required', 'integer', 'between:1,1000000000'],
        ], ['rooms_total.between' => 'Jumlah kamar harus antara :min dan :max, dan tidak boleh kurang dari kamar yang sudah dipesan pada malam tersibuk.']);
        $data['is_active'] = $request->boolean('is_active');
        $this->persist($room, $data, "kamar {$data['name']} di {$hotel->name}");

        return redirect()->route('manage.hotels.edit', $hotel)->with('status', "Kamar {$room->name} disimpan.");
    }
}
