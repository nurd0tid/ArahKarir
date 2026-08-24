@props([
    'name',
    'action',
    'activeCount' => 0,
    'clearHref' => null,
    'submitLabel' => 'Terapkan filter',
])

<div
    x-data="{
        opener: null,
        open() {
            this.opener = document.activeElement;
            this.$refs.dialog.showModal();
        },
        restore() {
            this.opener?.focus();
        },
    }"
>
    <div class="flex items-center justify-between gap-3 border-b border-slate-200 p-4 lg:hidden">
        <p class="text-sm text-slate-600">{{ $activeCount > 0 ? $activeCount.' filter aktif' : 'Semua data' }}</p>
        <x-ui.button type="button" variant="secondary" @click="open" :aria-controls="$name.'-sheet'">
            <i data-lucide="list-filter" class="size-4" aria-hidden="true"></i>
            Filter & pencarian
        </x-ui.button>
    </div>

    <form method="GET" action="{{ $action }}" class="hidden gap-4 border-b border-slate-200 p-5 lg:grid lg:grid-cols-[repeat(2,minmax(0,1fr))_auto] lg:items-end" data-admin-filter-form>
        {{ $slot }}
        <div class="flex flex-wrap gap-2">
            <x-ui.button type="submit">{{ $submitLabel }}</x-ui.button>
            @if ($clearHref && $activeCount > 0)<x-ui.button :href="$clearHref" variant="secondary">Bersihkan</x-ui.button>@endif
        </div>
    </form>

    <dialog
        id="{{ $name }}-sheet"
        x-ref="dialog"
        class="fixed inset-x-0 bottom-0 top-auto m-0 max-h-[85dvh] w-full max-w-none overflow-hidden rounded-t-3xl border-0 bg-white p-0 shadow-2xl lg:hidden"
        aria-labelledby="{{ $name }}-title"
        @close="restore"
        @keydown.escape.prevent="$refs.dialog.close()"
        @click="if ($event.target === $refs.dialog) $refs.dialog.close()"
    >
        <form method="GET" action="{{ $action }}" class="flex max-h-[85dvh] flex-col" data-admin-filter-form>
            <header class="flex items-center justify-between gap-4 border-b border-slate-200 px-5 py-4">
                <div><h2 id="{{ $name }}-title" class="font-bold text-slate-950">Filter & pencarian</h2><p class="mt-1 text-xs text-slate-500">State disimpan pada URL agar dapat dibagikan.</p></div>
                <button type="button" class="grid size-11 shrink-0 place-items-center rounded-xl text-slate-600 hover:bg-slate-100" aria-label="Tutup filter" @click="$refs.dialog.close()"><i data-lucide="x" class="size-5"></i></button>
            </header>
            <div class="grid min-h-0 flex-1 gap-4 overflow-y-auto p-5">{{ $slot }}</div>
            <footer class="flex flex-col-reverse gap-2 border-t border-slate-200 bg-white p-5 sm:flex-row sm:justify-end">
                @if ($clearHref && $activeCount > 0)<x-ui.button :href="$clearHref" variant="secondary">Bersihkan</x-ui.button>@endif
                <x-ui.button type="submit">{{ $submitLabel }}</x-ui.button>
            </footer>
        </form>
    </dialog>
</div>
