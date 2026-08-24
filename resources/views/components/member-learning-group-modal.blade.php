<div
    x-data="learningGroupModal({ endpoint: @js(route('api.v1.learning.groups.index')), packageUrl: @js(route('member.packages.index')) })"
    @open-modal.window="if ($event.detail === 'learning-group-picker') open()"
>
    <dialog x-ref="dialog" class="ui-dialog" aria-labelledby="learning-group-picker-title" @close="restoreFocus" @keydown.escape.prevent="$refs.dialog.close()" @click="if ($event.target === $refs.dialog) $refs.dialog.close()">
        <div class="flex max-h-[calc(100dvh-1.5rem)] flex-col">
            <header class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4 text-center sm:px-6">
                <div class="min-w-0 flex-1 pl-11">
                    <h2 id="learning-group-picker-title" class="text-lg font-black text-slate-950">Grup Belajar ArahKarier</h2>
                    <p class="mt-1 text-sm leading-6 text-slate-600">Pilih komunitas gratis atau premium sesuai akses akunmu.</p>
                </div>
                <button type="button" class="grid size-11 shrink-0 place-items-center rounded-xl text-slate-500 hover:bg-slate-100 hover:text-slate-950" aria-label="Tutup dialog" @click="$refs.dialog.close()"><i data-lucide="x" class="size-5"></i></button>
            </header>

            <div class="min-h-0 overflow-y-auto px-5 py-5 sm:px-6">
                <div x-show="loading" class="grid gap-3 sm:grid-cols-3" aria-busy="true">
                    <template x-for="item in [1, 2, 3]" :key="item"><div class="h-48 rounded-2xl border border-slate-200 bg-slate-100 ui-skeleton"></div></template>
                </div>

                <x-ui.error-state x-show="error" x-cloak title="Pilihan grup belum dapat dimuat" description="Coba lagi. Invite link premium tidak pernah dimuat untuk akun tanpa akses.">
                    <x-slot:action><button type="button" class="min-h-11 rounded-xl border border-slate-300 px-4 text-sm font-bold text-slate-700" @click="load()">Muat ulang</button></x-slot:action>
                </x-ui.error-state>

                <div x-show="!loading && !error && groups.length === 0" x-cloak><x-ui.empty-state title="Belum ada grup aktif" description="Pilihan komunitas akan muncul setelah dipublikasikan pengelola." /></div>

                <div x-show="!loading && !error && groups.length > 0" x-cloak class="grid gap-3 sm:grid-cols-3" data-group-modal-list>
                    <template x-for="(group, index) in groups" :key="group.id">
                        <article class="flex min-h-52 flex-col rounded-2xl border border-slate-200 p-4 text-center" :data-access-state="group.access_state">
                            <span class="mx-auto grid size-14 place-items-center rounded-2xl" :class="group.provider === 'telegram' ? 'bg-sky-50 text-sky-600' : (group.access_state === 'locked_subscription' ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-600')">
                                <svg x-show="group.provider === 'telegram'" viewBox="0 0 24 24" class="size-7" fill="currentColor" aria-hidden="true"><path d="M21.5 3.5 18.4 20c-.2 1.2-.9 1.5-1.9.9l-4.7-3.5-2.3 2.2c-.2.3-.5.5-1 .5l.3-4.8 8.8-8c.4-.3-.1-.5-.6-.2L6.1 14 1.5 12.5c-1-.3-1-1 .2-1.5l18-6.9c.8-.3 1.6.2 1.8-.6Z"/></svg>
                                <svg x-show="group.provider !== 'telegram'" viewBox="0 0 24 24" class="size-7" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20.5 11.7a8.5 8.5 0 0 1-12.6 7.5L3 20.5l1.3-4.8a8.5 8.5 0 1 1 16.2-4Z"/><path d="M8.4 8.2c.4 3.1 2.4 5.1 5.5 5.5l1.2-1.2 2 .9c-.2 1.3-1.1 2.1-2.4 2.2-4.1-.1-7.3-3.3-7.4-7.4.1-1.3.9-2.2 2.2-2.4l.9 2-1.2 1.2"/></svg>
                            </span>
                            <h3 class="mt-3 text-sm font-black text-slate-950" x-text="group.name"></h3>
                            <p class="mt-1 flex-1 text-xs leading-5 text-slate-600" x-text="group.summary"></p>
                            <form x-show="group.cta.url" method="POST" :action="group.cta.url" class="mt-3">
                                @csrf
                                <button type="submit" class="min-h-11 w-full rounded-xl bg-brand-700 px-3 py-2 text-sm font-bold text-white hover:bg-brand-800" :data-autofocus="index === 0 ? '' : null" x-text="group.cta.label + ' · ' + group.status_label"></button>
                            </form>
                            <a x-show="!group.cta.url" :href="packageUrl" class="mt-3 inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 px-3 py-2 text-sm font-bold text-slate-700" x-text="group.cta.label"></a>
                        </article>
                    </template>
                </div>
            </div>
        </div>
    </dialog>
</div>
