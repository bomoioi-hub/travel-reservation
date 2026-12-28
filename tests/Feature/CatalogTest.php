<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Flight;
use App\Models\Hotel;
use App\Models\RoomType;
use App\Models\TourDeparture;
use App\Models\TourPackage;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        $this->travelTo('2027-01-04 03:00:00');
    }

    public function test_catalog_shows_only_sellable_products(): void
    {
        Flight::factory()->create(['destination' => 'Kota Tampil']);
        Flight::factory()->create(['destination' => 'Kota Lewat', 'departs_at' => now()->subHour()]);
        Flight::factory()->create(['destination' => 'Kota Mati', 'is_active' => false]);
        Flight::factory()->create(['destination' => 'Kota Operator Nonaktif', 'operator_id' => User::factory()->role(RoleName::FlightOperator)->inactive()]);

        $this->get(route('catalog.flights'))->assertOk()->assertSee('Kota Tampil')
            ->assertDontSee('Kota Lewat')->assertDontSee('Kota Mati')->assertDontSee('Kota Operator Nonaktif');

        $room = RoomType::factory()->create();
        $empty = Hotel::factory()->create(['name' => 'Tanpa Kamar']);
        $this->get(route('catalog.hotels'))->assertSee($room->hotel->name)->assertDontSee($empty->name);
        $this->get(route('catalog.hotel', $room->hotel))->assertOk()->assertSee('Sisa 3 kamar');
        $this->get(route('catalog.hotel', [$room->hotel, 'masuk' => 'ngawur', 'keluar' => '1990-01-01']))->assertOk();

        $departure = TourDeparture::factory()->create();
        TourDeparture::factory()->create(['departs_on' => '2027-01-04', 'tour_package_id' => TourPackage::factory()->create(['name' => 'Tur Hari Ini'])]);
        $this->get(route('catalog.tours'))->assertSee($departure->package->name)->assertDontSee('Tur Hari Ini');
        $this->get(route('catalog.tour', $departure->package))->assertOk();
    }

    public function test_flight_date_search_uses_the_system_timezone(): void
    {
        // 22.00 UTC tanggal 9 adalah 05.00 WIB tanggal 10.
        Flight::factory()->create(['flight_number' => 'NA 777', 'departs_at' => '2027-01-09 22:00:00', 'arrives_at' => '2027-01-10 00:00:00']);

        $this->get(route('catalog.flights', ['tanggal' => '2027-01-10']))->assertSee('NA 777')->assertSeeInOrder(['05.00', '07.00', '10 Jan 2027, waktu WIB']);
        $this->get(route('catalog.flights', ['tanggal' => '2027-01-09']))->assertDontSee('NA 777');
    }

    public function test_operator_manages_only_own_products_of_own_type(): void
    {
        $operator = User::factory()->role(RoleName::FlightOperator)->create();
        $other = Flight::factory()->create(['flight_number' => 'ZZ 999']);
        $this->actingAs($operator);
        $payload = [
            'airline' => 'Nusantara Air', 'flight_number' => 'NA 1', 'origin' => 'Medan', 'destination' => 'Batam',
            'departs_at' => '2027-02-01T08:00', 'arrives_at' => '2027-02-01T09:30', 'price' => 800000, 'seats_total' => 50, 'is_active' => 1,
            'operator_id' => $other->operator_id,
        ];

        $this->post(route('manage.flights.store'), $payload)->assertRedirect(route('manage.flights.index'));
        $flight = Flight::where('flight_number', 'NA 1')->firstOrFail();
        $this->assertSame($operator->id, $flight->operator_id);
        $this->assertSame('2027-02-01 01:00:00', $flight->departs_at->toDateTimeString());

        $this->get(route('manage.index'))->assertRedirect(route('manage.flights.index'));
        $this->get(route('manage.flights.index'))->assertSee('NA 1')->assertDontSee('ZZ 999');
        $this->get(route('manage.flights.edit', $flight))->assertOk()->assertSee('2027-02-01T08:00');
        $this->get(route('manage.flights.edit', $other))->assertNotFound();
        $this->put(route('manage.flights.update', $other), $payload)->assertNotFound();
        $this->get(route('manage.hotels.index'))->assertForbidden();
        $this->post(route('manage.tours.store'), [])->assertForbidden();
    }

    public function test_customer_and_guest_cannot_manage_products(): void
    {
        $this->get(route('manage.flights.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('manage.flights.index'))->assertForbidden();
    }

    public function test_owner_manages_every_type_for_a_chosen_operator(): void
    {
        $this->actingAs(User::factory()->role(RoleName::Owner)->create());
        $hotelOperator = User::factory()->role(RoleName::HotelOperator)->create();
        $payload = ['name' => 'Hotel Baru', 'city' => 'Medan', 'address' => 'Jalan 1', 'is_active' => 1];

        $this->post(route('manage.hotels.store'), $payload)->assertSessionHasErrors('operator_id');
        $wrongRole = User::factory()->role(RoleName::TourOperator)->create();
        $this->post(route('manage.hotels.store'), [...$payload, 'operator_id' => $wrongRole->id])->assertSessionHasErrors('operator_id');
        $this->post(route('manage.hotels.store'), [...$payload, 'operator_id' => $hotelOperator->id])->assertSessionHasNoErrors();
        $hotel = Hotel::where('name', 'Hotel Baru')->firstOrFail();

        $this->post(route('manage.hotels.rooms.store', $hotel), ['name' => 'Suite', 'capacity' => 2, 'rooms_total' => 4, 'price_per_night' => 700000, 'is_active' => 1])
            ->assertRedirect(route('manage.hotels.edit', $hotel));
        $room = $hotel->roomTypes()->firstOrFail();

        $tour = TourPackage::factory()->create();
        $this->post(route('manage.tours.departures.store', $tour), ['departs_on' => '2027-01-04', 'price' => 1, 'quota' => 5])->assertSessionHasErrors('departs_on');
        $this->post(route('manage.tours.departures.store', $tour), ['departs_on' => '2027-03-01', 'price' => 500000, 'quota' => 5, 'is_active' => 1])->assertSessionHasNoErrors();
        $departure = $tour->departures()->firstOrFail();

        foreach ([
            route('manage.flights.index'), route('manage.flights.create'), route('manage.hotels.index'), route('manage.hotels.create'),
            route('manage.hotels.edit', $hotel), route('manage.hotels.rooms.create', $hotel), route('manage.hotels.rooms.edit', [$hotel, $room]),
            route('manage.tours.index'), route('manage.tours.create'), route('manage.tours.edit', $tour),
            route('manage.tours.departures.create', $tour), route('manage.tours.departures.edit', [$tour, $departure]),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_capacity_cannot_drop_below_what_is_already_booked(): void
    {
        $departure = TourDeparture::factory()->create();
        $departure->reserve(4, '', '');
        $room = RoomType::factory()->create();
        $room->reserve(2, '2027-01-10', '2027-01-12');
        $this->actingAs(User::factory()->role(RoleName::Owner)->create());

        $this->put(route('manage.tours.departures.update', [$departure->package, $departure]), ['price' => 1000, 'quota' => 3])->assertSessionHasErrors('quota');
        $this->put(route('manage.hotels.rooms.update', [$room->hotel, $room]), ['name' => 'A', 'capacity' => 2, 'rooms_total' => 1, 'price_per_night' => 1])->assertSessionHasErrors('rooms_total');

        $originalDate = $departure->departs_on->toDateString();
        $this->put(route('manage.tours.departures.update', [$departure->package, $departure]), ['price' => 1000, 'quota' => 8, 'departs_on' => '2027-05-05'])->assertSessionHasNoErrors();
        $this->assertSame($originalDate, $departure->fresh()->departs_on->toDateString());
    }

    public function test_room_availability_follows_the_busiest_night_and_excludes_checkout(): void
    {
        $room = RoomType::factory()->create();
        $room->reserve(2, '2027-01-10', '2027-01-12');
        $room->reserve(1, '2027-01-11', '2027-01-13');

        $this->assertSame(1, $room->availableUnits('2027-01-10', '2027-01-11'));
        $this->assertSame(0, $room->availableUnits('2027-01-10', '2027-01-12'));
        $this->assertSame(3, $room->availableUnits('2027-01-13', '2027-01-15'));

        $room->release(2, '2027-01-10', '2027-01-12');
        $this->assertSame(2, $room->availableUnits('2027-01-10', '2027-01-13'));
        $this->assertSame(1_500_000, $room->priceFor('2027-01-10', '2027-01-13'));
    }
}
