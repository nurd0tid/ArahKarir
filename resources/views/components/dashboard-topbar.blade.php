@props(['title', 'navigationId', 'context' => 'Backoffice'])

@php
    $topbarUser = auth()->user();
    $topbarProfile = $topbarUser?->memberProfile;
    $topbarAvatarUrl = $topbarProfile === null ? null : app(\App\Services\Media\ProfileAvatarUrlResolver::class)->resolve($topbarProfile);
@endphp

<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
    <div class="flex min-h-18 items-center gap-3 px-4 sm:px-6 lg:px-8">
        <button
            type="button"
            class="grid size-11 shrink-0 place-items-center rounded-xl border border-slate-200 text-slate-700 xl:hidden"
            aria-label="Buka navigasi"
            aria-controls="{{ $navigationId }}"
            onclick="document.getElementById('{{ $navigationId }}').showModal()"
        >
            <i data-lucide="menu" class="size-5"></i>
        </button>
        <div class="min-w-0 flex-1">
            <nav aria-label="Breadcrumb" class="flex items-center gap-1 text-xs font-semibold text-brand-700"><span>{{ $context }}</span><span aria-hidden="true">/</span><span class="truncate text-slate-500">{{ $title }}</span></nav>
            <p class="truncate font-bold text-slate-950">{{ $title }}</p>
        </div>
        <details class="group relative">
            <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-xl px-2 text-slate-700 hover:bg-slate-100" aria-label="Buka menu akun">
                @if ($topbarAvatarUrl)
                    <img src="{{ $topbarAvatarUrl }}" alt="" class="size-8 rounded-full bg-brand-50 object-contain ring-1 ring-brand-200">
                @else
                    <i data-lucide="circle-user-round" class="size-6"></i>
                @endif
                <span class="hidden max-w-36 truncate text-sm font-semibold sm:block">{{ auth()->user()?->name ?? 'Preview' }}</span>
                <i data-lucide="chevron-down" class="hidden size-4 transition group-open:rotate-180 sm:block" aria-hidden="true"></i>
            </summary>
            <div class="absolute right-0 top-[calc(100%+0.5rem)] w-64 rounded-2xl border border-slate-200 bg-white p-3 shadow-xl">
                <p class="truncate text-sm font-bold text-slate-950">{{ auth()->user()?->name ?? $context.' Preview' }}</p>
                <p class="mt-1 truncate text-xs text-slate-500">{{ auth()->user()?->email ?? 'preview@career.test' }}</p>
                @auth
                    <form method="POST" action="{{ route('logout') }}" class="mt-3 border-t border-slate-200 pt-3">@csrf<x-ui.button type="submit" variant="ghost" class="w-full justify-start"><i data-lucide="log-out" class="size-4"></i>Keluar</x-ui.button></form>
                @endauth
            </div>
        </details>
    </div>
</header>
