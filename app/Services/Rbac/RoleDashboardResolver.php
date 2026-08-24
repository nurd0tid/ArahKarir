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
                $this->widget('Identity & Access', 'Aktif', 'Kelola user, role, dan permission.', 'success'),
                $this->widget('Audit & Security', 'Terpantau', 'Tinjau aktivitas berisiko tinggi.', 'warning'),
                $this->widget('System Health', 'Tersedia', 'Akses health, queue, dan maintenance.', 'info'),
                $this->widget('Business Operations', 'Tersedia', 'Akses seluruh area operasional.', 'neutral'),
            ], ['Tinjau perubahan akses istimewa', 'Pantau job gagal dan kesehatan integrasi', 'Periksa backlog operasional bisnis']),
            RoleName::Admin => new RoleDashboard($role, 'Business operations', 'Dashboard Admin', 'Kelola operasi member, program, commerce, pembelajaran, dan support tanpa akses secret sistem.', [
                $this->widget('Members', 'Tersedia', 'Direktori dan status akun member.', 'success'),
                $this->widget('Commerce', 'Tersedia', 'Order, payment, dan subscription.', 'info'),
                $this->widget('Learning & Exam', 'Tersedia', 'Konten, tryout, dan laporan soal.', 'warning'),
                $this->widget('System Secrets', 'Dibatasi', 'Hanya Superadmin yang dapat mengubah secret.', 'neutral'),
            ], ['Tinjau pertumbuhan dan akses member', 'Pantau order/payment bermasalah', 'Selesaikan laporan soal dan support escalation']),
            RoleName::Staff => new RoleDashboard($role, 'Content operations', 'Dashboard Staff', 'Fokus pada kualitas konten, jadwal, dan draft ujian tanpa akses finance atau IAM.', [
                $this->widget('Learning Content', 'Tersedia', 'Materi, video, dan flashcard.', 'success'),
                $this->widget('Question Reports', 'Perlu ditinjau', 'Triage dan resolusi konten sesuai assignment.', 'warning'),
                $this->widget('Exam Drafts', 'Tersedia', 'Susun draft tanpa publish default.', 'info'),
                $this->widget('Finance & IAM', 'Dibatasi', 'Tidak diberikan pada Staff.', 'neutral'),
            ], ['Validasi draft dan import konten', 'Tindak lanjuti laporan soal', 'Siapkan konten kelas mendatang']),
            RoleName::CustomerService => new RoleDashboard($role, 'Member assistance', 'Dashboard Customer Service', 'Tangani bantuan member melalui data aman dan alur eskalasi least-privilege.', [
                $this->widget('Support Tickets', 'Tersedia', 'Balas, assign, dan eskalasi tiket.', 'success'),
                $this->widget('Member Lookup', 'Data aman', 'Identitas dan status seperlunya.', 'info'),
                $this->widget('Payment Status', 'Read-only', 'Tanpa perubahan payment manual.', 'warning'),
                $this->widget('Answer Key', 'Diblokir', 'Tidak pernah tersedia untuk CS.', 'neutral'),
            ], ['Prioritaskan tiket melewati SLA', 'Bantu verifikasi dan sesi secara terkontrol', 'Eskalasi kasus payment atau laporan soal']),
            RoleName::Mentor => new RoleDashboard($role, 'Teaching workspace', 'Dashboard Mentor', 'Kelola jadwal, kelas, dan cohort yang ditugaskan tanpa akses global member atau finance.', [
                $this->widget('My Schedule', 'Tersedia', 'Jadwal kelas milik mentor.', 'success'),
                $this->widget('Assigned Cohorts', 'Terbatas', 'Hanya cohort yang ditugaskan.', 'info'),
                $this->widget('Attendance', 'Own class', 'Kehadiran kelas sendiri.', 'warning'),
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

    /** @return array{label: string, value: string, description: string, tone: string} */
    private function widget(string $label, string $value, string $description, string $tone): array
    {
        return compact('label', 'value', 'description', 'tone');
    }
}
