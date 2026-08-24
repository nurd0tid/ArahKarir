@extends('layouts.member')

@section('title', 'Live Class')

@php
    $month = $calendarMonth ?? \Carbon\CarbonImmutable::create(2026, 8, 1, 0, 0, 0, config('app.timezone'));
    $gridStart = $month->startOfWeek(\Carbon\CarbonInterface::MONDAY);
    $calendarDays = collect(range(0, 41))->map(fn (int $offset) => $gridStart->addDays($offset));
    $classCollection = collect($classes ?? []);
    $classesByDate = $classCollection->groupBy(fn ($class) => $class->dateKey ?? '');
    $stageOptions = collect($stageOptions ?? $classCollection->pluck('stageName'))->filter()->unique()->sort()->values();
    $selectedClasses = $classesByDate->get($selectedDate ?? '', collect());
    $nextClass = $classCollection->first(fn ($class) => in_array($class->state, ['scheduled', 'upcoming', 'live'], true)) ?? $classCollection->first();
@endphp

@section('content')
    <x-ui.page-header eyebrow="Agenda belajar" title="Live Class" description="Pilih tanggal pada kalender untuk melihat kelas. Status dan tombol Join Now tetap mengikuti waktu serta authorization server." />

    @if ($loadingPreview ?? false)
        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]" aria-busy="true">
            <p class="sr-only">Memuat kalender Live Class</p>
            <x-ui.card><div class="flex items-center justify-between"><div class="h-10 w-40 rounded-xl ui-skeleton"></div><div class="h-10 w-52 rounded-xl ui-skeleton"></div></div><div class="mt-5 grid grid-cols-7 gap-px overflow-hidden rounded-xl bg-slate-200">@foreach(range(1, 42) as $day)<div class="aspect-square min-h-16 bg-slate-50 p-2"><span class="block size-5 rounded ui-skeleton"></span></div>@endforeach</div></x-ui.card>
            <x-ui.card><div class="h-6 w-36 rounded ui-skeleton"></div><div class="mt-5 h-64 rounded-2xl ui-skeleton"></div></x-ui.card>
        </div>
    @elseif ($errorPreview ?? false)
        <x-ui.error-state title="Kalender belum dapat dimuat" description="Coba lagi. Respons gagal tidak menyertakan link provider."><x-slot:action><x-ui.button href="{{ url()->current() }}" variant="secondary">Muat ulang</x-ui.button></x-slot:action></x-ui.error-state>
    @elseif ($classCollection->isEmpty())
        <x-ui.empty-state title="Belum ada Live Class" description="Jadwal yang dipublikasikan untuk season ini akan muncul pada kalender." />
    @else
        <div class="grid min-w-0 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="min-w-0 space-y-6">
                <x-ui.card class="overflow-hidden p-0">
                    <div class="flex flex-col gap-4 border-b border-slate-200 p-5 sm:flex-row sm:items-end sm:justify-between sm:p-6">
                        <div><p class="text-xs font-bold uppercase tracking-[.14em] text-brand-700">Kalender Live Class</p><h2 class="mt-1 text-2xl font-black text-slate-950">{{ $month->locale('id')->translatedFormat('F Y') }}</h2></div>
                        <form method="GET" action="{{ route('member.live-classes.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-end">
                            <label class="text-xs font-bold text-slate-700"><span class="block">Tahap</span><select name="stage" class="mt-1 min-h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm" onchange="this.form.submit()"><option value="">Semua tahap</option>@foreach($stageOptions as $stage)<option value="{{ $stage }}" @selected(($selectedStage ?? '') === $stage)>{{ $stage }}</option>@endforeach</select></label>
                            <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                            <div class="flex gap-2"><a href="{{ route('member.live-classes.index', array_filter(['month' => now()->format('Y-m'), 'stage' => $selectedStage ?? null])) }}" class="inline-flex min-h-11 items-center rounded-xl bg-brand-700 px-4 text-sm font-bold text-white">Hari ini</a><a href="{{ route('member.live-classes.index', array_filter(['month' => $month->subMonth()->format('Y-m'), 'stage' => $selectedStage ?? null])) }}" class="grid size-11 place-items-center rounded-xl border border-slate-300" aria-label="Bulan sebelumnya">‹</a><a href="{{ route('member.live-classes.index', array_filter(['month' => $month->addMonth()->format('Y-m'), 'stage' => $selectedStage ?? null])) }}" class="grid size-11 place-items-center rounded-xl border border-slate-300" aria-label="Bulan berikutnya">›</a></div>
                        </form>
                    </div>

                    <div class="overflow-x-auto p-3 sm:p-5">
                        <div class="min-w-[36rem] overflow-hidden rounded-2xl border border-slate-200" role="grid" aria-label="Kalender {{ $month->locale('id')->translatedFormat('F Y') }}">
                            <div class="grid grid-cols-7 bg-slate-100 text-center text-xs font-black text-slate-700">@foreach(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $dayName)<div class="border-r border-slate-200 px-2 py-3 last:border-r-0" role="columnheader">{{ $dayName }}</div>@endforeach</div>
                            <div class="grid grid-cols-7 gap-px bg-slate-200">
                                @foreach($calendarDays as $day)
                                    @php $dayClasses = $classesByDate->get($day->format('Y-m-d'), collect()); $isSelected = ($selectedDate ?? '') === $day->format('Y-m-d'); @endphp
                                    <a href="{{ route('member.live-classes.index', array_filter(['month' => $month->format('Y-m'), 'date' => $day->format('Y-m-d'), 'stage' => $selectedStage ?? null])) }}" @class(['relative min-h-24 bg-white p-2 text-left transition hover:bg-brand-50 motion-reduce:transition-none', 'bg-amber-50 ring-2 ring-inset ring-amber-300' => $isSelected, 'text-slate-400' => !$day->isSameMonth($month)]) role="gridcell" aria-current="{{ $isSelected ? 'date' : 'false' }}">
                                        <span @class(['grid size-7 place-items-center rounded-full text-sm font-bold', 'bg-brand-700 text-white' => $day->isToday(), 'text-slate-800' => !$day->isToday()])>{{ $day->day }}</span>
                                        @if($dayClasses->isNotEmpty())<div class="mt-2 flex flex-wrap gap-1">@foreach($dayClasses->take(3) as $event)<span data-event-state="{{ $event->state }}" data-access-state="{{ $event->accessState }}" @class(['size-3 rounded-sm', 'bg-brand-500' => $event->state === 'live', 'bg-sky-400' => $event->state === 'upcoming', 'bg-slate-400' => $event->state === 'ended', 'bg-red-400' => $event->state === 'cancelled', 'bg-amber-400' => !in_array($event->state, ['live','upcoming','ended','cancelled'], true)]) title="{{ $event->title }} — {{ $event->stateLabel }} — {{ $event->ctaLabel }}"></span>@endforeach</div><span class="mt-1 block truncate text-[.68rem] font-semibold text-slate-600">{{ $dayClasses->first()->title }}</span>@endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </x-ui.card>

                <section aria-labelledby="selected-live-class-title">
                    <h2 id="selected-live-class-title" class="text-xl font-black text-slate-950">Live Class — {{ \Carbon\CarbonImmutable::parse($selectedDate)->locale('id')->translatedFormat('d F Y') }}</h2>
                    @if($selectedClasses->isEmpty())
                        <x-ui.empty-state class="mt-4" title="Tidak ada kelas pada tanggal ini" description="Pilih tanggal lain yang memiliki penanda jadwal." />
                    @else
                        <div class="mt-4 space-y-4">@foreach($selectedClasses as $class)<article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" data-event-state="{{ $class->state }}" data-access-state="{{ $class->accessState }}"><div class="flex flex-col gap-5 md:flex-row md:items-center"><div class="flex min-w-0 flex-1 items-start gap-4"><img src="{{ asset('images/homepage/mentor-guest.webp') }}" alt="" class="size-14 rounded-full bg-brand-50 object-cover object-top"><div><div class="flex flex-wrap items-center gap-2"><h3 class="font-black text-slate-950">{{ $class->title }}</h3><x-ui.status-badge :tone="$class->stateTone">{{ $class->stateLabel }}</x-ui.status-badge></div><p class="mt-1 text-sm text-slate-600">{{ $class->mentorName ?? 'Tim Mentor ArahKarier' }} · {{ $class->stageName }}</p><p class="mt-2 text-xs font-semibold text-slate-500">{{ $class->startsLabel }} – {{ $class->endsLabel }}</p></div></div><div class="md:w-48">@if($class->ctaUrl)<x-ui.button href="{{ $class->ctaUrl }}" :variant="$class->accessState === 'locked_subscription' ? 'secondary' : 'primary'" class="w-full">{{ $class->ctaLabel }}</x-ui.button>@else<button type="button" disabled class="min-h-11 w-full rounded-xl bg-slate-100 px-4 text-sm font-bold text-slate-500">{{ $class->ctaLabel }}</button>@endif</div></div></article>@endforeach</div>
                    @endif
                </section>
            </div>

            <aside class="min-w-0 xl:sticky xl:top-24" aria-label="Jadwal Live Class terdekat">
                <h2 class="text-xl font-black text-slate-950">Jadwal terdekat</h2>
                @if($nextClass)<x-ui.card class="mt-4"><div class="flex items-center gap-3"><img src="{{ asset('images/homepage/mentor-guest.webp') }}" alt="" class="size-14 rounded-full bg-brand-50 object-cover object-top"><div><h3 class="font-black text-slate-950">{{ $nextClass->title }}</h3><x-ui.status-badge :tone="$nextClass->stateTone" class="mt-2">{{ $nextClass->stateLabel }}</x-ui.status-badge></div></div><p class="mt-5 text-sm font-bold text-slate-950">{{ $nextClass->mentorName ?? 'Tim Mentor ArahKarier' }}</p><p class="mt-2 text-sm leading-6 text-slate-600">{{ $nextClass->startsLabel }} – {{ $nextClass->endsLabel }}</p>@if($nextClass->ctaUrl)<x-ui.button href="{{ $nextClass->ctaUrl }}" :variant="$nextClass->accessState === 'locked_subscription' ? 'secondary' : 'primary'" class="mt-5 w-full">{{ $nextClass->ctaLabel }}</x-ui.button>@endif</x-ui.card>@endif
            </aside>
        </div>
    @endif
@endsection
