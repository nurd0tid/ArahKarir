@props(['user', 'avatarUrl', 'xp', 'accessTier' => 'free'])

<x-ui.card {{ $attributes->merge(['class' => 'overflow-hidden']) }} data-xp-avatar-widget data-access-tier="{{ $accessTier }}">
    <div class="flex items-start justify-between gap-3">
        <div><p class="text-xs font-bold uppercase tracking-[.16em] text-brand-700">Avatar Pejuang</p><h2 class="mt-1 text-lg font-black text-slate-950">Level {{ $xp->level }} · {{ $xp->label }}</h2></div>
        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $accessTier === 'paid' ? 'bg-brand-50 text-brand-800' : 'bg-slate-100 text-slate-700' }}">{{ $accessTier === 'paid' ? 'Paket aktif' : 'Free Member' }}</span>
    </div>

    <div class="mt-5 grid grid-cols-[5.5rem_minmax(0,1fr)] items-center gap-4">
        <div class="relative"><div class="absolute -inset-1 rounded-3xl bg-gradient-to-br from-amber-300 to-brand-600 opacity-70 blur-[2px]"></div><img src="{{ $avatarUrl }}" alt="Avatar level {{ $xp->level }} {{ $user->name }}" class="relative size-[5.5rem] rounded-3xl bg-white object-cover ring-4 ring-white"></div>
        <div class="min-w-0"><p class="truncate font-bold text-slate-950">{{ $user->name }}</p><p class="mt-1 text-sm text-slate-500">{{ number_format($xp->xp, 0, ',', '.') }} XP terkumpul</p>@if ($accessTier === 'paid')<p class="mt-2 text-xs font-semibold text-brand-700">Skin progres aktif bersama paketmu.</p>@else<p class="mt-2 text-xs leading-5 text-slate-500">XP tetap bertambah dari aktivitas gratis yang valid.</p>@endif</div>
    </div>

    <div class="mt-5" role="group" aria-label="Progres menuju level berikutnya">
        <div class="flex items-center justify-between gap-3 text-xs font-bold text-slate-600"><span>Level {{ $xp->level }}</span><span>@if ($xp->nextLevelAt){{ $xp->remainingXp }} XP lagi @else Level maksimum @endif</span></div>
        <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $xp->progressPercent }}" aria-label="{{ $xp->progressPercent }} persen menuju level berikutnya"><span class="block h-full rounded-full bg-gradient-to-r from-brand-600 to-amber-400" style="width: {{ $xp->progressPercent }}%"></span></div>
    </div>

    <div class="mt-5 flex flex-col gap-2 sm:flex-row">
        <a href="{{ route('member.profile.show') }}" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl border border-slate-300 px-4 text-sm font-bold text-slate-700">Edit profil</a>
        @if ($accessTier === 'free')
            <a href="{{ route('member.packages.index') }}" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl bg-brand-700 px-4 text-sm font-bold text-white">Lihat paket</a>
        @endif
    </div>
</x-ui.card>
