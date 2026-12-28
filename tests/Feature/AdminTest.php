<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Settings;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RbacSeeder;
use Database\Seeders\SystemSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RbacSeeder::class, SystemSettingsSeeder::class]);
        $this->owner = User::factory()->role(RoleName::Owner)->create();
    }

    /**
     * @return array<string, array{RoleName}>
     */
    public static function nonOwnerRoles(): array
    {
        return [
            'operator penerbangan' => [RoleName::FlightOperator],
            'operator hotel' => [RoleName::HotelOperator],
            'operator tur' => [RoleName::TourOperator],
            'customer' => [RoleName::Customer],
        ];
    }

    #[DataProvider('nonOwnerRoles')]
    public function test_only_owner_reaches_admin_pages(RoleName $role): void
    {
        $user = User::factory()->role($role)->create();
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSee('Jejak audit');

        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.users.create'))->assertForbidden();
        $this->post(route('admin.users.store'), [])->assertForbidden();
        $this->put(route('admin.users.update', $user), ['role' => 'owner'])->assertForbidden();
        $this->patch(route('admin.users.status', $this->owner))->assertForbidden();
        $this->get(route('admin.settings.edit'))->assertForbidden();
        $this->put(route('admin.settings.update'), [])->assertForbidden();
        $this->get(route('admin.audit.index'))->assertForbidden();
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
    }

    public function test_owner_pages_render(): void
    {
        $this->actingAs($this->owner);

        foreach (['dashboard', 'profile.edit', 'admin.users.index', 'admin.users.create', 'admin.settings.edit', 'admin.audit.index'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('admin.users.edit', User::factory()->create()))->assertOk();
    }

    public function test_owner_creates_an_operator(): void
    {
        $payload = [
            'name' => 'Rudi', 'email' => 'rudi@hotel.id', 'role' => 'hotel_operator', 'phone' => '061 4567890',
            'password' => 'sandiAwal1', 'password_confirmation' => 'sandiAwal1',
        ];
        $this->actingAs($this->owner);

        $this->post(route('admin.users.store'), $payload)->assertSessionHasErrors('company_name');
        $this->post(route('admin.users.store'), [...$payload, 'company_name' => 'Hotel Toba'])->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'rudi@hotel.id')->firstOrFail();
        $this->assertSame(RoleName::HotelOperator, $user->roleName());
        $this->assertSame('Hotel Toba', $user->operatorProfile->company_name);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.created', 'subject_id' => $user->id, 'user_id' => $this->owner->id]);
        $this->assertStringNotContainsString('sandiAwal1', AuditLog::all()->toJson());
    }

    public function test_updating_a_user_records_changes_and_keeps_blank_password(): void
    {
        $user = User::factory()->create(['name' => 'Lama']);

        $this->actingAs($this->owner)->put(route('admin.users.update', $user), [
            'name' => 'Baru', 'email' => $user->email, 'role' => 'tour_operator', 'company_name' => 'Tur Danau', 'password' => '',
        ])->assertRedirect(route('admin.users.index'));

        $user->refresh();
        $this->assertSame(RoleName::TourOperator, $user->roleName());
        $this->assertTrue(Hash::check('password', $user->password));
        $changes = AuditLog::where('action', 'user.updated')->firstOrFail()->changes;
        $this->assertEquals(['from' => 'Lama', 'to' => 'Baru'], $changes['name']);
        $this->assertEquals(['from' => 'customer', 'to' => 'tour_operator'], $changes['role']);
    }

    public function test_owner_cannot_lock_themselves_out(): void
    {
        $this->actingAs($this->owner);

        $this->patch(route('admin.users.status', $this->owner))->assertSessionHasErrors('status');
        $this->put(route('admin.users.update', $this->owner), [
            'name' => 'X', 'email' => $this->owner->email, 'role' => 'customer',
        ])->assertSessionHasErrors('role');

        $this->assertTrue($this->owner->fresh()->is_active);
        $this->assertSame(RoleName::Owner, $this->owner->fresh()->roleName());
    }

    public function test_owner_toggles_status(): void
    {
        $user = User::factory()->create();
        $this->actingAs($this->owner);

        $this->patch(route('admin.users.status', $user));
        $this->assertFalse($user->fresh()->is_active);
        $this->patch(route('admin.users.status', $user));
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_user_list_can_be_searched_and_filtered(): void
    {
        User::factory()->create(['name' => 'Dewi Lestari']);
        User::factory()->role(RoleName::HotelOperator)->inactive()->create(['name' => 'Joko Hotel']);
        $this->actingAs($this->owner);

        $this->get(route('admin.users.index', ['cari' => 'dewi']))->assertSee('Dewi Lestari')->assertDontSee('Joko Hotel');
        $this->get(route('admin.users.index', ['peran' => 'hotel_operator', 'status' => 'nonaktif']))->assertSee('Joko Hotel')->assertDontSee('Dewi Lestari');
        $this->get(route('admin.users.index', ['cari' => '%']))->assertDontSee('Dewi Lestari');
        $this->get(route('admin.users.index', ['peran' => 'ngawur']))->assertOk();
    }

    public function test_settings_are_validated_saved_and_audited(): void
    {
        $this->actingAs($this->owner);

        $this->put(route('admin.settings.update'), ['booking_expiry_minutes' => 0, 'timezone' => 'Mars/Base'])
            ->assertSessionHasErrors(['booking_expiry_minutes', 'timezone']);
        $this->put(route('admin.settings.update'), [
            'booking_expiry_minutes' => 90, 'timezone' => 'Asia/Makassar', 'bank_name' => 'Bank A', 'account_number' => '123-456', 'account_holder' => 'PT Travel',
        ])
            ->assertSessionHasNoErrors();

        $settings = new Settings;
        $this->assertSame(90, $settings->bookingExpiryMinutes());
        $this->assertStringContainsString('20.00 WITA', $settings->formatDateTime(Date::parse('2026-12-29 12:00:00', 'UTC')));
        $this->assertSame(1, AuditLog::where('action', 'settings.updated')->count());

        $this->seed(SystemSettingsSeeder::class);
        $this->assertSame('90', SystemSetting::where('key', Settings::BOOKING_EXPIRY)->value('value'));
    }

    public function test_database_seeder_creates_one_owner_and_can_be_rerun(): void
    {
        $this->owner->forceDelete();
        config(['travel.owner.email' => 'pemilik@example.com', 'travel.owner.password' => 'sandiOwner1']);

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertSame(RoleName::Owner, User::firstOrFail()->roleName());
        $this->assertTrue(Hash::check('sandiOwner1', User::firstOrFail()->password));
    }
}
