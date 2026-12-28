<?php

namespace App\Models\Concerns;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToOperator
{
    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id')->withTrashed();
    }

    /**
     * Owner mengelola semua produk, operator hanya miliknya sendiri.
     */
    public function scopeManagedBy(Builder $query, User $user): void
    {
        if ($user->roleName() !== RoleName::Owner) {
            $query->where('operator_id', $user->id);
        }
    }

    /**
     * Produk aktif dari operator yang akunnya aktif.
     */
    public function scopePublished(Builder $query): void
    {
        $query->where($this->qualifyColumn('is_active'), true)
            ->whereHas('operator', fn (Builder $operator) => $operator->where('is_active', true)->whereNull('deleted_at'));
    }

    public function isPublished(): bool
    {
        return $this->is_active && $this->operator->is_active && ! $this->operator->trashed();
    }
}
