@props(['activeMemberSeason' => null])

@php
    $navigationUser = auth()->user();
    $navigationName = $navigationUser?->name ?? 'Nadia Aulia';
    $navigationInitials = collect(preg_split('/\s+/', trim($navigationName)) ?: [])->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    $navigationProfile = $navigationUser?->memberProfile;
    $navigationAvatarUrl = $navigationProfile === null ? null : app(\App\Services\Media\ProfileAvatarUrlResolver::class)->resolve($navigationProfile);
    if ($navigationAvatarUrl === null && $navigationUser === null && app()->environment(['local', 'testing']) && request()->is('ui/member*')) {
        $navigationAvatarUrl = asset(request()->is('ui/member/dashboard-free') ? 'images/avatar-presets/preset-male.png' : 'images/avatar-presets/preset-female.png');
    }
@endphp

<div class="flex h-full flex-col">
    <div class="border-b border-slate-200 px-5 py-5">
        <x-brand-mark href="{{ url('/') }}" />
        <div class="mt-6 flex items-center gap-3 rounded-2xl bg-brand-50 p-3">
            @if ($navigationAvatarUrl)
                <img src="{{ $navigationAvatarUrl }}" alt="Avatar {{ $navigationName }}" class="size-11 rounded-full bg-white object-contain ring-2 ring-brand-200">
            @else
                <span class="grid size-11 place-items-center rounded-full bg-brand-700 font-bold text-white">{{ $navigationInitials ?: 'AK' }}</span>
            @endif
            <div class="min-w-0">
                <p class="truncate text-sm font-bold text-slate-950">{{ $navigationName }}</p>
                <p class="text-xs text-slate-600">Member Free</p>
            </div>
        </div>
    </div>

    <nav class="ui-hover-scrollbar flex-1 space-y-6 overflow-y-auto px-4 py-5" aria-label="Navigasi member" tabindex="0">
        <div class="space-y-1">
            <p class="px-3 pb-1 text-xs font-bold uppercase tracking-[0.14em] text-slate-400">Utama</p>
            <x-ui.nav-link href="{{ route('member.dashboard') }}" icon="layout-dashboard" :active="request()->routeIs('member.dashboard') || request()->is('ui/member')">Dashboard</x-ui.nav-link>
            <button type="button" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-slate-700 transition hover:bg-brand-50 hover:text-brand-800 motion-reduce:transition-none" onclick="window.dispatchEvent(new CustomEvent('open-modal', { detail: 'season-selector' }))">
                <i data-lucide="book-open" class="size-5 shrink-0" aria-hidden="true"></i>
                <span class="min-w-0 flex-1 truncate">{{ $activeMemberSeason?->name ?? 'Pilih season' }}</span>
                <x-ui.status-badge tone="success">Aktif</x-ui.status-badge>
            </button>
        </div>

        <div class="space-y-1">
            <p class="px-3 pb-1 text-xs font-bold uppercase tracking-[0.14em] text-slate-400">Belajar</p>
            <x-ui.nav-link href="{{ route('member.learning.index') }}#stage-1" icon="sparkles" :active="request()->routeIs('member.learning.*') && request()->is('*stage-1*')">Tahap 1</x-ui.nav-link>
            <x-ui.nav-link href="{{ route('member.learning.index') }}#stage-2" icon="bar-chart-3" :active="request()->routeIs('member.learning.*') && request()->is('*stage-2*')">Tahap 2</x-ui.nav-link>
            <x-ui.nav-link href="{{ route('member.learning.index') }}#stage-3" icon="shield-check" :active="request()->routeIs('member.learning.*') && request()->is('*stage-3*')">Tahap 3</x-ui.nav-link>
            <x-ui.nav-link href="{{ route('member.flashcards.index') }}" icon="book-open" :active="request()->routeIs('member.flashcards.*') || request()->is('ui/member/flashcards*')">Flashcard</x-ui.nav-link>
            <x-ui.nav-link href="{{ route('member.live-classes.index') }}" icon="calendar-clock" :active="request()->routeIs('member.live-classes.*') || request()->is('ui/member/live-classes*')">Live Class</x-ui.nav-link>
            <x-ui.nav-link href="{{ route('member.recordings.index') }}" icon="video" :active="request()->routeIs('member.recordings.*') || request()->is('ui/member/recordings*')">Rekaman</x-ui.nav-link>
            <x-ui.nav-link href="{{ route('member.exams.index') }}" icon="clipboard-check" :active="request()->routeIs('member.exams.*') || request()->is('ui/member/exams*')">Tryout & Booster</x-ui.nav-link>
            <button type="button" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-slate-700 transition hover:bg-brand-50 hover:text-brand-800 motion-reduce:transition-none" onclick="const nav = document.getElementById('member-navigation'); if (nav?.open) nav.close(); window.dispatchEvent(new CustomEvent('open-modal', { detail: 'learning-group-picker' }))">
                <i data-lucide="users" class="size-5 shrink-0" aria-hidden="true"></i><span>Grup Belajar</span>
            </button>
        </div>

        <div class="space-y-1">
            <p class="px-3 pb-1 text-xs font-bold uppercase tracking-[0.14em] text-slate-400">Akun</p>
            <x-ui.nav-link href="{{ route('member.packages.index') }}" icon="credit-card" :active="request()->routeIs('member.packages.*', 'member.transactions.*') || request()->is('ui/member/packages*', 'ui/member/transactions*')">Paket Belajar</x-ui.nav-link>
            <x-ui.nav-link href="{{ route('member.performance') }}" icon="bar-chart-3" :active="request()->routeIs('member.performance') || request()->is('ui/member/performance*')">Performaku</x-ui.nav-link>
            <x-ui.nav-link href="{{ route('member.profile.show') }}" icon="circle-user-round" :active="request()->routeIs('member.profile.*') || request()->is('ui/member/profile*')">Profil</x-ui.nav-link>
            <x-ui.nav-link href="{{ route('member.support.index') }}" icon="life-buoy" :active="request()->routeIs('member.support.*')">Bantuan</x-ui.nav-link>
        </div>
    </nav>

    <div class="border-t border-slate-200 p-4">
        @auth
            <form method="POST" action="{{ route('logout') }}">@csrf <button type="submit" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-red-700 hover:bg-red-50"><i data-lucide="log-out" class="size-5" aria-hidden="true"></i>Keluar</button></form>
        @endauth
        <p class="px-3 text-xs leading-5 text-slate-500">Akses fitur selalu diverifikasi oleh server.</p>
    </div>
</div>
