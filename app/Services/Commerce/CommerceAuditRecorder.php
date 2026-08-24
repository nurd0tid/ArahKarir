<?php

namespace App\Services\Commerce;

use App\Models\CommerceAuditEvent;
use App\Models\User;
use Illuminate\Http\Request;

final class CommerceAuditRecorder
{
    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function record(string $action, string $entityType, string $entityPublicId, ?User $actor = null, ?Request $request = null, ?array $old = null, ?array $new = null, ?string $reason = null): CommerceAuditEvent
    {
        $event = new CommerceAuditEvent(['action' => $action, 'entity_type' => $entityType, 'entity_public_id' => $entityPublicId, 'old_values' => $old, 'new_values' => $new, 'reason' => $reason, 'request_id' => $request?->attributes->get('request_id'), 'created_at' => now()]);
        if ($actor) {
            $event->actor()->associate($actor);
        }
        $event->save();

        return $event;
    }
}
