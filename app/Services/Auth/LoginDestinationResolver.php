<?php

namespace App\Services\Auth;

use App\Enums\RoleName;
use App\Models\User;

final class LoginDestinationResolver
{
    public function for(User $user): string
    {
        if ($user->hasRole(RoleName::Member->value)) {
            return route('member.dashboard');
        }

        if ($user->hasRole(RoleName::Mentor->value)) {
            return route('mentor.dashboard');
        }

        if ($user->can('backoffice.access')) {
            return route('admin.dashboard');
        }

        return route('home');
    }
}
