<?php

namespace App\Data\Rbac;

use App\Enums\RoleName;

final readonly class RoleDashboard
{
    /** @param list<array{label: string, value: string, description: string, tone: string, route: string|null, action: string|null}> $widgets
     * @param  list<string>  $focusItems
     */
    public function __construct(
        public RoleName $role,
        public string $eyebrow,
        public string $title,
        public string $description,
        public array $widgets,
        public array $focusItems,
    ) {}
}
