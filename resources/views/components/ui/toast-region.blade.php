<div
    x-data="{
        items: [],
        push(detail) {
            const id = `${Date.now()}-${Math.random()}`;
            const item = { id, type: detail.type ?? 'info', message: detail.message ?? 'Informasi diperbarui.' };
            this.items.push(item);
            window.setTimeout(() => this.remove(id), item.type === 'error' ? 7000 : 4000);
        },
        remove(id) {
            this.items = this.items.filter((item) => item.id !== id);
        },
    }"
    @if (session('toast_message')) x-init="push({ type: @js(session('toast_type', 'info')), message: @js(session('toast_message')) })" @endif
    @app:toast.window="push($event.detail)"
    class="pointer-events-none fixed inset-x-3 top-3 z-[100] flex flex-col items-end gap-2 sm:inset-x-auto sm:right-5 sm:top-5 sm:w-96"
    aria-live="polite"
    aria-atomic="false"
>
    <template x-for="item in items" :key="item.id">
        <div
            class="pointer-events-auto flex w-full items-start gap-3 rounded-2xl border bg-white p-4 shadow-xl"
            :class="{
                'border-emerald-200': item.type === 'success',
                'border-sky-200': item.type === 'info',
                'border-amber-200': item.type === 'warning',
                'border-red-200': item.type === 'error',
            }"
            x-transition.opacity.duration.150ms
            role="status"
        >
            <span
                class="mt-0.5 size-2.5 shrink-0 rounded-full"
                :class="{
                    'bg-emerald-500': item.type === 'success',
                    'bg-sky-500': item.type === 'info',
                    'bg-amber-500': item.type === 'warning',
                    'bg-red-500': item.type === 'error',
                }"
                aria-hidden="true"
            ></span>
            <p class="min-w-0 flex-1 text-sm font-medium leading-6 text-slate-800" x-text="item.message"></p>
            <button type="button" class="grid size-8 shrink-0 place-items-center rounded-lg text-slate-500 hover:bg-slate-100" @click="remove(item.id)" aria-label="Tutup notifikasi">
                <i data-lucide="x" class="size-4"></i>
            </button>
        </div>
    </template>
</div>
