<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\CommerceAuditEvent;
use App\Models\ExamAttempt;
use App\Models\ExamSet;
use App\Models\LeaderboardEntry;
use App\Models\LearningGroup;
use App\Models\LearningResource;
use App\Models\LiveClass;
use App\Models\LiveClassAttendee;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Question;
use App\Models\QuestionReport;
use App\Models\Subscription;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Operations\ReadinessProbe;
use App\Support\Rbac\RolePermissionMatrix;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class OperationsIndexController extends Controller
{
    /** @var array<string, string> */
    private const MODULE_PERMISSIONS = [
        'members' => 'members.lookup.safe', 'plans' => 'plans.view', 'orders' => 'orders.view',
        'subscriptions' => 'subscriptions.view', 'learning' => 'learning.view', 'questions' => 'questions.view',
        'exams' => 'exams.view', 'support' => 'support.view', 'report-escalations' => 'question_reports.support_safe',
        'mentors' => 'mentors.view', 'live-classes' => 'live_classes.view', 'mentor-schedule' => 'mentor.schedule.view_own',
        'mentor-live-classes' => 'live_classes.manage_own', 'cohorts' => 'mentor.cohorts.view_assigned',
        'attendance' => 'attendance.manage_own', 'rankings' => 'rankings.view', 'audit' => 'audit.view',
    ];

    /** @var array<string, string> */
    private const MODULE_ROUTES = [
        'members' => 'admin.members.index', 'plans' => 'admin.plans.index', 'orders' => 'admin.orders.index',
        'subscriptions' => 'admin.subscriptions.index', 'learning' => 'admin.learning.index', 'questions' => 'admin.questions.index',
        'exams' => 'admin.exams.index', 'support' => 'admin.support.index', 'report-escalations' => 'admin.question-report-escalations.index',
        'mentors' => 'admin.mentors.index', 'live-classes' => 'admin.live-classes.index', 'mentor-schedule' => 'mentor.schedule.index',
        'mentor-live-classes' => 'mentor.live-classes.index', 'cohorts' => 'mentor.cohorts.index', 'attendance' => 'mentor.attendance.index',
        'rankings' => 'admin.rankings.index', 'audit' => 'admin.audit.index',
    ];

    /** @var array<string, array{title:string,eyebrow:string,description:string,model:class-string<Model>,columns:array<string,string>,search:list<string>}> */
    private const MODULES = [
        'members' => ['title' => 'Member Lookup', 'eyebrow' => 'Identity & Access', 'description' => 'Cari status akun member tanpa membuka credential atau data autentikasi sensitif.', 'model' => User::class, 'columns' => ['public_id' => 'ID publik', 'name' => 'Nama', 'email' => 'Email', 'account_status' => 'Status', 'created_at' => 'Terdaftar'], 'search' => ['public_id', 'name', 'email']],
        'plans' => ['title' => 'Plans & Pricing', 'eyebrow' => 'Commerce', 'description' => 'Inventaris paket dan status publikasinya. Harga transaksi tetap disalin server-side ketika order dibuat.', 'model' => Plan::class, 'columns' => ['public_id' => 'ID publik', 'code' => 'Kode', 'name' => 'Paket', 'status' => 'Status', 'duration_type' => 'Durasi'], 'search' => ['public_id', 'code', 'name']],
        'orders' => ['title' => 'Orders & Payments', 'eyebrow' => 'Commerce', 'description' => 'Pantau order durable; redirect browser tidak pernah dianggap bukti pembayaran.', 'model' => Order::class, 'columns' => ['public_id' => 'Order', 'status' => 'Status', 'currency' => 'Mata uang', 'total_minor' => 'Jumlah minor', 'created_at' => 'Dibuat'], 'search' => ['public_id', 'status']],
        'subscriptions' => ['title' => 'Subscriptions', 'eyebrow' => 'Commerce', 'description' => 'Status akses berlangganan yang diturunkan menjadi entitlement server-side.', 'model' => Subscription::class, 'columns' => ['public_id' => 'Subscription', 'status' => 'Status', 'starts_at' => 'Mulai', 'ends_at' => 'Berakhir', 'created_at' => 'Dibuat'], 'search' => ['public_id', 'status']],
        'learning' => ['title' => 'Learning Content', 'eyebrow' => 'Content', 'description' => 'Daftar resource katalog. Konten terlindungi tidak ditampilkan dari halaman operasi ini.', 'model' => LearningResource::class, 'columns' => ['public_id' => 'ID publik', 'title' => 'Judul', 'resource_type' => 'Tipe', 'status' => 'Status', 'is_free' => 'Gratis'], 'search' => ['public_id', 'title', 'resource_type', 'status']],
        'questions' => ['title' => 'Question Bank', 'eyebrow' => 'Exam', 'description' => 'Inventaris identitas soal dan tipe renderer. Answer key tidak dimuat di daftar ini.', 'model' => Question::class, 'columns' => ['public_id' => 'ID publik', 'question_type' => 'Tipe', 'difficulty' => 'Kesulitan', 'status' => 'Status', 'created_at' => 'Dibuat'], 'search' => ['public_id', 'question_type', 'difficulty', 'status']],
        'exams' => ['title' => 'Tryouts & Booster', 'eyebrow' => 'Exam', 'description' => 'Daftar exam set, jenis, dan status builder/publication.', 'model' => ExamSet::class, 'columns' => ['public_id' => 'ID publik', 'code' => 'Kode', 'title' => 'Judul', 'exam_kind' => 'Jenis', 'status' => 'Status'], 'search' => ['public_id', 'code', 'title', 'exam_kind', 'status']],
        'support' => ['title' => 'Support Tickets', 'eyebrow' => 'Support', 'description' => 'Antrean tiket bantuan member untuk kendala akun, pembelajaran, ujian, dan transaksi.', 'model' => SupportTicket::class, 'columns' => ['public_id' => 'Tiket', 'status' => 'Status', 'category' => 'Kategori', 'subject' => 'Judul', 'created_at' => 'Masuk'], 'search' => ['public_id', 'status', 'category', 'subject']],
        'report-escalations' => ['title' => 'Question Report Escalations', 'eyebrow' => 'Support-safe', 'description' => 'Tampilan aman untuk Customer Service; konten jawaban benar dan explanation tidak pernah dimuat.', 'model' => QuestionReport::class, 'columns' => ['public_id' => 'Laporan', 'status' => 'Status', 'triage_issue_type' => 'Triage', 'reason_text' => 'Alasan', 'created_at' => 'Masuk'], 'search' => ['public_id', 'status', 'reason_text']],
        'mentors' => ['title' => 'Mentors', 'eyebrow' => 'Teaching', 'description' => 'Direktori akun mentor aktif sesuai role yang tersimpan.', 'model' => User::class, 'columns' => ['public_id' => 'ID publik', 'name' => 'Nama', 'email' => 'Email', 'account_status' => 'Status', 'created_at' => 'Terdaftar'], 'search' => ['public_id', 'name', 'email']],
        'live-classes' => ['title' => 'Live Classes', 'eyebrow' => 'Teaching', 'description' => 'Jadwal dan lifecycle kelas. Secret join URL tidak dipilih oleh query ini.', 'model' => LiveClass::class, 'columns' => ['public_id' => 'ID publik', 'title' => 'Kelas', 'status' => 'Status', 'starts_at' => 'Mulai', 'ends_at' => 'Selesai'], 'search' => ['public_id', 'title', 'status']],
        'mentor-schedule' => ['title' => 'My Schedule', 'eyebrow' => 'Mentor', 'description' => 'Jadwal yang secara eksplisit ditugaskan kepada akun mentor ini.', 'model' => LiveClass::class, 'columns' => ['public_id' => 'ID publik', 'title' => 'Kelas', 'status' => 'Status', 'starts_at' => 'Mulai', 'ends_at' => 'Selesai'], 'search' => ['public_id', 'title', 'status']],
        'mentor-live-classes' => ['title' => 'My Live Classes', 'eyebrow' => 'Mentor', 'description' => 'Lifecycle kelas milik mentor; tidak mencakup kelas mentor lain.', 'model' => LiveClass::class, 'columns' => ['public_id' => 'ID publik', 'title' => 'Kelas', 'status' => 'Status', 'starts_at' => 'Mulai', 'ends_at' => 'Selesai'], 'search' => ['public_id', 'title', 'status']],
        'cohorts' => ['title' => 'Assigned Cohorts', 'eyebrow' => 'Mentor', 'description' => 'Grup belajar yang dapat menjadi ruang pendampingan sesuai season.', 'model' => LearningGroup::class, 'columns' => ['public_id' => 'ID publik', 'name' => 'Grup', 'provider' => 'Provider', 'status' => 'Status', 'is_free' => 'Gratis'], 'search' => ['public_id', 'name', 'provider', 'status']],
        'attendance' => ['title' => 'Attendance', 'eyebrow' => 'Mentor', 'description' => 'Kehadiran pada kelas yang ditugaskan kepada mentor ini.', 'model' => LiveClassAttendee::class, 'columns' => ['id' => 'ID', 'attendance_status' => 'Kehadiran', 'join_count' => 'Jumlah join', 'first_join_at' => 'Join pertama', 'last_join_at' => 'Join terakhir'], 'search' => ['attendance_status']],
        'rankings' => ['title' => 'Rankings', 'eyebrow' => 'Performance', 'description' => 'Materialisasi ranking canonical dari attempt valid yang sudah finalized.', 'model' => LeaderboardEntry::class, 'columns' => ['public_id' => 'ID publik', 'scope_type' => 'Scope', 'display_name_snapshot' => 'Peserta', 'display_score' => 'Skor', 'reached_at' => 'Dicapai'], 'search' => ['public_id', 'display_name_snapshot', 'scope_type']],
        'audit' => ['title' => 'Audit Logs', 'eyebrow' => 'Security', 'description' => 'Jejak perubahan commerce yang aman; request body dan secret tidak dicatat.', 'model' => CommerceAuditEvent::class, 'columns' => ['public_id' => 'ID publik', 'action' => 'Aksi', 'entity_type' => 'Entitas', 'entity_public_id' => 'Target', 'created_at' => 'Waktu'], 'search' => ['public_id', 'action', 'entity_type', 'entity_public_id']],
    ];

    public function __invoke(Request $request, ReadinessProbe $readiness): View
    {
        $module = (string) $request->route('module');
        abort_unless(isset(self::MODULES[$module]) || in_array($module, ['roles', 'reports', 'health', 'settings'], true), 404);

        if ($module === 'roles') {
            return $this->rolesView();
        }
        if ($module === 'reports') {
            return $this->reportsView();
        }
        if ($module === 'health') {
            return view('admin.operations.health', ['title' => 'System Health', 'readiness' => $readiness->run()]);
        }
        if ($module === 'settings') {
            return view('admin.operations.settings', ['title' => 'Settings']);
        }

        $definition = self::MODULES[$module];
        $query = $this->scopedQuery($request, $module, $definition['model']);

        $search = Str::limit(trim((string) $request->query('q')), 100, '');
        if ($search !== '') {
            $query->where(function (Builder $nested) use ($definition, $search): void {
                foreach ($definition['search'] as $index => $column) {
                    $method = $index === 0 ? 'whereRaw' : 'orWhereRaw';
                    $nested->{$method}('LOWER(CAST('.$column.' AS TEXT)) LIKE ?', ['%'.mb_strtolower($search).'%']);
                }
            });
        }

        $orderColumn = array_key_exists('created_at', $definition['columns']) ? 'created_at' : array_key_first($definition['columns']);
        $rows = $query->orderByDesc($orderColumn)->paginate(15)->withQueryString()->through(function (Model $row) use ($definition, $module): array {
            $values = collect($definition['columns'])->mapWithKeys(
                fn (string $label, string $column): array => [$column => $this->normalize($row->getAttribute($column))],
            )->all();
            $values['_detail_url'] = route('admin.operations.show', [
                'module' => $module,
                'record' => (string) $row->getAttribute($row->getRouteKeyName()),
            ]);

            return $values;
        });

        return view('admin.operations.index', [
            'title' => $definition['title'],
            'eyebrow' => $definition['eyebrow'],
            'description' => $definition['description'],
            'columns' => $definition['columns'],
            'rows' => $rows,
            'search' => $search,
        ]);
    }

    public function show(Request $request, string $module, string $record): View
    {
        abort_unless(isset(self::MODULES[$module], self::MODULE_PERMISSIONS[$module]), 404);
        abort_unless($request->user()?->can(self::MODULE_PERMISSIONS[$module]) === true, 403);
        $definition = self::MODULES[$module];
        $model = new $definition['model'];
        $row = $this->scopedQuery($request, $module, $definition['model'])
            ->where($model->getRouteKeyName(), $record)
            ->firstOrFail();
        $details = collect($definition['columns'])->map(fn (string $label, string $column): array => [
            'label' => $label,
            'value' => $this->normalize($row->getAttribute($column)),
        ])->values()->all();

        return view('admin.operations.show', [
            'title' => 'Detail '.$definition['title'],
            'eyebrow' => $definition['eyebrow'],
            'description' => $definition['description'],
            'recordLabel' => $this->normalize($row->getAttribute($row->getRouteKeyName())),
            'details' => $details,
            'backUrl' => route(self::MODULE_ROUTES[$module]),
        ]);
    }

    /**
     * @param  class-string<Model>  $model
     * @return Builder<Model>
     */
    private function scopedQuery(Request $request, string $module, string $model): Builder
    {
        $query = (new $model)->newQuery();
        if ($module === 'members') {
            $query->whereHas('roles', fn (Builder $roles) => $roles->where('name', RoleName::Member->value));
        }
        if ($module === 'mentors') {
            $query->whereHas('roles', fn (Builder $roles) => $roles->where('name', RoleName::Mentor->value));
        }
        if (in_array($module, ['mentor-schedule', 'mentor-live-classes'], true)) {
            $query->where('mentor_user_id', $request->user()?->getKey());
        }
        if ($module === 'cohorts') {
            $query->whereIn('season_id', LiveClass::query()->select('season_id')->where('mentor_user_id', $request->user()?->getKey()));
        }
        if ($module === 'attendance') {
            $query->whereHas('liveClass', fn (Builder $classes) => $classes->where('mentor_user_id', $request->user()?->getKey()));
        }

        return $query;
    }

    private function rolesView(): View
    {
        $roles = collect(RolePermissionMatrix::definitions())->map(fn (array $permissions, string $role): array => [
            'role' => $role,
            'permission_count' => count($permissions),
            'permissions' => $permissions,
        ])->values();

        return view('admin.operations.roles', ['title' => 'Roles & Permissions', 'roles' => $roles]);
    }

    private function reportsView(): View
    {
        return view('admin.operations.reports', [
            'title' => 'Reports',
            'metrics' => [
                ['label' => 'Member', 'value' => User::query()->whereHas('roles', fn (Builder $query) => $query->where('name', RoleName::Member->value))->count()],
                ['label' => 'Subscription aktif', 'value' => Subscription::query()->where('status', 'active')->count()],
                ['label' => 'Order pending', 'value' => Order::query()->where('status', 'pending')->count()],
                ['label' => 'Attempt finalized', 'value' => ExamAttempt::query()->whereNotNull('submitted_at')->count()],
                ['label' => 'Laporan terbuka', 'value' => QuestionReport::query()->whereNotIn('status', ['resolved', 'closed'])->count()],
                ['label' => 'Kelas terjadwal', 'value' => LiveClass::query()->whereIn('status', ['scheduled', 'upcoming', 'live'])->count()],
            ],
        ]);
    }

    private function normalize(mixed $value): string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }
        if ($value instanceof DateTimeInterface) {
            return $value->format('d M Y, H:i');
        }
        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }
        if ($value === null || $value === '') {
            return '—';
        }

        return Str::limit((string) $value, 120);
    }
}
