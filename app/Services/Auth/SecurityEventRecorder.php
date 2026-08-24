<?php

namespace App\Services\Auth;

use App\Enums\SecurityEventType;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Support\Security\DeviceLabelResolver;
use App\Support\Security\SecurityMetadata;
use Illuminate\Http\Request;

final readonly class SecurityEventRecorder
{
    public function __construct(
        private SecurityMetadata $metadata,
        private DeviceLabelResolver $devices,
    ) {}

    /** @param array<string, bool|int|string|null> $context */
    public function record(
        SecurityEventType $type,
        Request $request,
        ?User $user = null,
        ?string $identifier = null,
        array $context = [],
    ): SecurityEvent {
        $event = new SecurityEvent([
            'event' => $type,
            'request_id' => $this->requestId($request),
            'identifier_hash' => $this->metadata->hash($identifier === null ? null : mb_strtolower(trim($identifier))),
            'ip_hash' => $this->metadata->hash($request->ip()),
            'device_label' => $this->devices->resolve($request->userAgent()),
            'metadata' => $context === [] ? null : $context,
            'occurred_at' => now(),
        ]);

        if ($user !== null) {
            $event->user()->associate($user);
        }

        $event->save();

        return $event;
    }

    private function requestId(Request $request): ?string
    {
        $requestId = $request->attributes->get('request_id');

        return is_string($requestId) && strlen($requestId) === 26 ? $requestId : null;
    }
}
