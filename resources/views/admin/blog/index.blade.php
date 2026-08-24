@extends('layouts.admin')

@section('title', 'Blog CMS')

@section('content')
    <x-ui.page-header eyebrow="CMS" title="Artikel Blog" description="Kelola draft, jadwal publikasi, metadata SEO, dan arsip artikel.">
        <x-slot:actions><x-ui.button href="{{ route('admin.blog.categories.index') }}" variant="secondary">Kategori</x-ui.button><x-ui.button href="{{ route('admin.blog.create') }}">Artikel baru</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    @if (session('success'))<div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-900" role="status">{{ session('success') }}</div>@endif

    <x-ui.card :padding="false">
        @php $activeFilterCount = collect([$filters['q'] ?? '', $filters['status'] ?? ''])->filter()->count(); @endphp
        <x-admin.filter-panel name="blog-admin-filter" :action="route('admin.blog.index')" :active-count="$activeFilterCount" :clear-href="route('admin.blog.index')">
            <label><span class="mb-2 block text-sm font-bold text-slate-800">Cari judul</span><input name="q" value="{{ $filters['q'] ?? '' }}" class="min-h-11 w-full rounded-xl border border-slate-300 px-3" maxlength="120"></label>
            <label><span class="mb-2 block text-sm font-bold text-slate-800">Status</span><select name="status" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3"><option value="">Semua</option>@foreach (\App\Enums\BlogPostStatus::cases() as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ ucfirst($status->value) }}</option>@endforeach</select></label>
        </x-admin.filter-panel>

        @if ($posts->isEmpty())
            <x-ui.empty-state class="m-5" title="Belum ada artikel" description="Buat draft pertama untuk memulai alur editorial."><x-slot:action><x-ui.button href="{{ route('admin.blog.create') }}">Artikel baru</x-ui.button></x-slot:action></x-ui.empty-state>
        @else
            <x-admin.responsive-data-list label="Artikel blog">
                <x-slot:desktop>
                    <table class="w-full min-w-[54rem] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Artikel</th><th class="px-5 py-3">Kategori</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Publikasi</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($posts as $post)
                                <tr><td class="px-5 py-4"><p class="font-bold text-slate-950">{{ $post->title }}</p><p class="mt-1 text-xs text-slate-500">/{{ $post->slug }}</p></td><td class="px-5 py-4">{{ $post->category->name }}</td><td class="px-5 py-4"><x-ui.status-badge :tone="$post->status === \App\Enums\BlogPostStatus::Published ? 'success' : ($post->status === \App\Enums\BlogPostStatus::Scheduled ? 'warning' : 'neutral')">{{ ucfirst($post->status->value) }}</x-ui.status-badge></td><td class="px-5 py-4 text-slate-600">{{ $post->published_at?->translatedFormat('d M Y H.i') ?: '—' }}</td><td class="px-5 py-4 text-right"><x-ui.button href="{{ route('admin.blog.edit', $post) }}" variant="ghost">Edit</x-ui.button></td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-slot:desktop>
                <x-slot:mobile>
                    @foreach ($posts as $post)
                        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="flex items-start justify-between gap-3"><div class="min-w-0"><h2 class="font-bold text-slate-950">{{ $post->title }}</h2><p class="mt-1 text-sm text-slate-500">{{ $post->category->name }}</p></div><x-ui.status-badge :tone="$post->status === \App\Enums\BlogPostStatus::Published ? 'success' : ($post->status === \App\Enums\BlogPostStatus::Scheduled ? 'warning' : 'neutral')">{{ ucfirst($post->status->value) }}</x-ui.status-badge></div>
                            <p class="mt-3 text-xs text-slate-500">Publikasi: {{ $post->published_at?->translatedFormat('d M Y H.i') ?: 'Belum dijadwalkan' }}</p>
                            <x-ui.button href="{{ route('admin.blog.edit', $post) }}" variant="secondary" class="mt-4 w-full">Edit artikel</x-ui.button>
                        </article>
                    @endforeach
                </x-slot:mobile>
            </x-admin.responsive-data-list>
            <div class="border-t border-slate-200 p-5">{{ $posts->links() }}</div>
        @endif
    </x-ui.card>
@endsection
