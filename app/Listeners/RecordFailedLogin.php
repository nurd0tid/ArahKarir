<?php

namespace App\Listeners;

use App\Enums\SecurityEventType;
use App\Services\Auth\SecurityEventRecorder;
use Illuminate\Auth\Events\Failed;
use Illuminate\Http\Request;

final readonly class RecordFailedLogin
{
    public function __construct(
        private SecurityEventRecorder $events,
        private Request $request,
    ) {}

    public function handle(Failed $event): void
    {
        $identifier = $event->credentials['email'] ?? null;
        $this->events->record(
            SecurityEventType::LoginFailed,
            $this->request,
            identifier: is_string($identifier) ? $identifier : null,
        );
    }
}
