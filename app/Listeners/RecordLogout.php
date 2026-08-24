<?php

namespace App\Listeners;

use App\Enums\SecurityEventType;
use App\Models\User;
use App\Services\Auth\SecurityEventRecorder;
use App\Services\Auth\UserSessionManager;
use Illuminate\Auth\Events\Logout;
use Illuminate\Http\Request;

final readonly class RecordLogout
{
    public function __construct(
        private UserSessionManager $sessions,
        private SecurityEventRecorder $events,
        private Request $request,
    ) {}

    public function handle(Logout $event): void
    {
        if ($this->request->attributes->get('suppress_security_logout_event') === true
            || ! $event->user instanceof User) {
            return;
        }

        $this->sessions->revokeCurrent($this->request, $event->user, 'logout');
        $this->events->record(SecurityEventType::Logout, $this->request, $event->user);
    }
}
