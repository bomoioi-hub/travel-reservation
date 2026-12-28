<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOperator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TourPackage extends Model
{
    use BelongsToOperator, HasFactory;

    protected $fillable = ['operator_id', 'name', 'destination', 'duration_days', 'description', 'is_active'];

    protected function casts(): array
    {
        return [
            'duration_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function departures(): HasMany
    {
        return $this->hasMany(TourDeparture::class);
    }
}
