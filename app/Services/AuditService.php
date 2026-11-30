<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AuditService
{
    public function log(?User $actor, string $action, Model|string $entity, ?int $entityId = null, array $meta = []): AuditLog
    {
        if ($entity instanceof Model) {
            $type = class_basename($entity);
            $entityId = $entity->getKey();
        } else {
            $type = Str::studly($entity);
        }

        return AuditLog::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'entity_type' => $type,
            'entity_id' => $entityId,
            'meta' => $meta ?: null,
            'created_at' => now(),
        ]);
    }
}