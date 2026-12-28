<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogger
{
    public function __construct(private Request $request) {}

    /**
     * Jangan pernah mengirim password atau token ke parameter $changes.
     *
     * @param  array<string, array{from: mixed, to: mixed}>  $changes
     */
    public function record(string $action, string $description, ?Model $subject = null, array $changes = []): AuditLog
    {
        return AuditLog::create([
            'user_id' => $this->request->user()?->getKey(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'description' => str($description)->limit(250)->toString(),
            'changes' => $changes ?: null,
            'ip_address' => $this->request->ip(),
        ]);
    }
}
