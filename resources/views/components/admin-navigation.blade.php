@props(['previewRole' => null])

@php
    $role = $previewRole instanceof \App\Enums\RoleName ? $previewRole : null;
    if ($role === null && auth()->guest() && app()->environment(['local', 'testing']) && request()->routeIs('ui.preview.admin*')) {
        $role = \App\Enums\RoleName::Superadmin;
    }
    $navigation = app(\App\Support\Rbac\BackofficeNavigation::class)->for(auth()->user(), $role);
@endphp

<div class="flex h-full flex-col bg-slate-950 text-white">
    <div class="border-b border-white/10 px-5 py-5">
        <x-brand-mark href="{{ url('/') }}" tone="inverse" />
        <p class="mt-5 text-xs font-semibold uppercase tracking-[0.16em] text-brand-300">{{ $navigation['role'] }} workspace</p>
        <p class="mt-1 text-sm text-slate-300">Menu mengikuti permission aktif</p>
    </div>

    <nav class="ui-hover-scrollbar flex-1 space-y-6 overflow-y-auto px-4 py-5" aria-label="Navigasi backoffice" tabindex="0">
        @foreach ($navigation['sections'] as $section)
            <div class="space-y-1">
                @if ($section['label'])
                    <p class="px-3 pb-1 text-xs font-bold uppercase tracking-[0.14em] text-slate-500">{{ $section['label'] }}</p>
                @endif
                @foreach ($section['items'] as $item)
                    <x-ui.nav-link
                        :href="$item['href']"
                        :icon="$item['icon']"
                        :active="$item['active']"
                        tone="inverse"
                    >
                        {{ $item['label'] }}
                    </x-ui.nav-link>
                @endforeach
            </div>
        @endforeach
    </nav>

    <div class="border-t border-white/10 p-4">
        <div class="rounded-xl bg-white/5 p-3">
            <p class="truncate text-sm font-semibold">{{ auth()->user()?->name ?? $navigation['role'].' Preview' }}</p>
            <p class="mt-1 text-xs text-slate-400">{{ $navigation['role'] }}</p>
        </div>
    </div>
</div>
