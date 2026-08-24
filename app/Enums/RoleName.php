<?php

namespace App\Enums;

enum RoleName: string
{
    case Superadmin = 'Superadmin';
    case Admin = 'Admin';
    case Staff = 'Staff';
    case CustomerService = 'Customer Service';
    case Mentor = 'Mentor';
    case Member = 'Member';

    public function label(): string
    {
        return match ($this) {
            self::CustomerService => 'Customer Service',
            default => $this->value,
        };
    }

    public function isBackoffice(): bool
    {
        return $this !== self::Member;
    }
}
