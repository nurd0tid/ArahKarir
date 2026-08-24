@extends('layouts.member')

@section('title', 'Flashcard')

@section('content')
    <x-ui.page-header eyebrow="Belajar cepat" title="Flashcard" description="Pilih kategori, lalu buka kartu yang memang diizinkan server. Kartu terkunci tidak pernah ikut dikirim ke halaman ini." />

    <form method="GET" action="{{ url()->current() }}" class="mb-6 max-w-xl" data-category-filter>
        <label for="flashcard-category" class="mb-2 block text-sm font-bold text-slate-800">Kategori flashcard</label>
        <div class="flex flex-col gap-2 sm:flex-row">
            <select id="flashcard-category" name="category" class="min-h-11 min-w-0 flex-1 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900" onchange="this.form.submit()">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category['id'] }}" @selected($selectedCategory === $category['id'])>{{ $category['name'] }}</option>
                @endforeach
            </select>
            <x-ui.button type="submit" variant="secondary">Terapkan</x-ui.button>
        </div>
    </form>

    @if ($loadingPreview ?? false)
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3" aria-busy="true">@foreach (range(1, 3) as $item)<x-ui.card><x-ui.skeleton label="Memuat deck {{ $item }}" /></x-ui.card>@endforeach</div>
    @elseif ($errorPreview ?? false)
        <x-ui.error-state title="Flashcard belum dapat dimuat" description="Coba lagi. Tidak ada isi kartu terkunci pada respons gagal ini."><x-slot:action><x-ui.button href="{{ url()->current() }}" variant="secondary">Muat ulang</x-ui.button></x-slot:action></x-ui.error-state>
    @elseif (empty($decks))
        <x-ui.empty-state title="Belum ada deck pada kategori ini" description="Pilih semua kategori atau kembali setelah konten dipublikasikan." />
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3" data-flashcard-grid>
            @foreach ($decks as $deck)
                <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" data-deck-card="{{ $deck->publicId }}" data-access-state="{{ $deck->accessState }}">
                    <div class="flex items-start justify-between gap-3"><x-ui.icon-tile icon="book-open" /><x-ui.status-badge :tone="$deck->statusTone">{{ $deck->statusLabel }}</x-ui.status-badge></div>
                    <p class="mt-4 text-xs font-bold uppercase tracking-[0.14em] text-brand-700">{{ $deck->categoryName }}</p>
                    <h2 class="mt-1 text-lg font-bold text-slate-950">{{ $deck->title }}</h2>
                    <p class="mt-2 flex-1 text-sm leading-6 text-slate-600">{{ $deck->summary }}</p>
                    <p class="mt-4 text-xs font-semibold text-slate-500">{{ $deck->visibleCardCount }} dari {{ $deck->cardCount }} kartu dapat dimuat</p>
                    <x-ui.button href="{{ $deck->ctaUrl }}" :variant="$deck->accessState === 'locked_subscription' ? 'secondary' : 'primary'" class="mt-4 w-full">{{ $deck->ctaLabel }}</x-ui.button>
                </article>
            @endforeach
        </div>
    @endif
@endsection
