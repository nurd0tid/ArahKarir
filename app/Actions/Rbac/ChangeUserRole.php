<?php

namespace App\Actions\Rbac;

use App\Enums\RoleName;
use App\Enums\SecurityEventType;
use App\Exceptions\LastSuperadminProtectionException;
use App\Models\User;
use App\Services\Auth\SecurityEventRecorder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final readonly class ChangeUserRole
{
    public function __construct(private SecurityEventRecorder $events) {}

    public function execute(User $actor, User $target, RoleName $newRole, string $reason, Request $request): void
    {
        if (! $actor->can('roles.manage')) {
            throw new AuthorizationException('Role management permission is required.');
        }

        DB::transaction(function () use ($actor, $target, $newRole, $reason, $request): void {
            $lockedTarget = User::query()->lockForUpdate()->findOrFail($target->getKey());
            $oldRoles = $lockedTarget->getRoleNames()->values()->all();

            if ($lockedTarget->hasRole(RoleName::Superadmin->value) && $newRole !== RoleName::Superadmin) {
                $superadminIds = User::role(RoleName::Superadmin->value)
                    ->lockForUpdate()
                    ->get(['users.id']);

                if ($superadminIds->count() <= 1) {
                    throw new LastSuperadminProtectionException;
                }
            }

            if ($oldRoles === [$newRole->value]) {
                return;
            }

            $lockedTarget->syncRoles([$newRole->value]);
            $this->events->record(
                SecurityEventType::RoleChanged,
                $request,
                $actor,
                $lockedTarget->email,
                [
                    'target_user_public_id' => $lockedTarget->public_id,
                    'old_roles' => implode(',', $oldRoles),
                    'new_role' => $newRole->value,
                    'reason' => $reason,
                ],
            );
        }, 3);
    }
}
