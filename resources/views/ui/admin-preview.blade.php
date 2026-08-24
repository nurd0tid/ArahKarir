@extends('layouts.admin')

@section('title', 'Backoffice')

@section('content')
    <x-ui.page-header
        eyebrow="Operational overview"
        title="Backoffice"
        description="Shell admin memprioritaskan pencarian, status, dan aksi yang tetap dapat diakses pada perangkat kecil."
    >
        <x-slot:actions><x-ui.button type="button">Tambah pengguna</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
        @foreach ([['Member aktif', '2.480', 'success'], ['Order pending', '18', 'warning'], ['Attempt berjalan', '126', 'info'], ['Job gagal', '0', 'neutral']] as [$label, $value, $tone])
            <x-ui.card>
                <div class="flex items-center justify-between gap-3"><p class="text-sm font-medium text-slate-600">{{ $label }}</p><x-ui.status-badge :tone="$tone">Live</x-ui.status-badge></div>
                <p class="mt-4 text-3xl font-bold tracking-tight text-slate-950">{{ $value }}</p>
            </x-ui.card>
        @endforeach
    </div>

    <x-ui.card class="mt-6" :padding="false">
        <div class="flex flex-col gap-4 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div><h2 class="font-bold text-slate-950">Pengguna terbaru</h2><p class="mt-1 text-sm text-slate-500">Contoh pola filter dan tabel responsif.</p></div>
            <label class="relative block sm:w-72">
                <span class="sr-only">Cari pengguna</span>
                <i data-lucide="search" class="pointer-events-none absolute left-3 top-3.5 size-4 text-slate-400"></i>
                <input type="search" class="min-h-11 w-full rounded-xl border border-slate-300 pl-10 pr-3 text-base" placeholder="Cari pengguna...">
            </label>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-[48rem] w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-6 py-3">Nama</th><th class="px-6 py-3">Role</th><th class="px-6 py-3">Status</th><th class="px-6 py-3">Aktivitas</th><th class="px-6 py-3 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ([['Nadia Aulia', 'Member', 'Verified', '2 menit lalu'], ['Raka Pratama', 'Mentor', 'Verified', '18 menit lalu'], ['Sinta Dewi', 'Staff', 'Pending', '1 jam lalu']] as [$name, $role, $status, $activity])
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-4 font-semibold text-slate-900">{{ $name }}</td><td class="px-6 py-4">{{ $role }}</td>
                            <td class="px-6 py-4"><x-ui.status-badge :tone="$status === 'Verified' ? 'success' : 'warning'">{{ $status }}</x-ui.status-badge></td>
                            <td class="px-6 py-4 text-slate-500">{{ $activity }}</td><td class="px-6 py-4 text-right"><x-ui.button type="button" variant="ghost">Detail</x-ui.button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>
@endsection
