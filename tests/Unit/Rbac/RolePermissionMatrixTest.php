<?php

use App\Enums\RoleName;
use App\Services\Rbac\RoleDashboardResolver;
use App\Support\Rbac\PermissionCatalog;
use App\Support\Rbac\RolePermissionMatrix;

it('defines all canonical roles and only catalogued permissions', function () {
    $matrix = RolePermissionMatrix::definitions();
    $catalog = PermissionCatalog::all();

    expect(array_keys($matrix))->toBe(array_map(static fn (RoleName $role): string => $role->value, RoleName::cases()))
        ->and(count($catalog))->toBe(count(array_unique($catalog)));

    foreach ($matrix as $permissions) {
        expect(array_diff($permissions, $catalog))->toBe([]);
    }
});

it('keeps least privilege boundaries distinct from member entitlements', function () {
    $matrix = RolePermissionMatrix::definitions();

    expect($matrix[RoleName::Member->value])->toBe(['member.portal'])
        ->and($matrix[RoleName::CustomerService->value])->toContain('members.lookup.safe', 'question_reports.support_safe')
        ->and($matrix[RoleName::CustomerService->value])->not->toContain('questions.answer_key.read', 'questions.update', 'payments.refund', 'roles.manage')
        ->and($matrix[RoleName::Mentor->value])->toContain('mentor.schedule.view_own', 'mentor.cohorts.view_assigned')
        ->and($matrix[RoleName::Mentor->value])->not->toContain('users.view', 'payments.view', 'questions.answer_key.read')
        ->and($matrix[RoleName::Staff->value])->not->toContain('exams.publish', 'roles.manage', 'payments.view');
});

it('provides a distinct operational dashboard for every backoffice role', function () {
    $resolver = new RoleDashboardResolver;
    $titles = [];

    foreach (array_filter(RoleName::cases(), static fn (RoleName $role): bool => $role->isBackoffice()) as $role) {
        $dashboard = $resolver->forRole($role);
        $titles[] = $dashboard->title;
        expect($dashboard->role)->toBe($role)
            ->and($dashboard->widgets)->toHaveCount(4)
            ->and($dashboard->focusItems)->toHaveCount(3);
    }

    expect($titles)->toHaveCount(count(array_unique($titles)));
});
