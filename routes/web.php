<?php

use App\Data\Commerce\MemberOrderItem;
use App\Data\Commerce\MemberPlanItem;
use App\Data\Gamification\XpLevelProgress;
use App\Data\Learning\LearningResourceCard;
use App\Data\Learning\StageCatalogItem;
use App\Data\Learning\StageProgressionSnapshot;
use App\Data\Member\ProfileCompletionResult;
use App\Data\Season\SeasonOption;
use App\Enums\AvatarKind;
use App\Enums\ExamKind;
use App\Enums\RoleName;
use App\Enums\SeasonStatus;
use App\Enums\TransactionalMailType;
use App\Http\Controllers\Admin\BackofficeDashboardController;
use App\Http\Controllers\Admin\BlogCategoryController as AdminBlogCategoryController;
use App\Http\Controllers\Admin\BlogPostController as AdminBlogPostController;
use App\Http\Controllers\Admin\OperationsIndexController;
use App\Http\Controllers\Admin\QuestionReportController as AdminQuestionReportController;
use App\Http\Controllers\Admin\SeasonController as AdminSeasonController;
use App\Http\Controllers\Admin\UserAccessController;
use App\Http\Controllers\Auth\DeviceLoginController;
use App\Http\Controllers\Auth\EmailOtpVerificationController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Member\MemberDashboardController;
use App\Http\Controllers\Member\MemberExamAttemptController;
use App\Http\Controllers\Member\MemberExamController;
use App\Http\Controllers\Member\MemberFlashcardController;
use App\Http\Controllers\Member\MemberLearningEntryController;
use App\Http\Controllers\Member\MemberLearningGroupController;
use App\Http\Controllers\Member\MemberLearningResourceController;
use App\Http\Controllers\Member\MemberLiveClassController;
use App\Http\Controllers\Member\MemberPackageController;
use App\Http\Controllers\Member\MemberPerformanceController;
use App\Http\Controllers\Member\MemberProfileController;
use App\Http\Controllers\Member\MemberRecordingController;
use App\Http\Controllers\Member\MemberSeasonContextController;
use App\Http\Controllers\Member\MemberSeasonController;
use App\Http\Controllers\Member\MemberSeasonPackageController;
use App\Http\Controllers\Member\MemberStageController;
use App\Http\Controllers\Member\MemberSupportTicketController;
use App\Http\Controllers\Member\MemberTransactionController;
use App\Http\Controllers\Member\ProfileCityReferenceController;
use App\Http\Controllers\Operations\ReadinessController;
use App\Http\Controllers\PublicBlogController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Ui\BlogPreviewController;
use App\Http\Controllers\Ui\ExamPreviewController;
use App\Http\Controllers\Ui\LearningPreviewController;
use App\Http\Controllers\Ui\QuestionReportPreviewController;
use App\Http\Responses\ApiResponse;
use App\Mail\TransactionalMail;
use App\Models\MemberProfile;
use App\Models\RankingSeason;
use App\Models\Season;
use App\Models\Stage;
use App\Models\User;
use App\Services\Performance\MemberPerformanceAnalyticsService;
use App\Services\Rbac\RoleDashboardResolver;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/', HomeController::class)->name('home');
Route::view('/tentang-kami', 'public.about')->name('public.about');
Route::view('/layanan-konsumen', 'public.consumer-service')->name('public.consumer-service');
Route::view('/terms', 'public.terms')->name('public.terms');
Route::view('/privacy', 'public.privacy')->name('public.privacy');
Route::get('/blog', [PublicBlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [PublicBlogController::class, 'show'])->name('blog.show');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', RobotsController::class)->name('robots');
Route::get('/health/ready', ReadinessController::class)->middleware(['health.internal', 'throttle:30,1'])->name('health.ready');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegistrationController::class, 'create'])->name('register');
    Route::post('/register', [RegistrationController::class, 'store'])->middleware('throttle:registration')->name('register.store');
    Route::get('/login/device', [DeviceLoginController::class, 'show'])->name('login.device.show');
    Route::post('/login/device/takeover', [DeviceLoginController::class, 'takeover'])->name('login.device.takeover');
    Route::post('/login/device/cancel', [DeviceLoginController::class, 'cancel'])->name('login.device.cancel');
    Route::get('/admin/login', fn () => view('auth.login', ['backofficeLogin' => true]))->name('admin.login');
});

Route::prefix('email/otp')->name('verification.otp.')->middleware('auth')->group(function (): void {
    Route::get('/', [EmailOtpVerificationController::class, 'show'])->name('show');
    Route::post('/verify', [EmailOtpVerificationController::class, 'verify'])->middleware('throttle:otp-verify')->name('verify');
    Route::post('/resend', [EmailOtpVerificationController::class, 'resend'])->middleware('throttle:otp-resend')->name('resend');
    Route::get('/success', [EmailOtpVerificationController::class, 'success'])->name('success');
});

Route::prefix('member')->name('member.')->middleware(['auth', 'account.active', 'member.verified', 'role:Member', 'member.season.context'])->group(function (): void {
    Route::get('/', MemberDashboardController::class)->name('dashboard');
    Route::get('/seasons/{season}', MemberSeasonContextController::class)->name('seasons.show');
    Route::post('/seasons/{season}/activate', [MemberSeasonController::class, 'activate'])->middleware('throttle:30,1')->name('seasons.activate');
    Route::get('/packages/seasons/{season}', MemberSeasonPackageController::class)->name('packages.season');
    Route::get('/packages', [MemberPackageController::class, 'index'])->name('packages.index');
    Route::post('/packages/{plan}/purchase', [MemberPackageController::class, 'purchase'])->middleware('throttle:20,1')->name('packages.purchase');
    Route::get('/transactions', [MemberTransactionController::class, 'index'])->name('transactions.index');
    Route::post('/orders/{order}/payment', [MemberTransactionController::class, 'retry'])->middleware('throttle:20,1')->name('transactions.payment.retry');
    Route::get('/profile', [MemberProfileController::class, 'show'])->name('profile.show');
    Route::get('/performance', MemberPerformanceController::class)->name('performance');
    Route::put('/profile', [MemberProfileController::class, 'update'])->name('profile.update');
    Route::get('/support', [MemberSupportTicketController::class, 'index'])->name('support.index');
    Route::get('/support/create', [MemberSupportTicketController::class, 'create'])->name('support.create');
    Route::post('/support', [MemberSupportTicketController::class, 'store'])->middleware('throttle:10,1')->name('support.store');
    Route::get('/support/{ticket}', [MemberSupportTicketController::class, 'show'])->name('support.show');
    Route::get('/profile/reference/provinces/{province}/cities', ProfileCityReferenceController::class)
        ->middleware('throttle:60,1')
        ->name('profile.reference.cities');
    Route::get('/learning', MemberLearningEntryController::class)->name('learning.index');
    Route::get('/learning/stages/{stage}', MemberStageController::class)->name('learning.stages.show');
    Route::get('/learning/resources/{learningResource}', MemberLearningResourceController::class)->middleware('profile.complete')->name('learning.resources.show');
    Route::get('/flashcards', [MemberFlashcardController::class, 'index'])->name('flashcards.index');
    Route::get('/flashcards/{deck}', [MemberFlashcardController::class, 'show'])->middleware('profile.complete')->name('flashcards.show');
    Route::get('/groups', [MemberLearningGroupController::class, 'index'])->name('groups.index');
    Route::post('/groups/{group}/join', [MemberLearningGroupController::class, 'join'])->middleware(['profile.complete', 'throttle:20,1'])->name('groups.join');
    Route::get('/live-classes', [MemberLiveClassController::class, 'index'])->name('live-classes.index');
    Route::get('/live-classes/{liveClass}', [MemberLiveClassController::class, 'show'])->name('live-classes.show');
    Route::get('/live-classes/{liveClass}/join', [MemberLiveClassController::class, 'join'])->middleware(['profile.complete', 'throttle:live-class-join'])->name('live-classes.join');
    Route::get('/live-classes/{liveClass}/redirect', [MemberLiveClassController::class, 'redirect'])->middleware(['profile.complete', 'signed:relative', 'throttle:live-class-join'])->name('live-classes.redirect');
    Route::get('/recordings', [MemberRecordingController::class, 'index'])->name('recordings.index');
    Route::get('/recordings/{recording}', [MemberRecordingController::class, 'show'])->middleware('profile.complete')->name('recordings.show');
    Route::get('/recordings/{recording}/access', [MemberRecordingController::class, 'protectedAccess'])->middleware(['profile.complete', 'throttle:30,1'])->name('recordings.access');
    Route::post('/recordings/{recording}/progress', [MemberRecordingController::class, 'progress'])->middleware(['profile.complete', 'throttle:30,1'])->name('recordings.progress');
    Route::get('/exams', [MemberExamController::class, 'index'])->name('exams.index');
    Route::get('/exams/{exam}', [MemberExamController::class, 'show'])->middleware('profile.complete')->name('exams.show');
    Route::post('/exams/{exam}/attempts', [MemberExamAttemptController::class, 'start'])->middleware(['profile.complete', 'throttle:20,1'])->name('exam-attempts.start');
    Route::get('/exam-attempts/{attempt}', [MemberExamAttemptController::class, 'show'])->middleware('profile.complete')->name('exam-attempts.show');
});

Route::middleware(['auth', 'account.active', 'backoffice'])->group(function (): void {
    Route::get('/admin', fn () => to_route('admin.dashboard'))->name('admin.home');
    Route::get('/admin/dashboard', BackofficeDashboardController::class)->name('admin.dashboard');
    Route::get('/mentor/dashboard', BackofficeDashboardController::class)
        ->middleware('permission:mentor.schedule.view_own')
        ->name('mentor.dashboard');
    Route::get('/admin/access/users', [UserAccessController::class, 'index'])->name('admin.access.users.index');
    Route::put('/admin/access/users/{user}/role', [UserAccessController::class, 'updateRole'])->name('admin.access.users.role.update');
    Route::post('/admin/access/users/{user}/password-reset', [UserAccessController::class, 'requestPasswordReset'])->middleware('throttle:5,1')->name('admin.access.users.password-reset');

    Route::get('/admin/members', OperationsIndexController::class)->defaults('module', 'members')->middleware('permission:members.lookup.safe')->name('admin.members.index');
    Route::get('/admin/access/roles', OperationsIndexController::class)->defaults('module', 'roles')->middleware('permission:roles.view')->name('admin.access.roles.index');
    Route::get('/admin/plans', OperationsIndexController::class)->defaults('module', 'plans')->middleware('permission:plans.view')->name('admin.plans.index');
    Route::get('/admin/orders', OperationsIndexController::class)->defaults('module', 'orders')->middleware('permission:orders.view')->name('admin.orders.index');
    Route::get('/admin/subscriptions', OperationsIndexController::class)->defaults('module', 'subscriptions')->middleware('permission:subscriptions.view')->name('admin.subscriptions.index');
    Route::get('/admin/learning-content', OperationsIndexController::class)->defaults('module', 'learning')->middleware('permission:learning.view')->name('admin.learning.index');
    Route::get('/admin/questions', OperationsIndexController::class)->defaults('module', 'questions')->middleware('permission:questions.view')->name('admin.questions.index');
    Route::get('/admin/exams', OperationsIndexController::class)->defaults('module', 'exams')->middleware('permission:exams.view')->name('admin.exams.index');
    Route::get('/admin/support/tickets', OperationsIndexController::class)->defaults('module', 'support')->middleware('permission:support.view')->name('admin.support.index');
    Route::get('/admin/support/question-report-escalations', OperationsIndexController::class)->defaults('module', 'report-escalations')->middleware('permission:question_reports.support_safe')->name('admin.question-report-escalations.index');
    Route::get('/admin/mentors', OperationsIndexController::class)->defaults('module', 'mentors')->middleware('permission:mentors.view')->name('admin.mentors.index');
    Route::get('/admin/live-classes', OperationsIndexController::class)->defaults('module', 'live-classes')->middleware('permission:live_classes.view')->name('admin.live-classes.index');
    Route::get('/mentor/schedule', OperationsIndexController::class)->defaults('module', 'mentor-schedule')->middleware('permission:mentor.schedule.view_own')->name('mentor.schedule.index');
    Route::get('/mentor/live-classes', OperationsIndexController::class)->defaults('module', 'mentor-live-classes')->middleware('permission:live_classes.manage_own')->name('mentor.live-classes.index');
    Route::get('/mentor/cohorts', OperationsIndexController::class)->defaults('module', 'cohorts')->middleware('permission:mentor.cohorts.view_assigned')->name('mentor.cohorts.index');
    Route::get('/mentor/attendance', OperationsIndexController::class)->defaults('module', 'attendance')->middleware('permission:attendance.manage_own')->name('mentor.attendance.index');
    Route::get('/admin/rankings', OperationsIndexController::class)->defaults('module', 'rankings')->middleware('permission:rankings.view')->name('admin.rankings.index');
    Route::get('/admin/reports', OperationsIndexController::class)->defaults('module', 'reports')->middleware('permission:reports.view')->name('admin.reports.index');
    Route::get('/admin/audit-logs', OperationsIndexController::class)->defaults('module', 'audit')->middleware('permission:audit.view')->name('admin.audit.index');
    Route::get('/admin/system/health', OperationsIndexController::class)->defaults('module', 'health')->middleware('permission:health.view')->name('admin.system.health');
    Route::get('/admin/settings', OperationsIndexController::class)->defaults('module', 'settings')->middleware('permission:settings.manage')->name('admin.settings.index');
    Route::get('/admin/operations/{module}/{record}', [OperationsIndexController::class, 'show'])
        ->where('module', 'members|plans|orders|subscriptions|learning|questions|exams|support|report-escalations|mentors|live-classes|mentor-schedule|mentor-live-classes|cohorts|attendance|rankings|audit')
        ->name('admin.operations.show');
});

Route::prefix('admin/seasons')->name('admin.seasons.')->middleware(['auth', 'account.active', 'backoffice', 'can:seasons.manage'])->group(function (): void {
    Route::get('/', [AdminSeasonController::class, 'index'])->name('index');
    Route::get('/create', [AdminSeasonController::class, 'create'])->name('create');
    Route::post('/', [AdminSeasonController::class, 'store'])->name('store');
    Route::get('/{season}/edit', [AdminSeasonController::class, 'edit'])->name('edit');
    Route::put('/{season}', [AdminSeasonController::class, 'update'])->name('update');
    Route::delete('/{season}', [AdminSeasonController::class, 'destroy'])->name('destroy');
});

Route::prefix('admin/question-reports')->name('admin.question-reports.')->middleware(['auth', 'account.active', 'backoffice'])->group(function (): void {
    Route::get('/', [AdminQuestionReportController::class, 'index'])->middleware('can:question_reports.read')->name('index');
    Route::get('/{report}', [AdminQuestionReportController::class, 'show'])->middleware('can:question_reports.read')->name('show');
    Route::patch('/{report}/triage', [AdminQuestionReportController::class, 'triage'])->middleware('can:question_reports.review')->name('triage');
    Route::post('/{report}/resolve-with-version', [AdminQuestionReportController::class, 'resolve'])->middleware(['can:question_reports.resolve', 'can:questions.version.create'])->name('resolve');
    Route::post('/{report}/regrade', [AdminQuestionReportController::class, 'regrade'])->middleware('can:exam_results.regrade')->name('regrade');
});

Route::prefix('admin/blog')->name('admin.blog.')->middleware(['auth', 'account.active', 'backoffice', 'can:blog.manage'])->group(function (): void {
    Route::get('/categories', [AdminBlogCategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/create', [AdminBlogCategoryController::class, 'create'])->name('categories.create');
    Route::post('/categories', [AdminBlogCategoryController::class, 'store'])->name('categories.store');
    Route::get('/categories/{category}/edit', [AdminBlogCategoryController::class, 'edit'])->name('categories.edit');
    Route::put('/categories/{category}', [AdminBlogCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [AdminBlogCategoryController::class, 'destroy'])->name('categories.destroy');
    Route::get('/', [AdminBlogPostController::class, 'index'])->name('index');
    Route::get('/create', [AdminBlogPostController::class, 'create'])->name('create');
    Route::post('/', [AdminBlogPostController::class, 'store'])->name('store');
    Route::get('/{post}/edit', [AdminBlogPostController::class, 'edit'])->name('edit');
    Route::put('/{post}', [AdminBlogPostController::class, 'update'])->name('update');
    Route::delete('/{post}', [AdminBlogPostController::class, 'destroy'])->name('destroy');
});

if (app()->environment(['local', 'testing'])) {
    $roleDashboardPreview = static function (RoleName $role) {
        $dashboard = app(RoleDashboardResolver::class)->forRole($role);

        return view('admin.dashboard', [
            'title' => $dashboard->title,
            'dashboard' => $dashboard,
            'navigationRole' => $role,
        ]);
    };
    $seasonPreviewContext = static function (): array {
        $active = new Season([
            'name' => 'PCPM 41', 'status' => SeasonStatus::Active, 'year' => 2026,
            'is_selectable' => true, 'is_default' => true, 'requires_entitlement' => false,
        ]);
        $active->forceFill(['public_id' => '01K3M9T7QK0000000000000220']);

        return [
            'activeMemberSeason' => $active,
            'memberSeasonOptions' => [
                new SeasonOption('01K3M9T7QK0000000000000220', 'PCPM 41', 'active', 'Aktif', '01 Jan 2026 – 31 Des 2026', true, true, false),
                new SeasonOption('01K3M9T7QK0000000000000219', 'PCPM 40', 'archived', 'Historis', '01 Jan 2025 – 31 Des 2025', false, false, true),
            ],
        ];
    };

    $adminSeasonPreviewData = static function (): array {
        $active = new Season([
            'code' => 'PCPM-41', 'name' => 'PCPM 41', 'year' => 2026, 'status' => SeasonStatus::Active,
            'is_default' => true, 'is_selectable' => true, 'display_order' => 10, 'requires_entitlement' => false,
        ]);
        $active->forceFill(['public_id' => '01K3M9T7QK0000000000000220']);
        $historical = new Season([
            'code' => 'PCPM-40', 'name' => 'PCPM 40', 'year' => 2025, 'status' => SeasonStatus::Archived,
            'is_default' => false, 'is_selectable' => true, 'display_order' => 20, 'requires_entitlement' => true,
            'required_entitlement_code' => 'season.pcpm40.read',
        ]);
        $historical->forceFill(['public_id' => '01K3M9T7QK0000000000000219']);

        return ['title' => 'Season', 'seasons' => collect([$active, $historical])];
    };

    $adminPatternsPreview = static function (string $state = 'success') {
        $filters = [
            'q' => trim(request()->string('q')->toString()),
            'status' => request()->string('status')->toString(),
        ];
        $records = collect([
            ['title' => 'Validasi import soal batch 08', 'area' => 'Question Bank', 'status' => 'review', 'status_label' => 'Perlu review', 'owner' => 'Staff Akademik'],
            ['title' => 'Jadwal kelas Tahap 2', 'area' => 'Live Class', 'status' => 'ready', 'status_label' => 'Siap', 'owner' => 'Admin Program'],
            ['title' => 'Draft landing paket fokus', 'area' => 'CMS', 'status' => 'draft', 'status_label' => 'Draft', 'owner' => 'Content Team'],
            ['title' => 'Triage laporan soal #1042', 'area' => 'Question Reports', 'status' => 'review', 'status_label' => 'Perlu review', 'owner' => 'Reviewer'],
            ['title' => 'Pemeriksaan recording kelas', 'area' => 'Video', 'status' => 'ready', 'status_label' => 'Siap', 'owner' => 'Staff Media'],
            ['title' => 'Susun booster numerik', 'area' => 'Booster', 'status' => 'draft', 'status_label' => 'Draft', 'owner' => 'Staff Akademik'],
            ['title' => 'Review metadata artikel', 'area' => 'Blog', 'status' => 'review', 'status_label' => 'Perlu review', 'owner' => 'Editor'],
            ['title' => 'Publikasi kalender season', 'area' => 'Programs', 'status' => 'ready', 'status_label' => 'Siap', 'owner' => 'Admin Program'],
            ['title' => 'Audit template notifikasi', 'area' => 'Communication', 'status' => 'draft', 'status_label' => 'Draft', 'owner' => 'Admin'],
        ]);

        if ($filters['q'] !== '') {
            $query = mb_strtolower($filters['q']);
            $records = $records->filter(static fn (array $item): bool => str_contains(mb_strtolower($item['title'].' '.$item['owner']), $query));
        }

        if (in_array($filters['status'], ['draft', 'review', 'ready'], true)) {
            $records = $records->where('status', $filters['status']);
        }

        if ($state === 'empty') {
            $records = collect();
        }

        $page = max(1, request()->integer('page', 1));
        $perPage = 4;
        $items = new LengthAwarePaginator(
            $records->forPage($page, $perPage)->values(),
            $records->count(),
            $perPage,
            $page,
            ['path' => url()->current(), 'query' => request()->query()],
        );
        $view = view('ui.admin-patterns', [
            'title' => 'Pola Backoffice',
            'navigationRole' => RoleName::Superadmin,
            'state' => $state,
            'items' => $items,
            'filters' => $filters,
            'activeFilterCount' => collect($filters)->filter(static fn (string $value): bool => $value !== '')->count(),
        ]);

        return $state === 'error' ? $view->withErrors(['data' => 'Daftar belum dapat dimuat.']) : $view;
    };

    $profilePreviewData = static fn (array $overrides = []): array => array_merge([
        'title' => 'Profil Member',
        'user' => (object) ['name' => 'Nadia Aulia', 'email' => 'nadia@example.test'],
        'profile' => [
            'username' => 'nadia_aulia',
            'phone_whatsapp' => '+6281234567890',
            'province' => ['public_id' => '01K3M9T7QK0000000000000301'],
            'city' => ['public_id' => '01K3M9T7QK0000000000000311'],
            'university_choice' => 'catalog',
            'university' => ['public_id' => '01K3M9T7QK0000000000000321'],
            'university_other' => null,
            'major_choice' => 'catalog',
            'major' => ['public_id' => '01K3M9T7QK0000000000000331'],
            'major_other' => null,
            'graduation_year' => 2025,
            'know_us_from' => 'social_media',
            'avatar_kind' => 'preset_female',
        ],
        'completionPercent' => 75,
        'selectedSeasonPublicId' => '01K3M9T7QK0000000000000220',
        'avatarUrl' => asset('images/avatar-presets/preset-female.png'),
        'provinces' => [
            ['public_id' => '01K3M9T7QK0000000000000301', 'name' => 'Jawa Barat'],
            ['public_id' => '01K3M9T7QK0000000000000302', 'name' => 'Jawa Tengah'],
        ],
        'cities' => [
            ['public_id' => '01K3M9T7QK0000000000000311', 'name' => 'Kota Bandung'],
            ['public_id' => '01K3M9T7QK0000000000000312', 'name' => 'Kota Bekasi'],
        ],
        'universities' => [
            ['public_id' => '01K3M9T7QK0000000000000321', 'name' => 'Universitas Indonesia'],
            ['public_id' => '01K3M9T7QK0000000000000322', 'name' => 'Institut Teknologi Bandung'],
        ],
        'majors' => [
            ['public_id' => '01K3M9T7QK0000000000000331', 'name' => 'Manajemen'],
            ['public_id' => '01K3M9T7QK0000000000000332', 'name' => 'Informatika'],
        ],
        'seasons' => [['public_id' => '01K3M9T7QK0000000000000220', 'name' => 'Program Karier 2026']],
        'knowUsOptions' => [
            ['value' => 'search_engine', 'label' => 'Mesin pencari'],
            ['value' => 'social_media', 'label' => 'Media sosial'],
            ['value' => 'friend', 'label' => 'Teman atau keluarga'],
            ['value' => 'other', 'label' => 'Lainnya'],
        ],
        'cityEndpointTemplate' => url('/ui/member/profile/reference/provinces/__PROVINCE__/cities'),
    ], $seasonPreviewContext(), $overrides);

    $packagePreviewData = static function (string $state = 'success') use ($seasonPreviewContext): array {
        $plans = [
            new MemberPlanItem('01K3M9T7QK0000000000000405', 'COMPLETE', 'Program Lengkap', 'Akses lintas tahap dan fitur belajar premium untuk persiapan menyeluruh.', 'Rp699.000', 69900000, '6 bulan', ['Tryout dan booster Tahap 1, 2, dan 3', 'Live class dan rekaman premium', 'Flashcard, grup, dan performa penuh'], true, false, null, true, (string) Str::uuid()),
            new MemberPlanItem('01K3M9T7QK0000000000000403', 'FOCUS_STAGE_1', 'Fokus Tahap 1', 'Pendalaman tryout, booster, materi, dan rekaman Tahap 1.', 'Rp299.000', 29900000, '3 bulan', ['Tryout Tahap 1', 'Booster dan materi Tahap 1', 'Rekaman Tahap 1'], false, true, '23 Nov 2026', true, (string) Str::uuid()),
            new MemberPlanItem('01K3M9T7QK0000000000000404', 'FOCUS_STAGE_2', 'Fokus Tahap 2', 'Pendalaman tryout, booster, materi, dan rekaman Tahap 2.', 'Rp349.000', 34900000, '3 bulan', ['Tryout Tahap 2', 'Booster dan materi Tahap 2', 'Rekaman Tahap 2'], false, false, null, true, (string) Str::uuid()),
            new MemberPlanItem('01K3M9T7QK0000000000000401', 'FREE', 'Akses Gratis', 'Dashboard, seluruh katalog tahap, serta soal dan rekaman contoh tanpa batas trial harian.', 'Gratis', 0, 'akses dasar', ['Katalog Tahap 1, 2, dan 3', 'Soal contoh gratis', 'Rekaman contoh gratis', 'Grup belajar gratis'], false, false, null, false, (string) Str::uuid()),
        ];

        return array_merge([
            'title' => 'Paket Belajar',
            'plans' => $state === 'empty' ? [] : $plans,
            'loadingPreview' => $state === 'loading',
            'errorPreview' => $state === 'error',
        ], $seasonPreviewContext());
    };

    $transactionPreviewData = static function (string $state = 'success') use ($seasonPreviewContext): array {
        $statuses = [
            ['pending', 'Menunggu pembayaran', 'warning', null, true],
            ['paid', 'Lunas', 'success', 'Dibayar', false],
            ['expired', 'Kedaluwarsa', 'neutral', 'Kedaluwarsa', false],
            ['failed', 'Gagal', 'danger', 'Gagal', false],
        ];
        $records = collect(range(1, 9))->map(function (int $index) use ($statuses): MemberOrderItem {
            [$status, $label, $tone, $payment, $retryable] = $statuses[($index - 1) % count($statuses)];

            return new MemberOrderItem(
                '01K3M9T7QK000000000000'.str_pad((string) (410 + $index), 4, '0', STR_PAD_LEFT),
                $index % 2 === 0 ? 'Fokus Tahap 1' : 'Program Lengkap',
                $index % 2 === 0 ? 'Rp299.000' : 'Rp699.000',
                $status,
                $label,
                $tone,
                str_pad((string) $index, 2, '0', STR_PAD_LEFT).' Agu 2026, 10.00',
                $status === 'paid' ? str_pad((string) $index, 2, '0', STR_PAD_LEFT).' Agu 2026, 10.05' : null,
                $payment,
                $retryable,
            );
        });
        if ($state === 'empty') {
            $records = collect();
        }
        $page = max(1, request()->integer('page', 1));
        $orders = new LengthAwarePaginator($records->forPage($page, 4)->values(), $records->count(), 4, $page, ['path' => url()->current(), 'query' => request()->query()]);

        return array_merge([
            'title' => 'Riwayat Transaksi',
            'orders' => $orders,
            'loadingPreview' => $state === 'loading',
            'errorPreview' => $state === 'error',
        ], $seasonPreviewContext());
    };

    $learningPreviewData = static function (string $state = 'success') use ($seasonPreviewContext): array {
        $context = $seasonPreviewContext();
        $stages = [
            new StageCatalogItem('01K3M9T7QK0000000000000501', 'STAGE_1', 'Tahap 1', 'Bangun fondasi melalui tryout dan latihan terstruktur.', 5, url('/ui/member/learning/stage'), 'completed', 'Tahap selesai', 'success', 84.5),
            new StageCatalogItem('01K3M9T7QK0000000000000502', 'STAGE_2', 'Tahap 2', 'Perdalam kompetensi melalui simulasi dan materi per kategori.', 5, url('/ui/member/learning/stage'), 'current', 'Fokus saat ini', 'info', 68.0),
            new StageCatalogItem('01K3M9T7QK0000000000000503', 'STAGE_3', 'Tahap 3', 'Siapkan tahap lanjutan dengan latihan cepat dan kelas.', 5, url('/ui/member/learning/stage'), 'upcoming', 'Tahap berikutnya', 'neutral'),
        ];

        return array_merge($context, [
            'title' => 'Katalog Belajar',
            'season' => $context['activeMemberSeason'],
            'stages' => $state === 'empty' ? [] : $stages,
            'stageProgression' => new StageProgressionSnapshot([], false, 1, 3),
            'loadingPreview' => $state === 'loading',
            'errorPreview' => $state === 'error',
        ]);
    };

    $stagePreviewData = static function (string $state = 'success') use ($seasonPreviewContext): array {
        $stage = new Stage(['code' => 'STAGE_2', 'name' => 'Tahap 2', 'slug' => 'stage-2', 'intro' => 'Perdalam kompetensi dengan simulasi dan pembelajaran yang dipetakan per kategori.']);
        $stage->forceFill(['public_id' => '01K3M9T7QK0000000000000502']);
        $resources = [
            new LearningResourceCard('01K3M9T7QK0000000000000511', 'tryout', 'Tryout', 'list-checks', 'Tryout Tahap 2', 'Simulasi terstruktur dengan penilaian server.', 'available_free', 'Gratis', 'success', 'Buka Tryout', '#', '5 paket simulasi', '225 potensi XP', null, ['TPU', 'TPK', 'TBI']),
            new LearningResourceCard('01K3M9T7QK0000000000000512', 'booster', 'Booster', 'sparkles', 'Booster Tahap 2', 'Paket latihan mandiri yang terpisah dari ranked tryout.', 'locked_subscription', 'Paket diperlukan', 'neutral', 'Beli paket', route('member.packages.index'), '41 paket latihan', '410 potensi XP', null, ['TPU', 'TPK', 'TBI']),
            new LearningResourceCard('01K3M9T7QK0000000000000513', 'live_class', 'Live Class', 'calendar-clock', 'Live Class Tahap 2', 'Jadwal dapat dilihat tanpa pernah mengirim raw meeting URL.', 'upcoming', 'Terjadwal', 'info', 'Lihat jadwal', null, null, null, 'Upcoming · Jumat, 28 Agu 2026 · 19.00 WIB', ['Upcoming']),
            new LearningResourceCard('01K3M9T7QK0000000000000514', 'recording', 'Rekaman Live Class', 'video', 'Rekaman Live Class', 'Tonton ulang kelas sesuai entitlement rekaman.', 'available_premium', 'Termasuk paket', 'success', 'Buka Rekaman Live Class', '#', '16 rekaman', null, null, ['Video']),
            new LearningResourceCard('01K3M9T7QK0000000000000515', 'material', 'Materi', 'file-text', 'Materi Tahap 2', 'Materi tetap terkunci sampai profil lengkap.', 'locked_profile', 'Profil belum lengkap', 'warning', 'Lengkapi profil', route('member.profile.show'), '14 materi', null, null, ['Catatan', 'PDF']),
        ];
        $user = new User(['name' => 'Nadia Aulia', 'email' => 'nadia@example.test']);
        $profile = new MemberProfile(['username' => 'nadia_aulia', 'completion_percent' => 75, 'avatar_kind' => AvatarKind::PresetFemale]);

        return array_merge($seasonPreviewContext(), [
            'title' => 'Tahap 2',
            'stage' => $stage,
            'resources' => $state === 'empty' ? [] : $resources,
            'user' => $user,
            'profile' => $profile,
            'completion' => new ProfileCompletionResult(75, false, ['education']),
            'avatarUrl' => asset('images/avatar-presets/preset-female.png'),
            'loadingPreview' => $state === 'loading',
            'errorPreview' => $state === 'error',
        ]);
    };

    Route::view('/ui/auth/login-loading', 'auth.login', ['loadingPreview' => true])->name('ui.preview.auth.login-loading');
    Route::get('/ui/auth/login-error', fn () => view('auth.login')->withErrors([
        'email' => 'Email atau password tidak sesuai.',
    ]))->name('ui.preview.auth.login-error');
    Route::view('/ui/auth/device-conflict', 'auth.device-conflict', [
        'preview' => true,
        'activeDevice' => [
            'device_label' => 'Chrome · Windows',
            'last_seen_at' => '2026-08-23T20:21:00+07:00',
        ],
    ])->name('ui.preview.auth.device-conflict');
    Route::post('/ui/auth/device-conflict/action', fn () => back()->with('toast_message', 'Aksi simulasi perangkat diproses tanpa mengubah sesi nyata.'))->name('ui.preview.auth.device-conflict.action');
    Route::view('/ui/auth/register-loading', 'auth.register', ['loadingPreview' => true])->name('ui.preview.auth.register-loading');
    Route::get('/ui/auth/register-error', fn () => view('auth.register')->withErrors([
        'email' => 'Masukkan alamat email yang valid.',
        'password' => 'Password belum memenuhi kebijakan keamanan.',
    ]))->name('ui.preview.auth.register-error');
    Route::view('/ui/auth/otp', 'auth.verify-email-otp', [
        'challengeId' => '01K3M9T7QK0000000000000099',
        'maskedEmail' => 'me••••@example.test',
    ])->name('ui.preview.auth.otp');
    Route::view('/ui/auth/verified', 'auth.email-verified')->name('ui.preview.auth.verified');
    Route::get('/ui/mail/password-reset', fn () => response((new TransactionalMail(TransactionalMailType::PasswordReset, 'Nadia Aulia', [
        'action_url' => url('/ui/mail/password-reset#reset'),
        'expires_minutes' => 60,
    ]))->render()))->name('ui.preview.mail.password-reset');
    Route::get('/ui/blog', [BlogPreviewController::class, 'index'])->name('ui.preview.blog');
    Route::get('/ui/blog/article', [BlogPreviewController::class, 'show'])->name('ui.preview.blog.show');
    Route::view('/ui/public', 'ui.public-preview')->name('ui.preview.public');
    Route::get('/ui/member', fn () => view('ui.member-preview', array_merge(['title' => 'Dashboard Member'], $seasonPreviewContext())))->name('ui.preview.member');
    Route::get('/ui/member/season-selector', fn () => view('ui.member-preview', array_merge(['title' => 'Dashboard Member'], $seasonPreviewContext())))->name('ui.preview.member.season-selector');
    Route::get('/ui/member/season-selector-loading', fn () => view('ui.member-preview', array_merge(['title' => 'Dashboard Member', 'seasonSelectorLoading' => true], $seasonPreviewContext())))->name('ui.preview.member.season-selector-loading');
    Route::view('/ui/member/season-selector-empty', 'ui.member-preview', ['title' => 'Dashboard Member'])->name('ui.preview.member.season-selector-empty');
    Route::get('/ui/member/profile', fn () => view('member.profile', $profilePreviewData()))->name('ui.preview.member.profile');
    Route::get('/ui/member/profile-loading', fn () => view('member.profile', $profilePreviewData(['loadingPreview' => true])))->name('ui.preview.member.profile-loading');
    Route::get('/ui/member/profile-error', fn () => view('member.profile', $profilePreviewData())->withErrors([
        'phone_whatsapp' => 'Gunakan nomor WhatsApp valid, misalnya +6281234567890.',
        'city_id' => 'Kota/kabupaten tidak sesuai dengan provinsi yang dipilih.',
    ]))->name('ui.preview.member.profile-error');
    Route::get('/ui/member/onboarding', function () use ($seasonPreviewContext) {
        $user = new User(['name' => 'Nadia Aulia', 'email' => 'nadia@example.test']);
        $profile = new MemberProfile([
            'username' => 'nadia_aulia',
            'completion_percent' => 25,
            'avatar_kind' => AvatarKind::PresetFemale,
        ]);
        session()->flash('toast_type', 'warning');
        session()->flash('toast_message', 'Lengkapi data diri terlebih dahulu.');
        session()->flash('profile_gate_route', route('member.profile.show'));

        return view('member.dashboard', array_merge([
            'title' => 'Dashboard Member',
            'user' => $user,
            'profile' => $profile,
            'completion' => new ProfileCompletionResult(25, false, ['province', 'city', 'education']),
            'avatarUrl' => asset('images/avatar-presets/preset-female.png'),
            'xp' => new XpLevelProgress(20, 0, 'Pemula', 0, 45, 44, 25),
            'accessTier' => 'free',
        ], $seasonPreviewContext()));
    })->name('ui.preview.member.onboarding');
    Route::get('/ui/member/dashboard-{tier}', function (string $tier) use ($seasonPreviewContext) {
        abort_unless(in_array($tier, ['free', 'paid'], true), 404);
        $paid = $tier === 'paid';
        $user = new User(['name' => $paid ? 'Nadia Pejuang' : 'Raka Pemula', 'email' => $tier.'@example.test']);
        $profile = new MemberProfile(['username' => $paid ? 'nadia_pejuang' : 'raka_mulai', 'completion_percent' => 100, 'avatar_kind' => $paid ? AvatarKind::PresetFemale : AvatarKind::PresetMale]);

        return view('member.dashboard', array_merge([
            'title' => 'Dashboard Member', 'user' => $user, 'profile' => $profile,
            'completion' => new ProfileCompletionResult(100, true, []),
            'avatarUrl' => asset($paid ? 'images/avatar-presets/preset-female.png' : 'images/avatar-presets/preset-male.png'),
            'xp' => $paid ? new XpLevelProgress(340, 2, 'Pejuang', 150, 350, 95, 10) : new XpLevelProgress(20, 0, 'Pemula', 0, 45, 44, 25),
            'accessTier' => $tier,
        ], $seasonPreviewContext()));
    })->where('tier', 'free|paid')->name('ui.preview.member.dashboard-tier');
    $rankingPreviewData = function (string $state = 'success'): array {
        $names = ['Nadia Pejuang', 'Raka Cermat', 'Sinta Fokus', 'Damar Tekun', 'Alya Tanggap', 'Bima Stabil', 'Citra Maju', 'Farhan Teliti', 'Gita Tangguh', 'Hana Aktif', 'Indra Siap', 'Jihan Gigih'];
        $allItems = collect($names)->map(fn (string $name, int $index): array => ['rank' => $index + 1, 'member_id' => '01K3M9T7QK000000000000'.str_pad((string) (1800 + $index), 4, '0', STR_PAD_LEFT), 'display_name' => $name, 'score' => 2980 - $index * 83.5, 'normalized_score' => 92 - $index * 1.2, 'duration_ms' => 500000 + $index * 10000, 'completed_exams' => 3 - intdiv($index, 6), 'average_normalized_score' => 92 - $index * 1.2, 'reached_at' => now()->subMinutes($index)->toIso8601String()]);
        $search = mb_strtolower(trim((string) request('search')));
        $filtered = $search === '' ? $allItems : $allItems->filter(fn (array $entry): bool => str_contains(mb_strtolower($entry['display_name']), $search))->values();
        $page = max(1, (int) request('page', 1));
        $perPage = 10;
        $items = $filtered->forPage($page, $perPage)->values()->all();
        $season = new RankingSeason(['name' => 'Ranking PCPM 41', 'formula_version' => 'global_v1']);
        $season->forceFill(['public_id' => '01K3M9T7QK0000000000001701']);
        $stages = collect([1, 2, 3])->map(function (int $number): Stage {
            $stage = new Stage(['name' => 'Tahap '.$number, 'slug' => 'tahap-'.$number, 'display_order' => $number]);
            $stage->forceFill(['id' => $number, 'public_id' => '01K3M9T7QK00000000000018'.str_pad((string) $number, 2, '0', STR_PAD_LEFT)]);

            return $stage;
        });
        $selectedStage = $stages->firstWhere('slug', request()->string('stage')->toString()) ?? $stages->first();
        $selectedKind = ExamKind::tryFrom(request()->string('kind', ExamKind::Tryout->value)->toString()) ?? ExamKind::Tryout;
        $kindOffset = $selectedKind === ExamKind::Booster ? 4 : 0;
        $stageOffset = (((int) $selectedStage?->display_order) - 1) * 2;
        $analyticsRows = collect(range(1, 6))->map(fn (int $attempt): array => [
            'label' => ($selectedKind === ExamKind::Tryout ? 'Tryout' : 'Booster').' '.$attempt,
            'score' => 66 + $attempt * 4 + $kindOffset + $stageOffset,
            'average_score' => 64 + $attempt * 3 + $stageOffset,
            'duration_seconds' => 910 - $attempt * 42 - $kindOffset * 5,
            'average_duration_seconds' => 940 - $attempt * 30,
        ])->all();

        return ['title' => 'Performaku', 'rankingSeason' => $season, 'ranking' => ['items' => $state === 'empty' ? [] : $items, 'top' => $allItems->take(3)->all(), 'own' => $state === 'empty' ? null : $allItems[6], 'pagination' => ['current_page' => $page, 'last_page' => max(1, (int) ceil($filtered->count() / $perPage)), 'per_page' => $perPage, 'total' => $filtered->count()], 'last_updated_at' => now()->toIso8601String(), 'source' => 'postgresql', 'realtime' => 'http_polling'], 'stages' => $stages, 'selectedStage' => $selectedStage, 'selectedKind' => $selectedKind, 'analytics' => app(MemberPerformanceAnalyticsService::class)->fromRows($state === 'empty' ? [] : $analyticsRows), 'pollEndpoint' => null, 'realtimeChannel' => null, 'loadingPreview' => $state === 'loading', 'errorPreview' => $state === 'error'];
    };
    Route::get('/ui/member/performance', fn () => view('member.performance.ranking', $rankingPreviewData()))->name('ui.preview.member.performance');
    Route::get('/ui/member/performance-loading', fn () => view('member.performance.ranking', $rankingPreviewData('loading')))->name('ui.preview.member.performance-loading');
    Route::get('/ui/member/performance-empty', fn () => view('member.performance.ranking', $rankingPreviewData('empty')))->name('ui.preview.member.performance-empty');
    Route::get('/ui/member/performance-error', fn () => view('member.performance.ranking', $rankingPreviewData('error')))->name('ui.preview.member.performance-error');
    Route::get('/ui/member/packages', fn () => view('member.packages.index', $packagePreviewData()))->name('ui.preview.member.packages');
    Route::get('/ui/member/packages-loading', fn () => view('member.packages.index', $packagePreviewData('loading')))->name('ui.preview.member.packages-loading');
    Route::get('/ui/member/packages-empty', fn () => view('member.packages.index', $packagePreviewData('empty')))->name('ui.preview.member.packages-empty');
    Route::get('/ui/member/packages-error', fn () => view('member.packages.index', $packagePreviewData('error')))->name('ui.preview.member.packages-error');
    Route::get('/ui/member/packages-validation', fn () => view('member.packages.index', $packagePreviewData())->withErrors(['purchase' => 'Paket tidak tersedia atau harga aktif telah berubah.']))->name('ui.preview.member.packages-validation');
    Route::get('/ui/member/transactions', fn () => view('member.transactions.index', $transactionPreviewData()))->name('ui.preview.member.transactions');
    Route::get('/ui/member/transactions-loading', fn () => view('member.transactions.index', $transactionPreviewData('loading')))->name('ui.preview.member.transactions-loading');
    Route::get('/ui/member/transactions-empty', fn () => view('member.transactions.index', $transactionPreviewData('empty')))->name('ui.preview.member.transactions-empty');
    Route::get('/ui/member/transactions-error', fn () => view('member.transactions.index', $transactionPreviewData('error')))->name('ui.preview.member.transactions-error');
    Route::get('/ui/member/learning', fn () => view('member.learning-entry', $learningPreviewData()))->name('ui.preview.member.learning');
    Route::get('/ui/member/learning-loading', fn () => view('member.learning-entry', $learningPreviewData('loading')))->name('ui.preview.member.learning-loading');
    Route::get('/ui/member/learning-empty', fn () => view('member.learning-entry', $learningPreviewData('empty')))->name('ui.preview.member.learning-empty');
    Route::get('/ui/member/learning-error', fn () => view('member.learning-entry', $learningPreviewData('error')))->name('ui.preview.member.learning-error');
    Route::get('/ui/member/learning/stage', fn () => view('member.learning.stage', $stagePreviewData()))->name('ui.preview.member.learning.stage');
    Route::get('/ui/member/learning/stage-loading', fn () => view('member.learning.stage', $stagePreviewData('loading')))->name('ui.preview.member.learning.stage-loading');
    Route::get('/ui/member/learning/stage-empty', fn () => view('member.learning.stage', $stagePreviewData('empty')))->name('ui.preview.member.learning.stage-empty');
    Route::get('/ui/member/learning/stage-error', fn () => view('member.learning.stage', $stagePreviewData('error')))->name('ui.preview.member.learning.stage-error');
    Route::get('/ui/member/flashcards', [LearningPreviewController::class, 'flashcards'])->name('ui.preview.member.flashcards');
    Route::get('/ui/member/flashcards-loading', fn (LearningPreviewController $controller) => $controller->flashcards('loading'))->name('ui.preview.member.flashcards-loading');
    Route::get('/ui/member/flashcards-empty', fn (LearningPreviewController $controller) => $controller->flashcards('empty'))->name('ui.preview.member.flashcards-empty');
    Route::get('/ui/member/flashcards-error', fn (LearningPreviewController $controller) => $controller->flashcards('error'))->name('ui.preview.member.flashcards-error');
    Route::get('/ui/member/flashcards/deck', fn (LearningPreviewController $controller) => $controller->deck())->name('ui.preview.member.flashcards.deck');
    Route::get('/ui/member/flashcards/deck-full', fn (LearningPreviewController $controller) => $controller->deck(true))->name('ui.preview.member.flashcards.deck-full');
    Route::get('/ui/member/groups', [LearningPreviewController::class, 'groups'])->name('ui.preview.member.groups');
    Route::get('/ui/member/groups-loading', fn (LearningPreviewController $controller) => $controller->groups('loading'))->name('ui.preview.member.groups-loading');
    Route::get('/ui/member/groups-empty', fn (LearningPreviewController $controller) => $controller->groups('empty'))->name('ui.preview.member.groups-empty');
    Route::get('/ui/member/groups-error', fn (LearningPreviewController $controller) => $controller->groups('error'))->name('ui.preview.member.groups-error');
    Route::post('/ui/member/groups/join', fn () => back()->with('toast_message', 'Aksi gabung simulasi berhasil diverifikasi.'))->name('ui.preview.member.groups.join');
    Route::get('/ui/member/live-classes', [LearningPreviewController::class, 'liveClasses'])->name('ui.preview.member.live-classes');
    Route::get('/ui/member/live-classes-loading', fn (LearningPreviewController $controller) => $controller->liveClasses('loading'))->name('ui.preview.member.live-classes-loading');
    Route::get('/ui/member/live-classes-empty', fn (LearningPreviewController $controller) => $controller->liveClasses('empty'))->name('ui.preview.member.live-classes-empty');
    Route::get('/ui/member/live-classes-error', fn (LearningPreviewController $controller) => $controller->liveClasses('error'))->name('ui.preview.member.live-classes-error');
    Route::get('/ui/member/live-classes/detail', [LearningPreviewController::class, 'liveClassDetail'])->name('ui.preview.member.live-classes.detail');
    Route::get('/ui/member/recordings', [LearningPreviewController::class, 'recordings'])->name('ui.preview.member.recordings');
    Route::get('/ui/member/recordings-loading', fn (LearningPreviewController $controller) => $controller->recordings('loading'))->name('ui.preview.member.recordings-loading');
    Route::get('/ui/member/recordings-empty', fn (LearningPreviewController $controller) => $controller->recordings('empty'))->name('ui.preview.member.recordings-empty');
    Route::get('/ui/member/recordings-error', fn (LearningPreviewController $controller) => $controller->recordings('error'))->name('ui.preview.member.recordings-error');
    Route::get('/ui/member/recordings/detail', [LearningPreviewController::class, 'recordingDetail'])->name('ui.preview.member.recordings.detail');
    Route::get('/ui/member/exams', [ExamPreviewController::class, 'index'])->name('ui.preview.member.exams');
    Route::get('/ui/member/exams-loading', fn (ExamPreviewController $controller) => $controller->index('loading'))->name('ui.preview.member.exams-loading');
    Route::get('/ui/member/exams-empty', fn (ExamPreviewController $controller) => $controller->index('empty'))->name('ui.preview.member.exams-empty');
    Route::get('/ui/member/exams-error', fn (ExamPreviewController $controller) => $controller->index('error'))->name('ui.preview.member.exams-error');
    Route::get('/ui/member/exams/detail', [ExamPreviewController::class, 'show'])->name('ui.preview.member.exams.detail');
    Route::get('/ui/member/exam-attempts/verbal', fn (ExamPreviewController $controller) => $controller->attempt())->name('ui.preview.member.exam-attempts.verbal');
    Route::get('/ui/member/exam-attempts/numerical', fn (ExamPreviewController $controller) => $controller->attempt('numerical'))->name('ui.preview.member.exam-attempts.numerical');
    Route::get('/ui/member/exam-attempts/visual', fn (ExamPreviewController $controller) => $controller->attempt('visual'))->name('ui.preview.member.exam-attempts.visual');
    Route::get('/ui/member/exam-attempts/loading', fn (ExamPreviewController $controller) => $controller->attempt('verbal', 'loading'))->name('ui.preview.member.exam-attempts.loading');
    Route::get('/ui/member/exam-attempts/error', fn (ExamPreviewController $controller) => $controller->attempt('verbal', 'error'))->name('ui.preview.member.exam-attempts.error');
    Route::get('/ui/admin/question-reports', [QuestionReportPreviewController::class, 'index'])->name('ui.preview.admin.question-reports');
    Route::get('/ui/admin/question-reports/detail', [QuestionReportPreviewController::class, 'show'])->name('ui.preview.admin.question-reports.show');
    Route::get('/ui/admin/question-reports/detail-support-safe', fn (QuestionReportPreviewController $controller) => $controller->show(true))->name('ui.preview.admin.question-reports.support-safe');
    Route::get('/ui/member/profile/reference/provinces/{province}/cities', function (Request $request, ApiResponse $api) {
        return $api->success(
            request: $request,
            code: 'PROFILE_CITIES_LISTED',
            message: 'Daftar kota/kabupaten tersedia.',
            data: ['items' => [
                ['id' => '01K3M9T7QK0000000000000313', 'name' => 'Kota Semarang'],
                ['id' => '01K3M9T7QK0000000000000314', 'name' => 'Kota Surakarta'],
            ]],
        );
    })->name('ui.preview.member.profile.cities');
    Route::get('/ui/admin', fn () => $roleDashboardPreview(RoleName::Superadmin))->name('ui.preview.admin');
    Route::get('/ui/admin/role/admin', fn () => $roleDashboardPreview(RoleName::Admin))->name('ui.preview.admin.role.admin');
    Route::get('/ui/admin/role/staff', fn () => $roleDashboardPreview(RoleName::Staff))->name('ui.preview.admin.role.staff');
    Route::get('/ui/admin/role/customer-service', fn () => $roleDashboardPreview(RoleName::CustomerService))->name('ui.preview.admin.role.customer-service');
    Route::get('/ui/admin/role/mentor', fn () => $roleDashboardPreview(RoleName::Mentor))->name('ui.preview.admin.role.mentor');
    Route::get('/ui/admin/patterns', fn () => $adminPatternsPreview())->name('ui.preview.admin.patterns');
    Route::get('/ui/admin/patterns-loading', fn () => $adminPatternsPreview('loading'))->name('ui.preview.admin.patterns-loading');
    Route::get('/ui/admin/patterns-empty', fn () => $adminPatternsPreview('empty'))->name('ui.preview.admin.patterns-empty');
    Route::get('/ui/admin/patterns-error', fn () => $adminPatternsPreview('error'))->name('ui.preview.admin.patterns-error');
    Route::get('/ui/admin/seasons', fn () => view('admin.seasons.index', $adminSeasonPreviewData()))->name('ui.preview.admin.seasons');
    Route::get('/ui/admin/seasons-empty', fn () => view('admin.seasons.index', ['title' => 'Season', 'seasons' => collect()]))->name('ui.preview.admin.seasons-empty');
    Route::get('/ui/admin/seasons/form', fn () => view('admin.seasons.form', [
        'title' => 'Buat Season',
        'season' => new Season(['status' => SeasonStatus::Draft, 'is_selectable' => true, 'display_order' => 0]),
    ]))->name('ui.preview.admin.seasons.form');
    Route::get('/ui/admin/seasons/form-loading', fn () => view('admin.seasons.form', [
        'title' => 'Buat Season', 'loadingPreview' => true,
        'season' => new Season(['status' => SeasonStatus::Draft, 'is_selectable' => true, 'display_order' => 0]),
    ]))->name('ui.preview.admin.seasons.form-loading');
    Route::get('/ui/admin/seasons/form-error', fn () => view('admin.seasons.form', [
        'title' => 'Buat Season',
        'season' => new Season(['status' => SeasonStatus::Draft, 'is_selectable' => true, 'display_order' => 0]),
    ])->withErrors(['code' => 'Kode season sudah digunakan.', 'ends_at' => 'Tanggal berakhir harus setelah tanggal mulai.']))->name('ui.preview.admin.seasons.form-error');
    Route::get('/ui/errors/{status}', function (string $status) {
        $statusCode = (int) $status;

        abort_unless(in_array($statusCode, [403, 404, 419, 429, 500, 503], true), 404);

        return response()->view("errors.{$statusCode}", status: $statusCode);
    })->where('status', '403|404|419|429|500|503')->name('ui.preview.error');
}
