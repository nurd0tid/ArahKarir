<?php

use App\Enums\RoleName;
use App\Enums\SecurityEventType;
use App\Exceptions\LastSuperadminProtectionException;
use App\Models\LearningGroup;
use App\Models\LiveClass;
use App\Models\Season;
use App\Models\SecurityEvent;
use App\Models\Stage;
use App\Models\SupportTicket;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

function rbacDatabaseTestsEnabled(): bool
{
    return filter_var(env('RUN_INFRASTRUCTURE_TESTS', false), FILTER_VALIDATE_BOOL);
}

beforeEach(function () {
    if (rbacDatabaseTestsEnabled()) {
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $this->seed(RbacSeeder::class);
    }
});

function rbacUser(RoleName $role, array $overrides = []): User
{
    $user = User::factory()->create(array_merge([
        'password' => Hash::make('AmanSekali#123'),
        'account_status' => 'active',
        'email_verified_at' => now(),
    ], $overrides));
    $user->assignRole($role->value);

    return $user;
}

it('seeds all canonical roles and an idempotent granular matrix', function () {
    $this->seed(RbacSeeder::class);

    expect(Role::query()->pluck('name')->sort()->values()->all())
        ->toBe(collect(RoleName::cases())->map->value->sort()->values()->all())
        ->and(Role::findByName(RoleName::CustomerService->value)->hasPermissionTo('members.lookup.safe'))->toBeTrue()
        ->and(Role::findByName(RoleName::CustomerService->value)->hasPermissionTo('questions.answer_key.read'))->toBeFalse();
})->skip(fn (): bool => ! rbacDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
it('renders each allowed dashboard and rejects direct member URL and JSON access', function () {
    $admin = rbacUser(RoleName::Admin);
    $staff = rbacUser(RoleName::Staff);
    $member = rbacUser(RoleName::Member);

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Dashboard Admin');
    $this->actingAs($staff)->get(route('admin.dashboard'))->assertOk()->assertSee('Dashboard Staff');
    $this->actingAs($member)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($member)->getJson(route('admin.dashboard'))
        ->assertForbidden()->assertJsonPath('code', 'FORBIDDEN')->assertJsonPath('success', false);
})->skip(fn (): bool => ! rbacDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('keeps CS and Mentor out of answer key finance IAM and unrelated direct routes', function () {
    $cs = rbacUser(RoleName::CustomerService);
    $mentor = rbacUser(RoleName::Mentor);

    expect($cs->can('members.lookup.safe'))->toBeTrue()
        ->and($cs->can('questions.answer_key.read'))->toBeFalse()
        ->and($mentor->can('mentor.schedule.view_own'))->toBeTrue()
        ->and($mentor->can('payments.view'))->toBeFalse();

    $this->actingAs($cs)->get(route('admin.seasons.index'))->assertForbidden();
    $this->actingAs($cs)->get(route('admin.access.users.index'))->assertForbidden();
    $this->actingAs($mentor)->get(route('admin.access.users.index'))->assertForbidden();
})->skip(fn (): bool => ! rbacDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('exposes every permission-visible backoffice menu as a real authorized page', function () {
    $root = rbacUser(RoleName::Superadmin);

    $dashboard = $this->actingAs($root)->get(route('admin.dashboard'))->assertOk();
    $dashboard->assertDontSee('Segera')->assertDontSee('href="#"', false);

    foreach ([
        'admin.members.index', 'admin.access.roles.index', 'admin.plans.index', 'admin.orders.index',
        'admin.subscriptions.index', 'admin.learning.index', 'admin.questions.index', 'admin.exams.index',
        'admin.support.index', 'admin.mentors.index', 'admin.live-classes.index', 'mentor.schedule.index',
        'mentor.live-classes.index', 'mentor.cohorts.index', 'mentor.attendance.index', 'admin.rankings.index',
        'admin.reports.index', 'admin.audit.index', 'admin.system.health', 'admin.settings.index',
    ] as $routeName) {
        $this->get(route($routeName))->assertOk()->assertSee('name="robots" content="noindex,nofollow"', false);
    }

    $cs = rbacUser(RoleName::CustomerService);
    $this->actingAs($cs)->get(route('admin.question-report-escalations.index'))->assertOk()->assertSee('Support-safe');
    $this->get(route('admin.questions.index'))->assertForbidden();
})->skip(fn (): bool => ! rbacDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('opens an explicit permission-protected detail from operational lists', function () {
    $admin = rbacUser(RoleName::Admin);
    $member = rbacUser(RoleName::Member);
    $mentor = rbacUser(RoleName::Mentor);
    $ticket = SupportTicket::query()->create([
        'user_id' => $member->getKey(),
        'category' => 'learning',
        'subject' => 'Detail tiket yang dapat dibuka',
        'message' => 'Isi aman untuk pengujian detail operasional.',
        'status' => 'open',
        'priority' => 'normal',
    ]);
    $detailUrl = route('admin.operations.show', ['module' => 'support', 'record' => $ticket->public_id]);

    $this->actingAs($admin)->get(route('admin.support.index'))->assertOk()
        ->assertSee('Lihat detail')
        ->assertSee('href="'.$detailUrl.'"', false);
    $this->get($detailUrl)->assertOk()
        ->assertSee('Detail Support Tickets')
        ->assertSee('Detail tiket yang dapat dibuka');

    $this->actingAs($mentor)->get($detailUrl)->assertForbidden();
    $this->actingAs($member)->get($detailUrl)->assertForbidden();
})->skip(fn (): bool => ! rbacDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('scopes mentor cohorts to seasons with classes assigned to that mentor', function () {
    $mentor = rbacUser(RoleName::Mentor);

    $assignedSeason = Season::query()->create(['code' => 'MENTOR-ASSIGNED', 'name' => 'Season Mentor Assigned', 'year' => 2026, 'status' => 'active']);
    $otherSeason = Season::query()->create(['code' => 'MENTOR-OTHER', 'name' => 'Season Mentor Other', 'year' => 2026, 'status' => 'upcoming']);
    $assignedStage = Stage::query()->create(['season_id' => $assignedSeason->id, 'code' => 'S1', 'name' => 'Tahap 1', 'slug' => 'tahap-1', 'status' => 'active']);

    LearningGroup::query()->create(['season_id' => $assignedSeason->id, 'provider' => 'telegram', 'name' => 'Cohort Milik Mentor', 'summary' => 'Cohort yang boleh terlihat.', 'status' => 'published', 'is_free' => true, 'published_at' => now()]);
    LearningGroup::query()->create(['season_id' => $otherSeason->id, 'provider' => 'telegram', 'name' => 'Cohort Mentor Lain', 'summary' => 'Cohort yang tidak boleh terlihat.', 'status' => 'published', 'is_free' => true, 'published_at' => now()]);

    LiveClass::query()->create([
        'season_id' => $assignedSeason->id,
        'stage_id' => $assignedStage->id,
        'mentor_user_id' => $mentor->id,
        'title' => 'Kelas yang ditugaskan',
        'description' => 'Kelas untuk membuktikan scope season mentor.',
        'provider' => 'zoom',
        'status' => 'scheduled',
        'is_free' => true,
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addHour(),
        'join_window_open_at' => now()->addDay()->subMinutes(15),
        'join_window_close_at' => now()->addDay()->addMinutes(30),
    ]);

    $this->actingAs($mentor)->get(route('mentor.cohorts.index'))
        ->assertOk()
        ->assertSee('Cohort Milik Mentor')
        ->assertDontSee('Cohort Mentor Lain');
})->skip(fn (): bool => ! rbacDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('blocks demotion deactivation and deletion of the last Superadmin', function () {
    $root = rbacUser(RoleName::Superadmin);

    $this->actingAs($root)->from(route('admin.access.users.index'))->put(route('admin.access.users.role.update', $root), [
        'role' => RoleName::Admin->value,
        'reason' => 'Rotasi akses untuk pengujian keamanan.',
        'current_password' => 'AmanSekali#123',
    ])->assertRedirect(route('admin.access.users.index'))->assertSessionHasErrors('role');

    expect(fn () => $root->forceFill(['account_status' => 'disabled'])->save())
        ->toThrow(LastSuperadminProtectionException::class)
        ->and(fn () => $root->delete())->toThrow(LastSuperadminProtectionException::class)
        ->and($root->fresh()?->hasRole(RoleName::Superadmin->value))->toBeTrue()
        ->and(DB::table('model_has_roles')->where('model_id', $root->getKey())->exists())->toBeTrue();
})->skip(fn (): bool => ! rbacDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');

it('allows audited demotion when another Superadmin remains', function () {
    $actor = rbacUser(RoleName::Superadmin, ['email' => 'root.one@example.test']);
    rbacUser(RoleName::Superadmin, ['email' => 'root.two@example.test']);

    $this->actingAs($actor)->put(route('admin.access.users.role.update', $actor), [
        'role' => RoleName::Admin->value,
        'reason' => 'Rotasi akses yang telah disetujui pemilik sistem.',
        'current_password' => 'AmanSekali#123',
    ])->assertRedirect();

    $event = SecurityEvent::query()->where('event', SecurityEventType::RoleChanged)->sole();
    expect($actor->fresh()?->hasRole(RoleName::Admin->value))->toBeTrue()
        ->and($event->metadata['target_user_public_id'] ?? null)->toBe($actor->public_id)
        ->and($event->metadata['new_role'] ?? null)->toBe(RoleName::Admin->value)
        ->and(json_encode($event->getAttributes()))->not->toContain('AmanSekali#123');
})->skip(fn (): bool => ! rbacDatabaseTestsEnabled(), 'Requires the configured PostgreSQL test database.');
