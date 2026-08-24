@extends('layouts.admin')

@php($editing = $category->exists)

@section('title', $editing ? 'Edit Kategori' : 'Kategori Baru')

@section('content')
    <x-ui.page-header eyebrow="CMS · Blog" :title="$editing ? 'Edit kategori' : 'Kategori baru'" description="Nama dan slug digunakan pada filter publik serta metadata pencarian."><x-slot:actions><x-ui.button href="{{ route('admin.blog.categories.index') }}" variant="secondary">Kembali</x-ui.button></x-slot:actions></x-ui.page-header>

    @if ($errors->any())<div class="mb-5 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert"><p class="font-bold">Periksa kembali input berikut:</p><ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if (session('success'))<div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-900" role="status">{{ session('success') }}</div>@endif

    <x-ui.card class="max-w-3xl">
        <form method="POST" action="{{ $editing ? route('admin.blog.categories.update', $category) : route('admin.blog.categories.store') }}" class="space-y-5">
            @csrf
            @if ($editing) @method('PUT') @endif
            <label class="block"><span class="text-sm font-bold text-slate-800">Nama</span><input name="name" value="{{ old('name', $category->name) }}" required maxlength="100" class="mt-2 min-h-11 w-full rounded-xl border border-slate-300 px-3"></label>
            <label class="block"><span class="text-sm font-bold text-slate-800">Slug</span><input name="slug" value="{{ old('slug', $category->slug) }}" maxlength="120" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" class="mt-2 min-h-11 w-full rounded-xl border border-slate-300 px-3" placeholder="otomatis-dari-nama"></label>
            <label class="block"><span class="text-sm font-bold text-slate-800">Deskripsi</span><textarea name="description" maxlength="1000" rows="4" class="mt-2 w-full rounded-xl border border-slate-300 p-3">{{ old('description', $category->description) }}</textarea></label>
            <div class="grid gap-5 sm:grid-cols-2"><label><span class="text-sm font-bold text-slate-800">Meta title</span><input name="meta_title" value="{{ old('meta_title', $category->meta_title) }}" maxlength="180" class="mt-2 min-h-11 w-full rounded-xl border border-slate-300 px-3"></label><label><span class="text-sm font-bold text-slate-800">Meta description</span><textarea name="meta_description" maxlength="320" rows="3" class="mt-2 w-full rounded-xl border border-slate-300 p-3">{{ old('meta_description', $category->meta_description) }}</textarea></label></div>
            <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active)) class="size-5 rounded border-slate-300"><span class="text-sm font-bold text-slate-800">Kategori aktif</span></label>
            <x-ui.button type="submit">{{ $editing ? 'Simpan perubahan' : 'Buat kategori' }}</x-ui.button>
        </form>
    </x-ui.card>

    @if ($editing && $category->is_active)
        <form method="POST" action="{{ route('admin.blog.categories.destroy', $category) }}" class="mt-6 flex max-w-3xl justify-end">@csrf @method('DELETE')<x-ui.confirm-action tone="danger" title="Nonaktifkan kategori?" description="Artikel tidak dihapus, tetapi kategori dan artikelnya tidak ditampilkan di katalog publik sampai diaktifkan kembali." confirm-text="Ya, nonaktifkan">Nonaktifkan kategori</x-ui.confirm-action></form>
    @endif
@endsection
