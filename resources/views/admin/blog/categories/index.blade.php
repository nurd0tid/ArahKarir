@extends('layouts.admin')

@section('title', 'Kategori Blog')

@section('content')
    <x-ui.page-header eyebrow="CMS · Blog" title="Kategori artikel" description="Kategori nonaktif tidak tampil di katalog publik, tetapi relasi artikel dan riwayat tetap tersimpan.">
        <x-slot:actions><x-ui.button href="{{ route('admin.blog.index') }}" variant="secondary">Artikel</x-ui.button><x-ui.button href="{{ route('admin.blog.categories.create') }}">Kategori baru</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    @if (session('success'))<div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-900" role="status">{{ session('success') }}</div>@endif

    <x-ui.card class="p-0">
        @if ($categories->isEmpty())
            <x-ui.empty-state class="m-5" title="Belum ada kategori" description="Buat kategori sebelum menulis artikel pertama."><x-slot:action><x-ui.button href="{{ route('admin.blog.categories.create') }}">Kategori baru</x-ui.button></x-slot:action></x-ui.empty-state>
        @else
            <div class="overflow-x-auto"><table class="w-full min-w-[44rem] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Kategori</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Artikel</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead><tbody class="divide-y divide-slate-200">@foreach ($categories as $category)<tr><td class="px-5 py-4"><p class="font-bold text-slate-950">{{ $category->name }}</p><p class="mt-1 text-xs text-slate-500">/{{ $category->slug }}</p></td><td class="px-5 py-4"><x-ui.status-badge :tone="$category->is_active ? 'success' : 'neutral'">{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.status-badge></td><td class="px-5 py-4">{{ $category->posts_count }}</td><td class="px-5 py-4 text-right"><x-ui.button href="{{ route('admin.blog.categories.edit', $category) }}" variant="ghost">Edit</x-ui.button></td></tr>@endforeach</tbody></table></div>
            <div class="border-t border-slate-200 p-5">{{ $categories->links() }}</div>
        @endif
    </x-ui.card>
@endsection
