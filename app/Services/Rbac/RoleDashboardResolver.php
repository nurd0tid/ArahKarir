<?php

namespace App\Services\Rbac;

use App\Data\Rbac\RoleDashboard;
use App\Enums\RoleName;
use App\Models\User;

final class RoleDashboardResolver
{
    public function resolve(User $user): RoleDashboard
    {
        return $this->forRole($this->primaryRole($user));
    }

    public function forRole(RoleName $role): RoleDashboard
    {
        return match ($role) {
            RoleName::Superadmin => new RoleDashboard($role, 'System overview', 'Dashboard Superadmin', 'Pantau operasi bisnis, keamanan, dan kesehatan platform dari satu titik.', [
                $this->widget('Identity & Access', 'Aktif', 'Kelola user, role, dan permission.', 'success', 'admin.access.users.index', 'Kelola akses'),
                $this->widget('Audit & Security', 'Terpantau', 'Tinjau aktivitas berisiko tinggi.', 'warning', 'admin.audit.index', 'Buka audit log'),
                $this->widget('System Health', 'Terpantau', 'Periksa database, Redis, queue, dan kesiapan layanan.', 'info', 'admin.system.health', 'Lihat kesehatan sistem'),
                $this->widget('Business Operations', 'Ringkasan', 'Lihat metrik member, commerce, kelas, ujian, dan support.', 'neutral', 'admin.reports.index', 'Buka laporan'),
            ], ['Tinjau perubahan akses istimewa', 'Pantau job gagal dan kesehatan integrasi', 'Periksa backlog operasional bisnis']),
            RoleName::Admin => new RoleDashboard($role, 'Business operations', 'Dashboard Admin', 'Kelola operasi member, program, commerce, pembelajaran, dan support tanpa akses secret sistem.', [
                $this->widget('Members', 'Direktori', 'Cari member dan periksa status akun secara aman.', 'success', 'admin.members.index', 'Cari member'),
                $this->widget('Commerce', 'Transaksi', 'Pantau order dan status pembayaran durable.', 'info', 'admin.orders.index', 'Lihat order'),
                $this->widget('Learning & Exam', 'Operasional', 'Kelola konten belajar dan inventaris ujian.', 'warning', 'admin.learning.index', 'Buka konten'),
                $this->widget('System Secrets', 'Dibatasi', 'Hanya Superadmin yang dapat mengubah secret.', 'neutral'),
            ], ['Tinjau pertumbuhan dan akses member', 'Pantau order/payment bermasalah', 'Selesaikan laporan soal dan support escalation']),
            RoleName::Staff => new RoleDashboard($role, 'Content operations', 'Dashboard Staff', 'Fokus pada kualitas konten, jadwal, dan draft ujian tanpa akses finance atau IAM.', [
                $this->widget('Learning Content', 'Konten', 'Materi, video, dan flashcard yang dapat dikelola.', 'success', 'admin.learning.index', 'Buka konten'),
                $this->widget('Question Reports', 'Perlu ditinjau', 'Triage dan resolusi konten sesuai assignment.', 'warning', 'admin.question-reports.index', 'Tinjau laporan'),
                $this->widget('Exam Drafts', 'Builder', 'Susun dan periksa draft tanpa publish default.', 'info', 'admin.exams.index', 'Buka ujian'),
                $this->widget('Finance & IAM', 'Dibatasi', 'Tidak diberikan pada Staff.', 'neutral'),
            ], ['Validasi draft dan import konten', 'Tindak lanjuti laporan soal', 'Siapkan konten kelas mendatang']),
            RoleName::CustomerService => new RoleDashboard($role, 'Member assistance', 'Dashboard Customer Service', 'Tangani bantuan member melalui data aman dan alur eskalasi least-privilege.', [
                $this->widget('Support Tickets', 'Antrean', 'Balas, assign, dan eskalasi tiket.', 'success', 'admin.support.index', 'Buka tiket'),
                $this->widget('Member Lookup', 'Data aman', 'Identitas dan status seperlunya.', 'info', 'admin.members.index', 'Cari member'),
                $this->widget('Payment Status', 'Read-only', 'Periksa status order tanpa perubahan payment manual.', 'warning', 'admin.orders.index', 'Lihat order'),
                $this->widget('Answer Key', 'Diblokir', 'Tidak pernah tersedia untuk CS.', 'neutral'),
            ], ['Prioritaskan tiket melewati SLA', 'Bantu verifikasi dan sesi secara terkontrol', 'Eskalasi kasus payment atau laporan soal']),
            RoleName::Mentor => new RoleDashboard($role, 'Teaching workspace', 'Dashboard Mentor', 'Kelola jadwal, kelas, dan cohort yang ditugaskan tanpa akses global member atau finance.', [
                $this->widget('My Schedule', 'Jadwal aktif', 'Lihat jadwal kelas yang ditugaskan kepadamu.', 'success', 'mentor.schedule.index', 'Lihat jadwal'),
                $this->widget('Assigned Cohorts', 'Terbatas', 'Hanya cohort yang ditugaskan.', 'info', 'mentor.cohorts.index', 'Lihat cohort'),
                $this->widget('Attendance', 'Kelas sendiri', 'Kelola kehadiran untuk kelas yang kamu ampu.', 'warning', 'mentor.attendance.index', 'Kelola kehadiran'),
                $this->widget('Global Finance', 'Diblokir', 'Tidak tersedia untuk Mentor.', 'neutral'),
            ], ['Persiapkan kelas berikutnya', 'Lengkapi kehadiran yang tertunda', 'Tinjau aktivitas cohort yang ditugaskan']),
            RoleName::Member => abort(403),
        };
    }

    public function primaryRole(User $user): RoleName
    {
        foreach (RoleName::cases() as $role) {
            if ($user->hasRole($role->value)) {
                return $role;
            }
        }

        abort(403);
    }

    /** @return array{label: string, value: string, description: string, tone: string, route: string|null, action: string|null} */
    private function widget(string $label, string $value, string $description, string $tone, ?string $route = null, ?string $action = null): array
    {
        return compact('label', 'value', 'description', 'tone', 'route', 'action');
    }
}
