<?php

namespace App\Support\Rbac;

use App\Enums\RoleName;
use App\Models\User;
use App\Services\Rbac\RoleDashboardResolver;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use LogicException;

final readonly class BackofficeNavigation
{
    public function __construct(private RoleDashboardResolver $dashboards) {}

    /**
     * @return array{role: string, sections: list<array{label: string|null, items: list<array{label: string, icon: string, href: string, active: bool}>}>}
     */
    public function for(?User $user, ?RoleName $previewRole = null): array
    {
        $role = $previewRole ?? ($user === null ? null : $this->dashboards->primaryRole($user));

        abort_unless($role instanceof RoleName && $role->isBackoffice(), 403);
        $permissions = RolePermissionMatrix::definitions()[$role->value] ?? [];
        $allowed = static fn (string $permission): bool => $previewRole instanceof RoleName
            ? in_array($permission, $permissions, true)
            : $user?->can($permission) === true;

        $dashboardRoute = $role === RoleName::Mentor ? 'mentor.dashboard' : 'admin.dashboard';
        $definitions = [
            [null, [
                ['Dashboard', 'layout-dashboard', 'backoffice.access', $dashboardRoute],
                ['Users', 'users', 'users.view', 'admin.access.users.index'],
                ['Member Lookup', 'search', 'members.lookup.safe', 'admin.members.index'],
                ['Roles & Permissions', 'shield-check', 'roles.view', 'admin.access.roles.index'],
            ]],
            ['Programs & Commerce', [
                ['Seasons', 'calendar-range', 'seasons.manage', 'admin.seasons.index'],
                ['Plans & Pricing', 'badge-dollar-sign', 'plans.view', 'admin.plans.index'],
                ['Orders & Payments', 'credit-card', 'orders.view', 'admin.orders.index'],
                ['Subscriptions', 'badge-check', 'subscriptions.view', 'admin.subscriptions.index'],
            ]],
            ['Content & Exam', [
                ['Learning Content', 'book-open', 'learning.view', 'admin.learning.index'],
                ['Question Bank', 'file-question', 'questions.view', 'admin.questions.index'],
                ['Question Reports', 'message-square-warning', 'question_reports.read', 'admin.question-reports.index'],
                ['Tryouts & Booster', 'clipboard-check', 'exams.view', 'admin.exams.index'],
                ['Blog & CMS', 'newspaper', 'blog.view', 'admin.blog.index'],
            ]],
            ['Support & Teaching', [
                ['Support Tickets', 'life-buoy', 'support.view', 'admin.support.index'],
                ['Question Report Escalations', 'message-square-warning', 'question_reports.support_safe', 'admin.question-report-escalations.index', 'question_reports.read'],
                ['Mentors', 'users-round', 'mentors.view', 'admin.mentors.index'],
                ['Live Classes', 'video', 'live_classes.view', 'admin.live-classes.index'],
                ['My Schedule', 'calendar-clock', 'mentor.schedule.view_own', 'mentor.schedule.index', 'live_classes.view'],
                ['My Live Classes', 'video', 'live_classes.manage_own', 'mentor.live-classes.index', 'live_classes.view'],
                ['Assigned Cohorts', 'users-round', 'mentor.cohorts.view_assigned', 'mentor.cohorts.index', 'mentors.view'],
                ['Attendance', 'list-checks', 'attendance.manage_own', 'mentor.attendance.index', 'attendance.manage'],
            ]],
            ['Performance & System', [
                ['Rankings', 'bar-chart-3', 'rankings.view', 'admin.rankings.index'],
                ['Reports', 'chart-no-axes-combined', 'reports.view', 'admin.reports.index'],
                ['Audit Logs', 'scroll-text', 'audit.view', 'admin.audit.index'],
                ['System Health', 'activity', 'health.view', 'admin.system.health'],
                ['Settings', 'settings', 'settings.manage', 'admin.settings.index'],
            ]],
        ];

        $sections = [];

        foreach ($definitions as [$sectionLabel, $items]) {
            $visible = [];

            foreach ($items as $item) {
                [$label, $icon, $permission, $routeName] = $item;
                $hiddenByPermission = $item[4] ?? null;

                if (! $allowed($permission) || ($hiddenByPermission !== null && $allowed($hiddenByPermission))) {
                    continue;
                }

                if (! Route::has($routeName)) {
                    throw new LogicException("Backoffice navigation route [{$routeName}] is not registered.");
                }

                $active = request()->routeIs($routeName);

                if (Str::endsWith($routeName, '.index')) {
                    $active = request()->routeIs(Str::beforeLast($routeName, '.index').'.*');
                }

                $visible[] = [
                    'label' => $label,
                    'icon' => $icon,
                    'href' => route($routeName),
                    'active' => $active,
                ];
            }

            if ($visible !== []) {
                $sections[] = ['label' => $sectionLabel, 'items' => $visible];
            }
        }

        return ['role' => $role->label(), 'sections' => $sections];
    }
}
