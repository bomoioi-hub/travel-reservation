<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    /**
     * Jejak audit tidak pernah diperbarui, jadi hanya ada waktu pembuatan.
     */
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'description', 'changes', 'ip_address'];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
        ];
    }

    /**
     * Pelaku tetap ditampilkan walaupun akunnya sudah dihapus (soft delete).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
