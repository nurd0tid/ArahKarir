<?php

namespace App\Models\Concerns;

use LogicException;

trait IsImmutableRecord
{
    protected static function bootIsImmutableRecord(): void
    {
        static::updating(function (): void {
            throw new LogicException('Published snapshot records are immutable.');
        });
        static::deleting(function (): void {
            throw new LogicException('Published snapshot records cannot be deleted.');
        });
    }
}
