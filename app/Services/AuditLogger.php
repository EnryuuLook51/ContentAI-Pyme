<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/** Registra operaciones relevantes en audit_logs (quién, qué, sobre qué registro). */
class AuditLogger
{
    public function record(string $action, Model|string $entity, ?int $entityId = null, array $details = []): void
    {
        $user = auth()->user();
        AuditLog::create([
            'user_id' => $user?->id,
            'action' => $action,
            'entity_type' => is_string($entity) ? $entity : class_basename($entity),
            'entity_id' => is_string($entity) ? $entityId : $entity->getKey(),
            'ip_address' => request()?->ip(),
            'details_json' => $details ?: null,
        ]);
    }
}
