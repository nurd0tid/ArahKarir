@props(['seasons' => [], 'activeSeason' => null, 'loading' => false])

<x-ui.modal name="season-selector" title="Pilih Season" description="Pindah konteks program tanpa mengubah hak akses paketmu.">
    @if ($loading)
        <div class="space-y-3" aria-busy="true" aria-label="Memuat daftar season"><x-ui.skeleton class="h-20 rounded-2xl" /><x-ui.skeleton class="h-20 rounded-2xl" /></div>
    @else
    <div class="space-y-3">
        @forelse ($seasons as $option)
            <form method="POST" action="{{ route('member.seasons.activate', $option->publicId) }}" data-loading-form>
                @csrf
                <button type="submit" data-loading-button @disabled($option->active) class="group flex min-h-20 w-full items-center gap-4 rounded-2xl border p-4 text-left transition motion-reduce:transition-none {{ $option->active ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-200 bg-white text-slate-800 hover:border-brand-300 hover:bg-brand-50' }} disabled:cursor-default">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl {{ $option->active ? 'bg-white/15' : 'bg-brand-50 text-brand-800' }}"><i data-lucide="book-open" class="size-5 transition-transform motion-safe:group-hover:-translate-y-0.5"></i></span>
                    <span class="min-w-0 flex-1"><span class="flex flex-wrap items-center gap-2"><strong>{{ $option->name }}</strong><x-ui.status-badge :tone="$option->active ? 'neutral' : ($option->status === 'archived' ? 'warning' : 'success')">{{ $option->statusLabel }}</x-ui.status-badge>@if ($option->premiumOnly)<x-ui.status-badge tone="warning">Premium</x-ui.status-badge>@endif</span>@if ($option->period)<span class="mt-1 block text-xs {{ $option->active ? 'text-brand-100' : 'text-slate-500' }}">Periode {{ $option->period }}</span>@endif</span>
                    @if ($option->active)<i data-lucide="check" class="size-5 shrink-0"></i>@elseif (! $option->allowed)<i data-lucide="lock-keyhole" class="size-5 shrink-0 text-amber-600"></i>@else<i data-lucide="chevron-right" class="size-5 shrink-0"></i>@endif
                </button>
            </form>
        @empty
            <x-ui.empty-state title="Belum ada season tersedia" description="Season yang dapat dipilih akan muncul di sini." />
        @endforelse
    </div>
    @endif
    <p class="mt-4 text-xs leading-5 text-slate-500">Season historis dapat memerlukan paket tersendiri. Server selalu memeriksa hak akses sebelum memindahkan konteks.</p>
</x-ui.modal>
