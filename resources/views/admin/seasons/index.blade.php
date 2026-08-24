@extends('layouts.admin')

@section('title', 'Season')

@section('content')
    <x-ui.page-header eyebrow="Programs" title="Season" description="Kelola konteks program, periode, visibility, dan kebutuhan entitlement."><x-ui.button href="{{ route('admin.seasons.create') }}">Buat season</x-ui.button></x-ui.page-header>

    <div class="space-y-4">
        @forelse ($seasons as $season)
            @php $seasonStatus = data_get($season, 'status'); $seasonStatusValue = $seasonStatus instanceof \BackedEnum ? $seasonStatus->value : (string) $seasonStatus; $seasonStatusLabel = $seasonStatus instanceof \App\Enums\SeasonStatus ? $seasonStatus->label() : ucfirst($seasonStatusValue); @endphp
            <x-ui.card class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"><div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><h2 class="font-bold text-slate-950">{{ data_get($season, 'name') }}</h2><x-ui.status-badge :tone="$seasonStatusValue === 'active' ? 'success' : 'warning'">{{ $seasonStatusLabel }}</x-ui.status-badge>@if (data_get($season, 'is_default'))<x-ui.status-badge tone="neutral">Default</x-ui.status-badge>@endif @if (data_get($season, 'requires_entitlement'))<x-ui.status-badge tone="warning">Entitlement</x-ui.status-badge>@endif</div><p class="mt-1 text-sm text-slate-500">{{ data_get($season, 'code') }} · {{ data_get($season, 'year') }} · urutan {{ data_get($season, 'display_order', 0) }}</p></div><div class="flex flex-wrap gap-2"><x-ui.button href="{{ route('admin.seasons.edit', data_get($season, 'public_id')) }}" variant="secondary">Edit</x-ui.button><form method="POST" action="{{ route('admin.seasons.destroy', data_get($season, 'public_id')) }}">@csrf @method('DELETE')<x-ui.button type="submit" variant="danger" data-confirm-action data-confirm-title="Arsipkan season?" data-confirm-text="Season tidak lagi tampil di selector member." data-confirm-tone="danger">Arsipkan</x-ui.button></form></div></x-ui.card>
        @empty
            <x-ui.empty-state title="Belum ada season" description="Buat season pertama untuk menyediakan konteks program member." />
        @endforelse
    </div>

    @if (method_exists($seasons, 'links'))<div class="mt-6">{{ $seasons->links() }}</div>@endif
@endsection
