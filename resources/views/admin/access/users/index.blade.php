@extends('layouts.admin')

@section('title', 'Users & Access')

@section('content')
    <x-ui.page-header
        eyebrow="Identity & Access"
        title="Users & Access"
        description="Periksa role aktif dan ubah akses hanya dengan password terkini serta alasan audit. Superadmin terakhir dilindungi server-side."
    />

    @if ($errors->any())
        <div data-validation-summary tabindex="-1" role="alert" class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-5 text-red-900">
            <p class="font-bold">Perubahan role belum dapat diproses.</p>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <x-ui.card :padding="false">
        <x-admin.filter-panel
            name="user-access-filter"
            :action="route('admin.access.users.index')"
            :active-count="$search !== '' ? 1 : 0"
            :clear-href="route('admin.access.users.index')"
            submit-label="Cari pengguna"
        >
            <label class="block lg:col-span-2">
                <span class="mb-2 block text-sm font-semibold text-slate-700">Cari nama atau email</span>
                <span class="relative block">
                    <i data-lucide="search" class="pointer-events-none absolute left-3 top-3.5 size-4 text-slate-400"></i>
                    <input name="search" value="{{ $search }}" type="search" maxlength="100" class="min-h-11 w-full rounded-xl border border-slate-300 pl-10 pr-3 text-base" placeholder="Contoh: admin@career.test">
                </span>
            </label>
        </x-admin.filter-panel>

        @if ($users->isEmpty())
            <div class="p-6"><x-ui.empty-state title="Pengguna tidak ditemukan" description="Ubah kata kunci atau bersihkan filter pencarian." /></div>
        @else
            <x-admin.responsive-data-list label="Users & Access">
                <x-slot:desktop><table class="w-full min-w-[60rem] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr><th class="px-6 py-3">Pengguna</th><th class="px-6 py-3">Role aktif</th><th class="px-6 py-3">Status</th><th class="px-6 py-3">Ubah role</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($users as $listedUser)
                            <tr class="align-top">
                                <td class="px-6 py-5"><p class="font-bold text-slate-950">{{ $listedUser->name }}</p><p class="mt-1 text-slate-500">{{ $listedUser->email }}</p></td>
                                <td class="px-6 py-5"><x-ui.status-badge tone="info">{{ $listedUser->getRoleNames()->first() ?? 'Belum ada role' }}</x-ui.status-badge></td>
                                <td class="px-6 py-5"><x-ui.status-badge :tone="$listedUser->hasActiveAccount() ? 'success' : 'warning'">{{ $listedUser->hasActiveAccount() ? 'Aktif' : 'Dibatasi' }}</x-ui.status-badge></td>
                                <td class="px-6 py-5">
                                    @can('updateRole', $listedUser)
                                        <x-admin.user-role-form :user="$listedUser" :roles="$roles" :search="$search" />
                                    @else
                                        <span class="text-slate-500">Read-only</span>
                                    @endcan
                                    @can('requestPasswordReset', $listedUser)
                                        <x-admin.privileged-password-reset-form :user="$listedUser" />
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></x-slot:desktop>
                <x-slot:mobile>
                    @foreach ($users as $listedUser)
                        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="flex items-start justify-between gap-3"><div class="min-w-0"><h2 class="truncate font-bold text-slate-950">{{ $listedUser->name }}</h2><p class="mt-1 truncate text-sm text-slate-500">{{ $listedUser->email }}</p></div><x-ui.status-badge :tone="$listedUser->hasActiveAccount() ? 'success' : 'warning'">{{ $listedUser->hasActiveAccount() ? 'Aktif' : 'Dibatasi' }}</x-ui.status-badge></div>
                            <p class="mt-3 text-sm text-slate-600">Role: <strong>{{ $listedUser->getRoleNames()->first() ?? 'Belum ada role' }}</strong></p>
                            @can('updateRole', $listedUser)
                                <x-admin.user-role-form class="mt-4" :user="$listedUser" :roles="$roles" :search="$search" />
                            @else
                                <p class="mt-3 text-sm text-slate-500">Akses read-only.</p>
                            @endcan
                            @can('requestPasswordReset', $listedUser)
                                <x-admin.privileged-password-reset-form :user="$listedUser" />
                            @endcan
                        </article>
                    @endforeach
                </x-slot:mobile>
            </x-admin.responsive-data-list>
            <div class="border-t border-slate-200 p-5">{{ $users->links() }}</div>
        @endif
    </x-ui.card>
@endsection
