@extends('layouts.admin')

@php
    $editing = $post->exists;
    $selectedStatus = old('status', $post->status instanceof \App\Enums\BlogPostStatus ? $post->status->value : ($post->status ?: 'draft'));
@endphp

@section('title', $editing ? 'Edit Artikel' : 'Artikel Baru')

@section('content')
    <x-ui.page-header eyebrow="CMS · Blog" :title="$editing ? 'Edit artikel' : 'Artikel baru'" description="Body HTML dibersihkan server-side sebelum disimpan; metadata publik hanya aktif saat artikel published."><x-slot:actions><x-ui.button href="{{ route('admin.blog.index') }}" variant="secondary">Kembali</x-ui.button></x-slot:actions></x-ui.page-header>

    @if ($errors->any())<div class="mb-5 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert"><p class="font-bold">Periksa kembali input berikut:</p><ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if (session('success'))<div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-900" role="status">{{ session('success') }}</div>@endif

    <form method="POST" action="{{ $editing ? route('admin.blog.update', $post) : route('admin.blog.store') }}" class="grid items-start gap-6 2xl:grid-cols-[minmax(0,1fr)_22rem]">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="space-y-6">
            <x-ui.card class="grid gap-5 sm:grid-cols-2">
                <label class="sm:col-span-2"><span class="text-sm font-bold text-slate-800">Judul</span><input name="title" value="{{ old('title', $post->title) }}" required maxlength="180" class="mt-2 min-h-11 w-full rounded-xl border border-slate-300 px-3 text-base"></label>
                <label><span class="text-sm font-bold text-slate-800">Slug</span><input name="slug" value="{{ old('slug', $post->slug) }}" maxlength="200" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" class="mt-2 min-h-11 w-full rounded-xl border border-slate-300 px-3 text-base" placeholder="otomatis-dari-judul"></label>
                <label><span class="text-sm font-bold text-slate-800">Kategori</span><select name="category_id" required class="mt-2 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-base"><option value="">Pilih kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id', $post->category_id) === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></label>
                <label class="sm:col-span-2"><span class="text-sm font-bold text-slate-800">Excerpt</span><textarea name="excerpt" required maxlength="500" rows="3" class="mt-2 w-full rounded-xl border border-slate-300 p-3 text-base">{{ old('excerpt', $post->excerpt) }}</textarea></label>
            </x-ui.card>

            <x-ui.card><label><span class="text-sm font-bold text-slate-800">Body HTML</span><span class="mt-1 block text-xs text-slate-500">Tag aman: heading, paragraph, list, link, blockquote, code/pre. Script, iframe, style, dan event handler dihapus.</span><textarea name="body" required rows="22" class="mt-3 w-full rounded-xl border border-slate-300 p-4 font-mono text-sm">{{ old('body', $post->body) }}</textarea></label></x-ui.card>

            <x-ui.card class="grid gap-5 sm:grid-cols-2">
                <h2 class="sm:col-span-2 text-lg font-bold text-slate-950">Metadata SEO</h2>
                <label><span class="text-sm font-bold text-slate-800">Meta title</span><input name="meta_title" value="{{ old('meta_title', $post->meta_title) }}" maxlength="180" class="mt-2 min-h-11 w-full rounded-xl border border-slate-300 px-3"></label>
                <label><span class="text-sm font-bold text-slate-800">Canonical override</span><input type="url" name="canonical_url" value="{{ old('canonical_url', $post->canonical_url) }}" class="mt-2 min-h-11 w-full rounded-xl border border-slate-300 px-3"></label>
                <label class="sm:col-span-2"><span class="text-sm font-bold text-slate-800">Meta description</span><textarea name="meta_description" maxlength="320" rows="3" class="mt-2 w-full rounded-xl border border-slate-300 p-3">{{ old('meta_description', $post->meta_description) }}</textarea></label>
                <label><span class="text-sm font-bold text-slate-800">OG title</span><input name="og_title" value="{{ old('og_title', $post->og_title) }}" maxlength="180" class="mt-2 min-h-11 w-full rounded-xl border border-slate-300 px-3"></label>
                <label><span class="text-sm font-bold text-slate-800">OG image URL</span><input type="url" name="og_image_url" value="{{ old('og_image_url', $post->og_image_url) }}" class="mt-2 min-h-11 w-full rounded-xl border border-slate-300 px-3"></label>
                <label class="sm:col-span-2"><span class="text-sm font-bold text-slate-800">OG description</span><textarea name="og_description" maxlength="320" rows="3" class="mt-2 w-full rounded-xl border border-slate-300 p-3">{{ old('og_description', $post->og_description) }}</textarea></label>
            </x-ui.card>
        </div>

        <aside class="space-y-6 2xl:sticky 2xl:top-24">
            <x-ui.card class="space-y-5">
                <h2 class="text-lg font-bold text-slate-950">Publikasi</h2>
                <label class="block"><span class="text-sm font-bold text-slate-800">Status</span><select name="status" required class="mt-2 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3">@foreach (\App\Enums\BlogPostStatus::cases() as $status)<option value="{{ $status->value }}" @selected($selectedStatus === $status->value)>{{ ucfirst($status->value) }}</option>@endforeach</select></label>
                <label class="block"><span class="text-sm font-bold text-slate-800">Waktu publikasi</span><input type="datetime-local" name="published_at" value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}" class="mt-2 min-h-11 w-full rounded-xl border border-slate-300 px-3"></label>
                <label class="block"><span class="text-sm font-bold text-slate-800">Robots</span><select name="robots" required class="mt-2 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3">@foreach (['index,follow', 'noindex,follow', 'noindex,nofollow'] as $robots)<option value="{{ $robots }}" @selected(old('robots', $post->robots ?: 'index,follow') === $robots)>{{ $robots }}</option>@endforeach</select></label>
                <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $post->is_featured)) class="size-5 rounded border-slate-300"><span class="text-sm font-bold text-slate-800">Artikel unggulan</span></label>
                <x-ui.button type="submit" class="w-full">{{ $editing ? 'Simpan perubahan' : 'Buat artikel' }}</x-ui.button>
            </x-ui.card>
        </aside>
    </form>

    @if ($editing)
        <form method="POST" action="{{ route('admin.blog.destroy', $post) }}" class="mt-6 flex justify-end">@csrf @method('DELETE')<x-ui.confirm-action tone="danger" title="Arsipkan artikel?" description="Artikel tidak lagi tampil kepada publik. Riwayatnya tetap disimpan." confirm-text="Ya, arsipkan">Arsipkan artikel</x-ui.confirm-action></form>
    @endif
@endsection
