@props(['name', 'title', 'description' => null])

<div
    x-data="{
        opener: null,
        show() {
            this.opener = document.activeElement;
            this.$refs.dialog.showModal();
            this.$nextTick(() => this.$refs.dialog.querySelector('[data-autofocus]')?.focus());
        },
        restoreFocus() {
            this.opener?.focus();
        },
    }"
    @open-modal.window="if ($event.detail === '{{ $name }}') show()"
>
    @isset($trigger)
        <span @click="show">{{ $trigger }}</span>
    @endisset

    <dialog
        id="{{ $name }}"
        x-ref="dialog"
        class="ui-dialog"
        @close="restoreFocus"
        @keydown.escape.prevent="$refs.dialog.close()"
        aria-labelledby="{{ $name }}-title"
        @click="if ($event.target === $refs.dialog) $refs.dialog.close()"
    >
        <div class="flex max-h-[calc(100dvh-1.5rem)] flex-col">
            <header class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4 sm:px-6">
                <div>
                    <h2 id="{{ $name }}-title" class="text-lg font-bold text-slate-950">{{ $title }}</h2>
                    @if ($description)
                        <p class="mt-1 text-sm leading-6 text-slate-600">{{ $description }}</p>
                    @endif
                </div>
                <button
                    type="button"
                    class="grid size-11 shrink-0 place-items-center rounded-xl text-slate-500 transition hover:bg-slate-100 hover:text-slate-950 motion-reduce:transition-none"
                    aria-label="Tutup dialog"
                    @click="$refs.dialog.close()"
                >
                    <i data-lucide="x" class="size-5"></i>
                </button>
            </header>

            <div class="min-h-0 overflow-y-auto px-5 py-5 sm:px-6">
                {{ $slot }}
            </div>

            @isset($footer)
                <footer class="sticky bottom-0 flex flex-col-reverse gap-2 border-t border-slate-200 bg-white px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                    {{ $footer }}
                </footer>
            @endisset
        </div>
    </dialog>
</div>
