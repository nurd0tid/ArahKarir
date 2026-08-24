<?php

namespace App\Support\Rbac;

use App\Enums\RoleName;

final class RolePermissionMatrix
{
    /** @return array<string, list<string>> */
    public static function definitions(): array
    {
        $all = PermissionCatalog::all();

        return [
            RoleName::Superadmin->value => $all,
            RoleName::Admin->value => self::only($all, [
                'backoffice.access', 'users.view', 'users.create', 'users.update', 'users.suspend', 'users.sessions.revoke',
                'members.lookup.safe', 'roles.view', 'plans.view', 'plans.create', 'plans.update', 'plans.publish', 'prices.manage',
                'orders.view', 'payments.view', 'subscriptions.view', 'subscriptions.adjust', 'subscriptions.revoke',
                'entitlements.view', 'entitlements.manage', 'learning.view', 'learning.create', 'learning.update', 'learning.publish',
                'materials.manage', 'videos.manage', 'flashcards.manage', 'questions.view', 'questions.create', 'questions.update',
                'questions.answer_key', 'questions.answer_key.read', 'questions.version.create', 'questions.import', 'questions.publish',
                'questions.archive', 'question_reports.read', 'question_reports.assign', 'question_reports.review',
                'question_reports.resolve', 'question_reports.close', 'exams.view', 'exams.create', 'exams.update', 'exams.publish',
                'exams.archive', 'exam_results.regrade', 'attempts.view', 'attempts.reset', 'attempts.invalidate', 'boosters.manage',
                'rankings.view', 'rankings.manage', 'rankings.rebuild', 'seasons.manage', 'mentors.view', 'mentors.manage',
                'live_classes.view', 'live_classes.manage', 'attendance.manage', 'blog.view', 'blog.create', 'blog.update',
                'blog.publish', 'blog.archive', 'blog.manage', 'cms.manage', 'seo.manage', 'support.view', 'support.reply',
                'support.assign', 'support.escalate', 'notifications.manage', 'reports.view', 'reports.export', 'audit.view',
            ]),
            RoleName::Staff->value => self::only($all, [
                'backoffice.access', 'learning.view', 'learning.create', 'learning.update', 'learning.publish', 'materials.manage',
                'videos.manage', 'flashcards.manage', 'questions.view', 'questions.create', 'questions.update',
                'questions.version.create', 'questions.import', 'questions.archive', 'question_reports.read',
                'question_reports.assign', 'question_reports.review', 'question_reports.resolve', 'question_reports.close',
                'exams.view', 'exams.create', 'exams.update', 'exams.archive', 'attempts.view', 'boosters.manage',
                'rankings.view', 'mentors.view', 'live_classes.view', 'live_classes.manage', 'attendance.manage',
                'blog.view', 'blog.create', 'blog.update', 'blog.manage',
            ]),
            RoleName::CustomerService->value => self::only($all, [
                'backoffice.access', 'members.lookup.safe', 'users.sessions.revoke', 'plans.view', 'orders.view', 'payments.view',
                'subscriptions.view', 'entitlements.view', 'question_reports.support_safe', 'rankings.view', 'live_classes.view',
                'support.view', 'support.reply', 'support.assign', 'support.escalate',
            ]),
            RoleName::Mentor->value => self::only($all, [
                'backoffice.access', 'learning.view', 'mentor.schedule.view_own', 'mentor.cohorts.view_assigned',
                'live_classes.manage_own', 'attendance.manage_own', 'rankings.view',
            ]),
            RoleName::Member->value => ['member.portal'],
        ];
    }

    /** @param list<string> $allowed
     * @param  list<string>  $requested
     * @return list<string>
     */
    private static function only(array $allowed, array $requested): array
    {
        return array_values(array_intersect($allowed, $requested));
    }
}
