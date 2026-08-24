@extends('layouts.member')

@section('title', 'Dashboard Member')

@php
    $dashboardStages = collect($stages ?? []);
    if ($dashboardStages->isEmpty() && request()->is('ui/member*')) {
        $dashboardStages = collect([
            new \App\Data\Learning\StageCatalogItem('preview-stage-1', 'STAGE-1', 'Tahap 1', 'Bangun fondasi melalui tryout, booster, kelas, dan materi terstruktur.', 5, route('ui.preview.member.learning.stage'), 'completed', 'Tahap selesai', 'success', 84),
            new \App\Data\Learning\StageCatalogItem('preview-stage-2', 'STAGE-2', 'Tahap 2', 'Perdalam kompetensi melalui pembelajaran yang dipetakan per kategori.', 5, route('ui.preview.member.learning.stage'), 'current', 'Fokus saat ini', 'info', 72),
            new \App\Data\Learning\StageCatalogItem('preview-stage-3', 'STAGE-3', 'Tahap 3', 'Siapkan tahap lanjutan dengan latihan cepat dan kelas pendamping.', 5, route('ui.preview.member.learning.stage'), 'upcoming', 'Tahap berikutnya', 'neutral'),
        ]);
    }

    $progression = $stageProgression ?? null;
    $completedStages = $progression?->completedCount ?? $dashboardStages->where('progressStatus', 'completed')->count();
    $stageCount = $progression?->stageCount ?? $dashboardStages->count();
    $graduated = $progression?->graduated ?? ($stageCount > 0 && $completedStages === $stageCount);
@endphp

@section('content')
    <x-ui.page-header eyebrow="Portal member" title="Selamat datang, {{ $user->name }}" description="Lanjutkan aktivitas terdekat, lihat progres tahap, atau buka detail belajar dari satu halaman." />

    @if (! $completion->complete)
        <section class="mb-6 rounded-2xl border border-sky-200 bg-sky-50 p-5" aria-labelledby="profile-notice-title">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div><p id="profile-notice-title" class="font-bold text-sky-950">Lengkapi data diri untuk mulai belajar</p><p class="mt-1 text-sm leading-6 text-sky-900">Kelengkapan saat ini {{ $completion->percent }}%. Katalog tetap dapat dilihat, sedangkan isi terlindungi diperiksa server saat dibuka.</p></div>
                <x-ui.button href="{{ route('member.profile.show') }}" class="shrink-0">Lengkapi profil</x-ui.button>
            </div>
        </section>
    @endif

    <section class="mb-6 overflow-hidden rounded-2xl border border-brand-200 bg-white shadow-sm" aria-labelledby="stage-summary-title">
        <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div><div class="flex flex-wrap items-center gap-2"><p id="stage-summary-title" class="text-lg font-black text-slate-950">Progres jalur belajar</p><x-ui.status-badge :tone="$graduated ? 'success' : 'info'">{{ $graduated ? 'Lulus seluruh tahap' : $completedStages.' dari '.$stageCount.' tahap selesai' }}</x-ui.status-badge></div><p class="mt-2 text-sm leading-6 text-slate-600">Selesaikan standar kelulusan tahap aktif untuk membuka progres berikutnya. Semua detail tahap tetap dapat ditemukan dari katalog.</p></div>
            <x-ui.button href="{{ route('member.learning.index') }}" variant="secondary" class="shrink-0">Lihat jalur lengkap</x-ui.button>
        </div>
        @if($stageCount > 0)<div class="h-2 bg-slate-100" role="progressbar" aria-label="Progres tahap belajar" aria-valuemin="0" aria-valuemax="{{ $stageCount }}" aria-valuenow="{{ $completedStages }}"><span class="block h-full bg-gradient-to-r from-brand-600 to-amber-400" style="width: {{ ($completedStages / $stageCount) * 100 }}%"></span></div>@endif
    </section>

    <div class="grid min-w-0 gap-6 xl:grid-cols-[minmax(0,1fr)_21rem]">
        <div class="min-w-0 space-y-6">
            <section aria-labelledby="next-activity-title">
                <div class="flex flex-wrap items-end justify-between gap-3"><div><p class="text-xs font-black uppercase tracking-[.16em] text-brand-700">Agenda terdekat</p><h2 id="next-activity-title" class="mt-1 text-2xl font-black text-slate-950">Live Class berikutnya</h2></div><a href="{{ route('member.live-classes.index') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-black text-brand-800 hover:underline">Buka kalender <i data-lucide="arrow-up-right" class="size-4" aria-hidden="true"></i></a></div>
                @if($nextLiveClass ?? null)
                    <article class="mt-4 overflow-hidden rounded-3xl bg-gradient-to-br from-brand-800 to-brand-950 text-white shadow-lg">
                        <div class="grid gap-6 p-6 md:grid-cols-[minmax(0,1fr)_12rem] md:items-center lg:p-8">
                            <div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><x-ui.status-badge :tone="$nextLiveClass->stateTone">{{ $nextLiveClass->stateLabel }}</x-ui.status-badge><span class="text-xs font-bold text-brand-100">{{ $nextLiveClass->stageName }}</span></div><h3 class="mt-4 text-2xl font-black sm:text-3xl">{{ $nextLiveClass->title }}</h3><p class="mt-3 line-clamp-2 max-w-2xl text-sm leading-6 text-brand-100">{{ $nextLiveClass->description }}</p><div class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-sm font-semibold text-white"><span>{{ $nextLiveClass->startsLabel }} – {{ $nextLiveClass->endsLabel }}</span><span>{{ $nextLiveClass->mentorName ?? 'Tim Mentor ArahKarier' }}</span></div></div>
                            <div class="flex flex-col gap-3"><x-ui.button href="{{ route('member.live-classes.show', $nextLiveClass->publicId) }}" variant="inverse" class="w-full">Lihat detail kelas</x-ui.button>@if($nextLiveClass->ctaUrl && $nextLiveClass->ctaUrl !== route('member.live-classes.show', $nextLiveClass->publicId))<x-ui.button href="{{ $nextLiveClass->ctaUrl }}" variant="secondary" class="w-full">{{ $nextLiveClass->ctaLabel }}</x-ui.button>@endif</div>
                        </div>
                    </article>
                @else
                    <x-ui.empty-state class="mt-4" title="Belum ada Live Class terdekat" description="Jadwal baru akan muncul di sini setelah dipublikasikan untuk season aktif."><x-slot:action><x-ui.button href="{{ route('member.live-classes.index') }}" variant="secondary">Lihat kalender</x-ui.button></x-slot:action></x-ui.empty-state>
                @endif
            </section>

            <section aria-labelledby="learning-stage-title">
                <div class="flex flex-wrap items-end justify-between gap-3"><div><p class="text-xs font-black uppercase tracking-[.16em] text-brand-700">Jalur belajar</p><h2 id="learning-stage-title" class="mt-1 text-2xl font-black text-slate-950">Pilih detail tahap</h2></div><p class="text-sm text-slate-500">Tahap aktif ditentukan dari hasil ujian yang finalized.</p></div>
                @if($dashboardStages->isEmpty())
                    <x-ui.empty-state class="mt-4" title="Tahap belum tersedia" description="Pilih season lain atau hubungi bantuan jika program seharusnya sudah aktif." />
                @else
                    <div class="mt-4 grid gap-4 lg:grid-cols-3">
                        @foreach($dashboardStages as $stage)
                            <article class="flex min-h-64 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" id="stage-{{ $loop->iteration }}">
                                <div class="flex items-start justify-between gap-3"><x-ui.icon-tile :icon="['sparkles','bar-chart-3','shield-check'][$loop->index] ?? 'book-open'" /><x-ui.status-badge :tone="$stage->progressTone">{{ $stage->progressLabel }}</x-ui.status-badge></div>
                                <h3 class="mt-4 text-xl font-black text-slate-950">{{ $stage->name }}</h3><p class="mt-2 line-clamp-3 text-sm leading-6 text-slate-600">{{ $stage->intro }}</p><p class="mt-3 text-xs font-bold uppercase tracking-[.12em] text-slate-500">{{ $stage->moduleCount }} modul terlihat @if($stage->bestScore !== null) · skor terbaik {{ number_format($stage->bestScore, 0) }}@endif</p>
                                <a href="{{ $stage->url }}" class="mt-auto inline-flex min-h-11 items-end gap-2 pt-5 text-sm font-black text-brand-800 hover:underline">Lihat detail {{ $stage->name }} <i data-lucide="arrow-up-right" class="mb-0.5 size-4" aria-hidden="true"></i></a>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="grid gap-4 sm:grid-cols-3" aria-label="Akses cepat belajar">
                @foreach([['Tryout & Booster','Lihat simulasi dan hasil yang tersedia','clipboard-check',route('member.exams.index')],['Rekaman kelas','Lanjutkan video beserta progresmu','video',route('member.recordings.index')],['Flashcard','Ulangi materi dalam sesi singkat','book-open',route('member.flashcards.index')]] as [$label,$description,$icon,$href])
                    <a href="{{ $href }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-brand-300 hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none"><x-ui.icon-tile :icon="$icon" /><h2 class="mt-4 font-black text-slate-950">{{ $label }}</h2><p class="mt-2 text-sm leading-6 text-slate-600">{{ $description }}</p><span class="mt-4 inline-flex min-h-11 items-center gap-2 text-sm font-black text-brand-800">Buka detail <i data-lucide="arrow-up-right" class="size-4" aria-hidden="true"></i></span></a>
                @endforeach
            </section>
        </div>

        <aside class="min-w-0 space-y-6" aria-label="Ringkasan profil">
            <x-member.xp-avatar-widget :user="$user" :avatar-url="$avatarUrl" :xp="$xp" :access-tier="$accessTier" />
            <x-ui.card><p class="text-xs font-black uppercase tracking-[.14em] text-brand-700">Akun belajar</p><p class="mt-3 font-bold text-slate-950">{{ $profile?->username ? '@'.$profile->username : 'Username belum diatur' }}</p><p class="mt-1 text-sm text-slate-500">Profil {{ $completion->percent }}%</p><div class="mt-5 grid gap-2"><a href="{{ route('member.performance') }}" class="inline-flex min-h-11 items-center justify-between rounded-xl border border-slate-200 px-4 text-sm font-bold text-slate-700 hover:border-brand-300 hover:text-brand-800">Lihat performa <i data-lucide="chevron-right" class="size-4" aria-hidden="true"></i></a><a href="{{ route('member.transactions.index') }}" class="inline-flex min-h-11 items-center justify-between rounded-xl border border-slate-200 px-4 text-sm font-bold text-slate-700 hover:border-brand-300 hover:text-brand-800">Riwayat transaksi <i data-lucide="chevron-right" class="size-4" aria-hidden="true"></i></a><a href="{{ route('member.support.index') }}" class="inline-flex min-h-11 items-center justify-between rounded-xl border border-slate-200 px-4 text-sm font-bold text-slate-700 hover:border-brand-300 hover:text-brand-800">Bantuan <i data-lucide="chevron-right" class="size-4" aria-hidden="true"></i></a></div></x-ui.card>
        </aside>
    </div>

    @if (session('profile_gate_route'))
        <div class="fixed bottom-4 left-4 right-4 z-30 rounded-2xl border border-amber-200 bg-white p-4 shadow-xl sm:left-auto sm:max-w-sm"><p class="text-sm font-semibold text-slate-900">Lengkapi profil untuk membuka tindakan ini.</p><a href="{{ session('profile_gate_route') }}" class="mt-2 inline-flex min-h-11 items-center font-bold text-brand-800 hover:underline">Lengkapi profil</a></div>
    @endif
@endsection
