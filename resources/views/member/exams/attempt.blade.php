@extends('layouts.exam')
@section('title', data_get($attemptData, 'exam.title', 'Mengerjakan Tryout'))
@section('content')
@php
    $examConfig = [
        'initial' => $attemptData,
        'preview' => $previewMode ?? false,
        'loadingPreview' => $loadingPreview ?? false,
        'errorPreview' => $errorPreview ?? false,
        'endpoints' => $endpoints ?? [],
    ];
@endphp

<section class="mx-auto max-w-[90rem]" data-attempt-shell x-data="examAttempt(@js($examConfig))" x-init="init()" @online.window="online = true; syncLabel = 'Terhubung'" @offline.window="online = false; syncLabel = 'Offline — jawaban belum terkirim'">
    <div x-show="loading" data-exam-skeleton aria-busy="true" aria-label="Memuat attempt" class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_18rem]">
        <div class="space-y-4">
            <div class="ui-card p-5"><span class="ui-skeleton block h-6 w-2/5 rounded-lg"></span><span class="ui-skeleton mt-3 block h-4 w-1/4 rounded"></span></div>
            <div class="ui-card min-h-[32rem] p-5 sm:p-7"><span class="ui-skeleton block h-5 w-36 rounded"></span><span class="ui-skeleton mt-6 block h-5 w-full rounded"></span><span class="ui-skeleton mt-3 block h-5 w-5/6 rounded"></span><div class="mt-8 grid gap-3 sm:grid-cols-2"><span class="ui-skeleton h-14 rounded-xl"></span><span class="ui-skeleton h-14 rounded-xl"></span><span class="ui-skeleton h-14 rounded-xl"></span><span class="ui-skeleton h-14 rounded-xl"></span></div></div>
        </div>
        <div class="space-y-4"><div class="ui-card p-4"><span class="ui-skeleton block h-20 rounded-xl"></span></div><div class="ui-card p-4"><span class="ui-skeleton block h-5 w-28 rounded"></span><div class="mt-4 grid grid-cols-5 gap-2">@for($i=0;$i<10;$i++)<span class="ui-skeleton aspect-square rounded-lg"></span>@endfor</div></div></div>
    </div>

    <div x-show="! loading && error" x-cloak data-exam-error class="mx-auto max-w-2xl rounded-3xl border border-red-200 bg-white p-6 text-center shadow-sm sm:p-10" role="alert">
        <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-red-50 text-2xl text-red-700">!</span>
        <h1 class="mt-5 text-2xl font-black text-slate-950">Attempt belum dapat dimuat</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Jawaban lokal tidak ditandai tersimpan. Periksa koneksi lalu coba sinkronkan kembali.</p>
        <div class="mt-6 flex flex-col justify-center gap-3 sm:flex-row"><button type="button" class="min-h-11 rounded-xl bg-brand-700 px-5 font-bold text-white" @click="bootstrap()">Coba lagi</button><a href="{{ route('member.exams.index') }}" class="min-h-11 content-center rounded-xl border border-slate-300 px-5 font-bold text-slate-700">Kembali</a></div>
    </div>

    <div x-show="! loading && ! error && data" x-cloak>
        <section x-show="data?.mode === 'completion'" data-subtest-completion class="mx-auto max-w-4xl py-4 sm:py-8">
            <div class="ui-card overflow-hidden">
                <div class="bg-brand-800 px-5 py-8 text-center text-white sm:px-8 sm:py-10">
                    <span class="mx-auto grid size-16 place-items-center rounded-full bg-white/15 text-3xl" aria-hidden="true">✓</span>
                    <p class="mt-5 text-xs font-bold uppercase tracking-[.2em] text-brand-100" x-text="data?.next_subtest ? 'Subtest selesai' : 'Tryout selesai'"></p>
                    <h1 class="mt-2 text-2xl font-black sm:text-4xl" x-text="data?.exam?.title"></h1>
                    <p class="mx-auto mt-3 max-w-2xl text-sm leading-6 text-brand-50" x-text="data?.next_subtest ? 'Jawaban subtest sudah difinalisasi. Kamu dapat beristirahat sebelum memulai subtest berikutnya.' : 'Seluruh subtest telah difinalisasi dan tidak dapat diubah lagi.'"></p>
                </div>

                <div class="p-4 sm:p-8">
                    <div x-show="data?.result" class="mb-6 grid gap-3 sm:grid-cols-3" data-visible-result>
                        <div class="rounded-2xl bg-brand-50 p-4 text-center"><p class="text-xs font-bold uppercase tracking-wider text-brand-700">Nilai</p><strong class="mt-1 block text-3xl text-brand-900" x-text="Number(data?.result?.normalized_score ?? 0).toFixed(1)"></strong></div>
                        <div class="rounded-2xl bg-slate-50 p-4 text-center"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Benar</p><strong class="mt-1 block text-3xl text-slate-950" x-text="data?.result?.correct_count"></strong></div>
                        <div class="rounded-2xl bg-slate-50 p-4 text-center"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Belum dijawab</p><strong class="mt-1 block text-3xl text-slate-950" x-text="data?.result?.unanswered_count"></strong></div>
                    </div>
                    <div x-show="! data?.result" class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-900" data-result-hidden>Nilai belum ditampilkan sesuai kebijakan tryout. Progres penyelesaian tetap tersimpan.</div>

                    <h2 class="text-lg font-black text-slate-950">Progres subtest</h2>
                    <div class="mt-4 space-y-3">
                        <template x-for="subtest in data?.subtests ?? []" :key="subtest.id">
                            <article class="flex flex-col gap-3 rounded-2xl border border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
                                <div><p class="font-black text-slate-900"><span x-text="subtest.display_order"></span>. <span x-text="subtest.title"></span></p><p class="mt-1 text-xs text-slate-500"><span x-text="subtest.answered_count"></span>/<span x-text="subtest.question_count"></span> dijawab · <span x-text="subtestStatusLabel(subtest)"></span></p></div>
                                <div x-show="subtest.result" class="text-left sm:text-right"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Nilai subtest</p><strong class="text-xl text-brand-800" x-text="Number(subtest?.result?.normalized_score ?? 0).toFixed(1)"></strong></div>
                            </article>
                        </template>
                    </div>

                    <div class="mt-7 flex flex-col gap-3 sm:flex-row sm:justify-end">
                        <a href="{{ route('member.exams.index') }}" class="min-h-11 content-center rounded-xl border border-slate-300 px-5 text-center font-bold text-slate-700">Kembali ke daftar</a>
                        <button x-show="data?.next_subtest" type="button" class="min-h-11 rounded-xl bg-brand-700 px-5 font-bold text-white disabled:opacity-60" :disabled="startingSubtest" @click="startNextSubtest()"><span x-text="startingSubtest ? 'Memulai…' : 'Mulai '+(data?.next_subtest?.title ?? 'subtest berikutnya')"></span></button>
                    </div>
                </div>
            </div>
        </section>

        <div x-show="data?.mode === 'active'">
        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_18rem]">
            <div class="min-w-0 space-y-4">
                <header class="ui-card p-4 sm:p-5" data-exam-meta>
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0"><p class="text-xs font-bold uppercase tracking-[.16em] text-brand-700" x-text="data?.subtest?.title"></p><h1 class="mt-1 truncate text-xl font-black text-slate-950 sm:text-2xl" x-text="data?.exam?.title"></h1><p class="mt-2 text-xs text-slate-500">Dimulai <time x-text="formatTime(data?.started_at)"></time> · Attempt <span x-text="data?.attempt_no"></span></p></div>
                        <div class="flex items-center gap-2 rounded-full px-3 py-2 text-xs font-bold" :class="online ? 'bg-brand-50 text-brand-800' : 'bg-amber-50 text-amber-800'" data-sync-state><span class="size-2 rounded-full" :class="online ? 'bg-brand-500' : 'bg-amber-500'"></span><span x-text="syncLabel"></span></div>
                    </div>
                </header>

                <div class="sticky top-2 z-20 rounded-2xl bg-brand-800 p-3 text-white shadow-lg lg:hidden" data-mobile-timer>
                    <div class="flex items-center justify-between gap-3"><span class="text-xs font-bold uppercase tracking-wider text-brand-100">Sisa waktu</span><strong class="font-mono text-xl tabular-nums" x-text="clock"></strong></div>
                </div>

                <article class="ui-card relative min-h-[28rem] overflow-hidden p-4 sm:p-7" data-question-card data-exam-protected>
                    <span class="pointer-events-none absolute right-4 top-16 select-none text-[0.65rem] font-bold uppercase tracking-[0.18em] text-slate-300" aria-hidden="true" data-attempt-watermark>Attempt <span x-text="data?.attempt_id"></span></span>
                    <template x-if="currentItem">
                        <div>
                            <div class="flex items-center justify-between gap-3 border-b border-slate-200 pb-4"><p class="text-sm font-bold text-brand-700">Soal <span x-text="currentItem.position"></span> dari <span x-text="data.subtest.question_count"></span></p><span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600" x-text="questionTypeLabel"></span></div>
                            <div class="article-copy mt-6 text-base leading-7 sm:text-lg" x-html="currentItem.question.stem_html"></div>

                            <div x-show="currentItem?.question?.renderer_metadata?.figure_kind" class="group mt-6 overflow-hidden rounded-2xl border border-brand-100 bg-gradient-to-br from-brand-50 to-white p-4 sm:p-6" data-question-figure role="img" :aria-label="currentItem?.question?.renderer_metadata?.alt ?? 'Ilustrasi soal'">
                                <svg x-show="currentItem?.question?.renderer_metadata?.figure_kind === 'shape_sequence'" viewBox="0 0 520 140" class="mx-auto h-auto max-h-40 w-full" aria-hidden="true">
                                    <g class="origin-center transition-transform duration-300 motion-safe:group-hover:scale-[1.03] motion-reduce:transition-none">
                                        <circle cx="70" cy="70" r="34" fill="#d1fae5" stroke="#047857" stroke-width="6" />
                                        <path d="M190 36h68v68h-68z" fill="#fef3c7" stroke="#b45309" stroke-width="6" />
                                        <circle cx="375" cy="70" r="34" fill="#d1fae5" stroke="#047857" stroke-width="6" />
                                        <path d="M115 70h52M282 70h48" stroke="#94a3b8" stroke-width="5" stroke-linecap="round" stroke-dasharray="8 10" />
                                        <text x="475" y="86" text-anchor="middle" fill="#0f172a" font-size="52" font-weight="800">?</text>
                                    </g>
                                </svg>
                                <svg x-show="currentItem?.question?.renderer_metadata?.figure_kind === 'symbol_key'" viewBox="0 0 600 160" class="mx-auto h-auto max-h-44 w-full" aria-hidden="true">
                                    <g class="origin-center transition-transform duration-300 motion-safe:group-hover:-translate-y-1 motion-reduce:transition-none">
                                        <path d="M92 35 137 118H47Z" fill="#fef3c7" stroke="#b45309" stroke-width="6" />
                                        <text x="92" y="148" text-anchor="middle" fill="#0f172a" font-size="24" font-weight="800" x-text="currentItem?.question?.renderer_metadata?.symbols?.[0]?.value ?? '2'"></text>
                                        <circle cx="300" cy="78" r="43" fill="#d1fae5" stroke="#047857" stroke-width="6" />
                                        <text x="300" y="148" text-anchor="middle" fill="#0f172a" font-size="24" font-weight="800" x-text="currentItem?.question?.renderer_metadata?.symbols?.[1]?.value ?? '5'"></text>
                                        <path d="M468 35h86v86h-86z" fill="#dbeafe" stroke="#1d4ed8" stroke-width="6" />
                                        <text x="511" y="148" text-anchor="middle" fill="#0f172a" font-size="24" font-weight="800" x-text="currentItem?.question?.renderer_metadata?.symbols?.[2]?.value ?? '7'"></text>
                                    </g>
                                </svg>
                                <p class="mt-2 text-center text-xs font-semibold text-slate-500" x-text="currentItem?.question?.renderer_metadata?.alt"></p>
                            </div>

                            <fieldset x-show="hasOptions" class="mt-7 space-y-3" :disabled="saving || expired">
                                <legend class="sr-only">Pilih jawaban</legend>
                                <template x-for="option in currentItem?.question?.options ?? []" :key="option.id">
                                    <label class="flex min-h-14 cursor-pointer items-center gap-3 rounded-2xl border border-slate-200 p-3 transition hover:border-brand-300 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 has-[:checked]:ring-2 has-[:checked]:ring-brand-100 motion-reduce:transition-none">
                                        <input :type="isMultiple ? 'checkbox' : 'radio'" :name="'answer-'+currentItem.item_id" :value="option.id" :checked="optionSelected(option.id)" @change="selectOption(option.id, $event.target.checked)" class="size-5 shrink-0 accent-emerald-700">
                                        <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-slate-100 text-sm font-black text-slate-700" x-text="option.key"></span>
                                        <span class="article-copy min-w-0 text-sm sm:text-base" x-html="option.body_html"></span>
                                    </label>
                                </template>
                            </fieldset>

                            <div x-show="isNumeric" class="mt-7 max-w-lg">
                                <label class="text-sm font-bold text-slate-800" :for="'numeric-'+currentItem?.item_id">Jawaban kamu</label>
                                <input :id="'numeric-'+currentItem?.item_id" type="text" inputmode="decimal" autocomplete="off" x-model="answerDraft" @keydown.enter.prevent="saveAndNext()" :disabled="saving || expired" class="mt-2 min-h-14 w-full rounded-2xl border border-slate-300 px-4 text-lg font-bold focus:border-brand-600" placeholder="Ketik angka">
                                <p class="mt-2 text-xs text-slate-500">Tekan Enter untuk simpan; berpindah hanya setelah server mengonfirmasi.</p>
                            </div>

                            <div x-show="isTriState" class="mt-7 grid gap-3 sm:grid-cols-3">
                                <template x-for="choice in triStateChoices" :key="choice.value"><label class="flex min-h-14 cursor-pointer items-center gap-3 rounded-2xl border border-slate-200 p-3 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50"><input type="radio" :name="'answer-'+currentItem.item_id" :value="choice.value" x-model="answerDraft" @change="saveCurrent()" class="size-5 accent-emerald-700"><span class="font-semibold" x-text="choice.label"></span></label></template>
                            </div>

                            <div class="mt-6 flex min-h-7 items-center gap-2 text-sm font-semibold" aria-live="polite" data-save-state><span class="size-2.5 rounded-full" :class="saveTone"></span><span x-text="saveLabel"></span></div>
                        </div>
                    </template>
                </article>
            </div>

            <aside class="hidden space-y-4 lg:block" aria-label="Status ujian">
                <div class="ui-card sticky top-4 p-4">
                    <div class="rounded-2xl bg-brand-800 px-4 py-5 text-center text-white"><p class="text-xs font-bold uppercase tracking-[.18em] text-brand-100">Sisa waktu</p><strong class="mt-2 block font-mono text-3xl tabular-nums" x-text="clock"></strong></div>
                    <div class="mt-5 flex items-center justify-between"><h2 class="font-black text-slate-950">Daftar soal</h2><span class="text-xs font-bold text-slate-500"><span x-text="data?.subtest?.answered_count"></span>/<span x-text="data?.subtest?.question_count"></span></span></div>
                    <div class="mt-4 grid grid-cols-5 gap-2" data-question-navigator><template x-for="item in data?.navigator ?? []" :key="item.item_id"><button type="button" class="aspect-square rounded-xl border text-sm font-bold transition motion-reduce:transition-none" :class="navigatorClass(item)" :disabled="! item.accessible || navigating" @click="moveTo(item)" :aria-label="'Buka soal '+item.position" :aria-current="item.current ? 'step' : null" x-text="item.position"></button></template></div>
                    <div class="mt-4 space-y-2 text-xs text-slate-600"><p class="flex items-center gap-2"><span class="size-3 rounded-full bg-brand-600"></span>Dijawab</p><p class="flex items-center gap-2"><span class="size-3 rounded-full border-2 border-brand-700 bg-white"></span>Saat ini</p><p class="flex items-center gap-2"><span class="size-3 rounded-full bg-slate-200"></span>Belum dapat dibuka</p></div>
                </div>
            </aside>
        </div>

        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 p-3 shadow-[0_-12px_35px_-25px_rgb(15_23_42/.7)] backdrop-blur lg:p-4" data-exam-actions>
            <div class="mx-auto grid max-w-[90rem] grid-cols-4 items-stretch gap-2 sm:flex sm:items-center sm:justify-between">
                <button type="button" class="inline-flex min-h-11 min-w-0 items-center justify-center rounded-xl border border-red-200 bg-red-50 px-1 text-xs font-bold text-red-700 disabled:opacity-60 sm:px-3 sm:text-sm" :disabled="reportSubmitting || currentReported" @click="openReport()"><span x-text="currentReported ? 'Dilaporkan' : 'Laporkan'"></span></button>
                <button x-ref="finishTrigger" type="button" class="inline-flex min-h-11 min-w-0 items-center justify-center rounded-xl border border-red-300 px-1 text-xs font-bold leading-tight text-red-700 disabled:opacity-60 sm:px-3 sm:text-sm" :disabled="finishing" @click="openFinish()">Akhiri Subtest</button>
                <button type="button" class="inline-flex min-h-11 min-w-0 items-center justify-center rounded-xl border border-slate-300 px-1 text-xs font-bold text-slate-700 sm:px-3 sm:text-sm lg:hidden" onclick="document.getElementById('exam-navigator').showModal()">Soal <span class="ml-1" x-text="data?.subtest?.current_position"></span>/<span x-text="data?.subtest?.question_count"></span></button>
                <button type="button" class="hidden min-h-11 rounded-xl border border-slate-300 px-4 text-sm font-bold text-slate-700 disabled:opacity-50 sm:inline-flex sm:items-center" :disabled="! data?.subtest?.can_previous || navigating" @click="previous()">Sebelumnya</button>
                <button type="button" class="inline-flex min-h-11 min-w-0 items-center justify-center rounded-xl bg-brand-700 px-1 text-xs font-bold text-white disabled:cursor-not-allowed disabled:opacity-50 sm:ml-auto sm:px-5 sm:text-sm" :disabled="saving || navigating || expired" @click="saveAndNext()"><span x-show="!saving && !navigating">Selanjutnya</span><span x-show="saving || navigating">Menyimpan…</span></button>
            </div>
        </div>

        <dialog id="exam-navigator" class="m-auto w-[min(28rem,calc(100vw-1.5rem))] rounded-3xl border-0 bg-white p-0 shadow-2xl" aria-labelledby="exam-navigator-title" onkeydown="if (event.key === 'Escape') { event.preventDefault(); this.close(); }">
            <div class="flex items-center justify-between border-b border-slate-200 p-4"><h2 id="exam-navigator-title" class="text-lg font-black">Daftar soal</h2><button type="button" class="grid size-11 place-items-center rounded-xl bg-slate-100 font-bold" onclick="this.closest('dialog').close()" aria-label="Tutup daftar soal">×</button></div>
            <div class="grid max-h-[60dvh] grid-cols-5 gap-3 overflow-y-auto p-5"><template x-for="item in data?.navigator ?? []" :key="item.item_id"><button type="button" class="aspect-square rounded-xl border text-sm font-bold" :class="navigatorClass(item)" :disabled="! item.accessible || navigating" @click="moveTo(item); document.getElementById('exam-navigator').close()" x-text="item.position"></button></template></div>
        </dialog>

        <dialog x-ref="reportDialog" class="m-auto w-[min(32rem,calc(100vw-1.5rem))] rounded-3xl border-0 bg-white p-0 shadow-2xl" aria-labelledby="question-report-title" onkeydown="if (event.key === 'Escape') { event.preventDefault(); this.close(); }" data-question-report-modal>
            <form class="p-5 sm:p-6" @submit.prevent="submitReport()">
                <div class="text-center"><span class="mx-auto grid size-12 place-items-center rounded-2xl bg-red-50 font-black text-red-700">!</span><h2 id="question-report-title" class="mt-4 text-2xl font-black text-slate-950">Laporkan Soal</h2></div>
                <label class="mt-6 block"><span class="text-sm font-bold text-slate-800">Mengapa kamu melaporkan soal ini?</span><textarea x-ref="reportReason" x-model="reportReason" required minlength="10" maxlength="1000" rows="5" placeholder="Tulis alasan..." class="mt-2 min-h-32 w-full resize-y rounded-2xl border border-slate-300 p-4 text-base focus:border-brand-600" :disabled="reportSubmitting"></textarea></label>
                <p x-show="reportError" x-cloak class="mt-2 text-sm font-semibold text-red-700" role="alert" x-text="reportError"></p>
                <p class="mt-2 text-xs leading-5 text-slate-500">Timer tetap berjalan. Sistem mengambil konteks soal aktif secara otomatis.</p>
                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end"><button type="button" class="min-h-11 rounded-xl border border-slate-300 px-5 font-bold text-slate-700" @click="$refs.reportDialog.close()" :disabled="reportSubmitting">Batal</button><button type="submit" class="min-h-11 rounded-xl bg-brand-700 px-5 font-bold text-white disabled:opacity-60" :disabled="reportSubmitting"><span x-text="reportSubmitting ? 'Mengirim…' : 'Kirim Laporan'"></span></button></div>
            </form>
        </dialog>

        <dialog x-ref="finishDialog" class="m-auto w-[min(32rem,calc(100vw-1.5rem))] rounded-3xl border-0 bg-white p-0 shadow-2xl" aria-labelledby="finish-subtest-title" @keydown.escape.prevent="$refs.finishDialog.close(); $nextTick(() => $refs.finishTrigger.focus())" data-finish-subtest-modal>
            <form class="p-5 sm:p-6" @submit.prevent="finishSubtest()">
                <div class="text-center"><span class="mx-auto grid size-14 place-items-center rounded-2xl bg-red-50 text-2xl font-black text-red-700">!</span><h2 id="finish-subtest-title" class="mt-4 text-2xl font-black text-slate-950">Akhiri Subtest?</h2><p class="mt-2 text-sm leading-6 text-slate-600">Tindakan ini berbeda dari tombol Selanjutnya dan tidak dapat dibatalkan.</p></div>
                <div class="mt-6 rounded-2xl bg-slate-50 p-4 text-center"><strong class="text-3xl text-slate-950"><span x-text="data?.subtest?.answered_count"></span>/<span x-text="data?.subtest?.question_count"></span></strong><p class="mt-1 text-sm font-semibold text-slate-600">soal telah dijawab</p></div>
                <p x-show="Number(data?.subtest?.answered_count) < Number(data?.subtest?.question_count)" class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm leading-6 text-amber-900">Masih ada soal yang belum dijawab. Kamu tetap dapat mengakhiri subtest secara eksplisit.</p>
                <p x-show="finishError" x-text="finishError" class="mt-3 text-sm font-semibold text-red-700" role="alert"></p>
                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end"><button x-ref="finishCancel" type="button" class="min-h-11 rounded-xl border border-slate-300 px-5 font-bold text-slate-700" @click="$refs.finishDialog.close(); $nextTick(() => $refs.finishTrigger.focus())" :disabled="finishing">Batal</button><button type="submit" class="min-h-11 rounded-xl bg-red-700 px-5 font-bold text-white disabled:opacity-60" :disabled="finishing"><span x-text="finishing ? 'Memfinalisasi…' : 'Ya, Akhiri'"></span></button></div>
            </form>
        </dialog>
        </div>
    </div>
</section>
@endsection
