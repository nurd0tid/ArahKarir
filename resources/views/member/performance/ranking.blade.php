@extends('layouts.member')

@section('title', 'Performaku')

@section('content')
@php
    $items = collect($ranking['items'] ?? []);
    $top = collect($ranking['top'] ?? $items->take(3));
    $pagination = $ranking['pagination'] ?? ['current_page' => 1, 'last_page' => 1, 'total' => 0];
    $performance = $analytics ?? ['summary' => [], 'series' => [], 'empty' => true];
    $summary = $performance['summary'];
    $stageSlug = $selectedStage?->slug;
    $kindValue = $selectedKind->value ?? 'tryout';
    $durationLabel = static fn (int $seconds): string => sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
@endphp
<section x-data="rankingBoard(@js(['endpoint' => $pollEndpoint ?? null, 'channel' => $realtimeChannel ?? null, 'updatedAt' => $ranking['last_updated_at'] ?? null]))" x-init="init()" data-ranking-page>
    <x-ui.page-header eyebrow="Performa & ranking" title="Performaku" description="Pantau perkembangan hasil validmu dan bandingkan dengan rerata peserta pada season aktif." />

    <nav class="mb-3 flex gap-2 overflow-x-auto rounded-2xl bg-slate-200 p-1" aria-label="Bagian performa">
        <a href="{{ url()->current() }}?{{ http_build_query(['stage' => $stageSlug, 'kind' => $kindValue]) }}" aria-current="page" class="min-h-11 shrink-0 content-center rounded-xl bg-brand-700 px-5 text-sm font-bold text-white">Global Ranking</a>
        @foreach ($stages ?? [] as $stage)
            <a href="{{ url()->current() }}?{{ http_build_query(['stage' => $stage->slug, 'kind' => $kindValue]) }}" class="min-h-11 shrink-0 content-center rounded-xl px-5 text-sm font-bold {{ $selectedStage?->is($stage) ? 'bg-white text-brand-800 shadow-sm' : 'text-slate-600 hover:bg-white/70' }}" @if ($selectedStage?->is($stage)) aria-current="true" @endif>{{ $stage->name }}</a>
        @endforeach
    </nav>

    <nav class="mb-6 flex w-fit max-w-full gap-1 overflow-x-auto rounded-xl border border-slate-200 bg-white p-1" aria-label="Jenis ujian">
        @foreach (['tryout' => 'Tryout', 'booster' => 'Booster'] as $value => $label)
            <a href="{{ url()->current() }}?{{ http_build_query(['stage' => $stageSlug, 'kind' => $value]) }}" class="min-h-11 shrink-0 content-center rounded-lg px-5 text-sm font-bold {{ $kindValue === $value ? 'bg-brand-50 text-brand-800' : 'text-slate-600 hover:bg-slate-50' }}" @if ($kindValue === $value) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($loadingPreview ?? false)
        <div class="space-y-6" aria-busy="true" data-ranking-loading><div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">@foreach (range(1, 4) as $index)<div class="ui-card h-32 p-5"><span class="ui-skeleton block h-4 w-24 rounded"></span><span class="ui-skeleton mt-5 block h-9 w-32 rounded"></span></div>@endforeach</div><div class="grid gap-5 lg:grid-cols-2"><div class="ui-card h-80 p-5"><span class="ui-skeleton block h-6 w-40 rounded"></span><span class="ui-skeleton mt-6 block h-56 rounded-2xl"></span></div><div class="ui-card h-80 p-5"><span class="ui-skeleton block h-6 w-40 rounded"></span><span class="ui-skeleton mt-6 block h-56 rounded-2xl"></span></div></div><div class="ui-card h-96 p-5"><span class="ui-skeleton block h-11 rounded-xl"></span><span class="ui-skeleton mt-5 block h-72 rounded-2xl"></span></div></div>
    @elseif ($errorPreview ?? false)
        <x-ui.error-state title="Performa belum dapat dimuat" description="Data durable tetap aman. Coba lagi untuk memuat pembaruan terakhir."><x-slot:action><x-ui.button href="{{ url()->current() }}">Coba lagi</x-ui.button></x-slot:action></x-ui.error-state>
    @else
        @if ($performance['empty'])
            <div class="mb-6"><x-ui.empty-state title="Belum ada riwayat performa" description="Grafik akan terisi setelah kamu menyelesaikan {{ $selectedKind?->value === 'booster' ? 'Booster' : 'Tryout' }} pada tahap ini." /></div>
        @else
            <section class="mb-8 space-y-5" data-performance-analytics x-data="performanceCharts(@js($performance['series']))" x-init="init()">
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <x-ui.card><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Ujian selesai</p><p class="mt-3 text-3xl font-black text-slate-950">{{ $summary['completed_attempts'] }}</p><p class="mt-1 text-sm text-slate-500">{{ $selectedStage?->name ?? 'Semua tahap' }} · {{ ucfirst($kindValue) }}</p></x-ui.card>
                    <x-ui.card><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Rata-rata skor</p><p class="mt-3 text-3xl font-black text-slate-950">{{ number_format($summary['average_score'], 1, ',', '.') }}</p><p class="mt-1 text-sm font-semibold {{ $summary['score_delta'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ $summary['score_delta'] >= 0 ? '+' : '' }}{{ number_format($summary['score_delta'], 1, ',', '.') }} dari rata-rata</p></x-ui.card>
                    <x-ui.card><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Rata-rata peserta</p><p class="mt-3 text-3xl font-black text-slate-950">{{ number_format($summary['cohort_average_score'], 1, ',', '.') }}</p><p class="mt-1 text-sm text-slate-500">Skor pembanding season</p></x-ui.card>
                    <x-ui.card><p class="text-xs font-bold uppercase tracking-wider text-slate-500">Durasi rata-rata</p><p class="mt-3 text-3xl font-black text-slate-950">{{ $durationLabel($summary['average_duration_seconds']) }}</p><p class="mt-1 text-sm font-semibold {{ $summary['duration_delta_seconds'] <= 0 ? 'text-emerald-700' : 'text-amber-700' }}">{{ abs($summary['duration_delta_seconds']) }} detik {{ $summary['duration_delta_seconds'] <= 0 ? 'lebih cepat' : 'lebih lambat' }}</p></x-ui.card>
                </div>

                <div class="grid min-w-0 gap-5 lg:grid-cols-2">
                    <x-ui.card class="min-w-0"><div><p class="text-xs font-bold uppercase tracking-wider text-brand-700">Perkembangan</p><h2 class="mt-1 text-xl font-black text-slate-950">Skor vs rata-rata</h2><p class="mt-1 text-sm text-slate-500">Skor ternormalisasi dari attempt valid.</p></div><div class="relative mt-5 h-72 min-w-0"><canvas x-ref="scoreChart" aria-label="Grafik skor member dan rata-rata peserta" role="img"></canvas></div></x-ui.card>
                    <x-ui.card class="min-w-0"><div><p class="text-xs font-bold uppercase tracking-wider text-brand-700">Efisiensi waktu</p><h2 class="mt-1 text-xl font-black text-slate-950">Durasi vs rata-rata</h2><p class="mt-1 text-sm text-slate-500">Semakin rendah, semakin cepat penyelesaiannya.</p></div><div class="relative mt-5 h-72 min-w-0"><canvas x-ref="durationChart" aria-label="Grafik durasi member dan rata-rata peserta" role="img"></canvas></div></x-ui.card>
                </div>

                <details class="ui-card p-5"><summary class="cursor-pointer font-bold text-slate-900">Ringkasan data grafik</summary><div class="mt-4 overflow-x-auto"><table class="w-full min-w-[38rem] text-left text-sm"><thead><tr class="border-y border-slate-200 text-xs uppercase tracking-wider text-slate-500"><th class="px-3 py-3">Ujian</th><th class="px-3 py-3 text-right">Skor</th><th class="px-3 py-3 text-right">Rata-rata skor</th><th class="px-3 py-3 text-right">Durasi</th><th class="px-3 py-3 text-right">Rata-rata durasi</th></tr></thead><tbody>@foreach ($performance['series']['labels'] as $index => $label)<tr class="border-b border-slate-100"><td class="px-3 py-3 font-semibold text-slate-900">{{ $label }}</td><td class="px-3 py-3 text-right">{{ number_format($performance['series']['score'][$index], 1, ',', '.') }}</td><td class="px-3 py-3 text-right">{{ number_format($performance['series']['average_score'][$index], 1, ',', '.') }}</td><td class="px-3 py-3 text-right">{{ $durationLabel($performance['series']['duration_seconds'][$index]) }}</td><td class="px-3 py-3 text-right">{{ $durationLabel($performance['series']['average_duration_seconds'][$index]) }}</td></tr>@endforeach</tbody></table></div></details>
            </section>
        @endif

        @if ($items->isEmpty())
            <x-ui.empty-state title="Belum ada peserta teranking" description="Ranking akan muncul setelah attempt valid pertama difinalisasi." />
        @else
            <div class="grid gap-6 xl:grid-cols-[22rem_minmax(0,1fr)]">
                <div class="space-y-5">
                    <x-ui.card><p class="text-xs font-bold uppercase tracking-[.16em] text-brand-700">Top 3</p><h2 class="mt-1 text-xl font-black text-slate-950">Ringkasan ranking</h2><div class="mt-5 space-y-3">@foreach ($top as $entry)<div class="flex items-center gap-3 rounded-2xl {{ $entry['rank'] === 1 ? 'bg-amber-50' : 'bg-slate-50' }} p-3"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white font-black text-brand-800">#{{ $entry['rank'] }}</span><div class="min-w-0"><p class="truncate font-bold text-slate-950">{{ $entry['display_name'] }}</p><p class="text-xs text-slate-500">{{ number_format($entry['score'], 1, ',', '.') }} poin · {{ $entry['completed_exams'] }} ujian</p></div></div>@endforeach</div></x-ui.card>
                    @if ($ranking['own'] ?? null)<x-ui.card class="border-brand-200 bg-brand-50"><p class="text-xs font-bold uppercase tracking-wider text-brand-700">Posisimu</p><p class="mt-2 text-3xl font-black text-brand-950">#{{ $ranking['own']['rank'] }}</p><p class="mt-1 text-sm text-brand-800">{{ number_format($ranking['own']['score'], 1, ',', '.') }} poin global</p></x-ui.card>@endif
                </div>

                <x-ui.card>
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"><div><h2 class="text-xl font-black text-slate-950">Tabel Ranking Overall</h2><p class="mt-1 text-sm text-slate-500">{{ number_format($pagination['total']) }} peserta · {{ $rankingSeason?->name ?? 'Season aktif' }}</p></div><form method="GET" class="flex w-full max-w-sm gap-2"><input type="hidden" name="stage" value="{{ $stageSlug }}"><input type="hidden" name="kind" value="{{ $kindValue }}"><label class="sr-only" for="ranking-search">Cari peserta</label><input id="ranking-search" name="search" value="{{ request('search') }}" maxlength="80" class="min-h-11 min-w-0 flex-1 rounded-xl border border-slate-300 px-4" placeholder="Cari nama atau alias"><button class="min-h-11 rounded-xl bg-brand-700 px-4 font-bold text-white">Cari</button></form></div>
                    <div class="mt-5 hidden overflow-x-auto md:block"><table class="w-full min-w-[42rem] text-left text-sm"><thead><tr class="border-y border-slate-200 text-xs uppercase tracking-wider text-slate-500"><th class="px-3 py-3">Rank</th><th class="px-3 py-3">Peserta</th><th class="px-3 py-3 text-right">Poin</th><th class="px-3 py-3 text-right">Ujian</th><th class="px-3 py-3 text-right">Rata-rata</th></tr></thead><tbody>@foreach ($items as $entry)<tr class="border-b border-slate-100"><td class="px-3 py-3 font-black text-brand-800">#{{ $entry['rank'] }}</td><td class="px-3 py-3 font-bold text-slate-900">{{ $entry['display_name'] }}</td><td class="px-3 py-3 text-right">{{ number_format($entry['score'], 1, ',', '.') }}</td><td class="px-3 py-3 text-right">{{ $entry['completed_exams'] }}</td><td class="px-3 py-3 text-right">{{ number_format($entry['average_normalized_score'], 1, ',', '.') }}</td></tr>@endforeach</tbody></table></div>
                    <div class="mt-5 space-y-3 md:hidden">@foreach ($items as $entry)<article class="rounded-2xl border border-slate-200 p-4"><div class="flex items-start justify-between gap-3"><div class="min-w-0"><p class="truncate font-black text-slate-950">{{ $entry['display_name'] }}</p><p class="mt-1 text-xs text-slate-500">{{ $entry['completed_exams'] }} ujian · rata-rata {{ number_format($entry['average_normalized_score'], 1, ',', '.') }}</p></div><span class="rounded-xl bg-brand-50 px-3 py-2 font-black text-brand-800">#{{ $entry['rank'] }}</span></div><p class="mt-3 text-sm font-bold text-slate-700">{{ number_format($entry['score'], 1, ',', '.') }} poin</p></article>@endforeach</div>
                    <div class="mt-6 flex flex-col gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:items-center sm:justify-between"><p class="text-xs text-slate-500" aria-live="polite"><span x-text="refreshLabel">HTTP fallback aktif</span><template x-if="updatedAt"><span> · terakhir <span x-text="new Date(updatedAt).toLocaleString('id-ID')"></span></span></template></p><nav class="flex flex-wrap gap-2" aria-label="Pagination ranking">@for ($page = 1; $page <= min(7, $pagination['last_page']); $page++)<a href="{{ request()->fullUrlWithQuery(['page' => $page]) }}" class="grid size-11 place-items-center rounded-xl border font-bold {{ $page === $pagination['current_page'] ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-300 text-slate-700' }}" @if($page === $pagination['current_page']) aria-current="page" @endif>{{ $page }}</a>@endfor</nav></div>
                </x-ui.card>
            </div>
        @endif
    @endif
</section>
@endsection
