<?php

namespace App\Models;

use App\Enums\RoleName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Kolom yang boleh diisi secara massal.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'is_active',
    ];

    /**
     * Kolom yang disembunyikan saat data user diubah menjadi JSON.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Tipe data setiap kolom.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Setiap user hanya punya satu peran.
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function customerProfile(): HasOne
    {
        return $this->hasOne(CustomerProfile::class);
    }

    public function operatorProfile(): HasOne
    {
        return $this->hasOne(OperatorProfile::class);
    }

    public function roleName(): RoleName
    {
        return RoleName::from($this->role->name);
    }

    /**
     * Izin selalu dibaca dari peran; tidak ada izin yang melekat langsung pada user.
     */
    public function hasPermission(string $permission): bool
    {
        return $this->role->permissions->contains('name', $permission);
    }

    /**
     * Profil yang sesuai dengan peran user. Owner tidak memiliki profil.
     */
    public function profile(): CustomerProfile|OperatorProfile|null
    {
        return match (true) {
            $this->roleName() === RoleName::Customer => $this->customerProfile,
            $this->roleName()->isOperator() => $this->operatorProfile,
            default => null,
        };
    }

    /**
     * Simpan profil sesuai peran. Kolom yang bukan milik profil itu diabaikan oleh $fillable.
     *
     * @param  array{phone?: ?string, address?: ?string, company_name?: ?string}  $attributes
     */
    public function saveProfile(array $attributes): void
    {
        $relation = match (true) {
            $this->roleName() === RoleName::Customer => $this->customerProfile(),
            $this->roleName()->isOperator() => $this->operatorProfile(),
            default => null,
        };

        $relation?->updateOrCreate([], $attributes);
        $this->unsetRelation('customerProfile')->unsetRelation('operatorProfile');
    }
}
