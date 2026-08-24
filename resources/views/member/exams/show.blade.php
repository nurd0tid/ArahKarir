@extends('layouts.member')
@section('title', $exam->title)
@section('content')
<x-ui.page-header eyebrow="{{ $exam->stageName }} · Pilih subtest" :title="$exam->title" :description="$exam->summary" />

<dl class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4" data-exam-policy>
    <div class="rounded-2xl border border-slate-200 bg-white p-4"><dt class="text-xs font-bold uppercase tracking-wider text-slate-500">Durasi total</dt><dd class="mt-2 font-bold text-slate-950">{{ $exam->durationMinutes }} menit</dd></div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4"><dt class="text-xs font-bold uppercase tracking-wider text-slate-500">Batas attempt</dt><dd class="mt-2 font-bold text-slate-950">{{ $exam->maxAttempts ?? 'Tidak dibatasi' }}</dd></div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4"><dt class="text-xs font-bold uppercase tracking-wider text-slate-500">Aturan ranking</dt><dd class="mt-2 text-sm font-semibold leading-5 text-slate-950">{{ $exam->rankingLabel }}</dd></div>
    <div class="rounded-2xl border border-slate-200 bg-white p-4"><dt class="text-xs font-bold uppercase tracking-wider text-slate-500">Ketersediaan hasil</dt><dd class="mt-2 text-sm font-semibold leading-5 text-slate-950">{{ $exam->resultLabel }}</dd></div>
</dl>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" data-subtest-picker>
    @foreach($exam->subtests as $subtest)
        @php($generalModal = 'exam-general-'.$subtest->publicId)
        @php($specificModal = 'exam-subtest-'.$subtest->publicId)
        <article class="flex min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" data-subtest="{{ $subtest->publicId }}" data-navigation-mode="{{ $subtest->navigationMode }}">
            <div class="flex items-center justify-between gap-3"><x-ui.icon-tile icon="list-checks" /><span class="text-xs font-bold text-slate-400">{{ str_pad((string) $subtest->displayOrder, 2, '0', STR_PAD_LEFT) }}</span></div>
            <h2 class="mt-4 text-lg font-bold text-slate-950">{{ $subtest->title }}</h2>
            <p class="mt-1 text-xs font-semibold text-brand-700">{{ $subtest->code }}</p>
            <dl class="mt-4 grid grid-cols-2 gap-2 text-sm"><div class="rounded-xl bg-slate-50 p-3"><dt class="text-xs text-slate-500">Soal</dt><dd class="mt-1 font-bold">{{ $subtest->questionCount }}</dd></div><div class="rounded-xl bg-slate-50 p-3"><dt class="text-xs text-slate-500">Waktu</dt><dd class="mt-1 font-bold">{{ $subtest->durationMinutes }} menit</dd></div></dl>
            <p class="mt-3 flex-1 text-sm leading-6 text-slate-600"><i data-lucide="shield-check" class="mr-1 inline size-4" aria-hidden="true"></i>{{ $subtest->navigationLabel }}</p>
            <button type="button" class="mt-4 inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-brand-800 motion-reduce:transition-none" onclick="window.dispatchEvent(new CustomEvent('open-modal', { detail: '{{ $generalModal }}' }))">Baca petunjuk & mulai</button>
        </article>

    @endforeach
</div>

@foreach($exam->subtests as $subtest)
    @php($generalModal = 'exam-general-'.$subtest->publicId)
    @php($specificModal = 'exam-subtest-'.$subtest->publicId)
    <x-ui.modal :name="$generalModal" title="Petunjuk umum tryout" :description="$exam->title">
        <div class="article-copy" data-instruction-version="{{ $exam->generalInstructionPublicId }}">{!! $exam->generalInstructionHtml !!}</div>
        <x-slot:footer><x-ui.button variant="secondary" onclick="document.getElementById('{{ $generalModal }}').close()">Batal</x-ui.button><x-ui.button data-autofocus onclick="document.getElementById('{{ $generalModal }}').close(); window.dispatchEvent(new CustomEvent('open-modal', { detail: '{{ $specificModal }}' }))">Lanjut ke petunjuk subtest</x-ui.button></x-slot:footer>
    </x-ui.modal>

    <x-ui.modal :name="$specificModal" title="Petunjuk {{ $subtest->title }}" :description="$subtest->navigationLabel">
        <div class="article-copy" data-instruction-version="{{ $subtest->instructionPublicId }}">{!! $subtest->instructionHtml !!}</div>
        <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-950"><strong>Timer:</strong> {{ $subtest->durationMinutes }} menit, mengikuti waktu server. Menutup modal belum membuat attempt.</div>
        <x-slot:footer>
            <x-ui.button variant="secondary" onclick="document.getElementById('{{ $specificModal }}').close()">Kembali</x-ui.button>
            <form method="POST" action="{{ route('member.exam-attempts.start', $exam->publicId) }}">
                @csrf
                <input type="hidden" name="subtest_id" value="{{ $subtest->publicId }}">
                <x-ui.button type="submit">Mulai subtest</x-ui.button>
            </form>
        </x-slot:footer>
    </x-ui.modal>
@endforeach
@endsection
