@extends('layouts.member')

@section('title', 'Buat Tiket Bantuan')

@section('content')
    <x-ui.page-header eyebrow="Layanan Konsumen" title="Buat Tiket Bantuan" description="Jelaskan kendala secara spesifik tanpa menyertakan password, OTP, atau jawaban ujian." />
    <form method="POST" action="{{ route('member.support.store') }}" class="ui-card mx-auto max-w-3xl space-y-5 p-5 sm:p-7" x-data="{ submitting: false }" @submit="submitting = true">
        @csrf
        <label class="block"><span class="text-sm font-bold text-slate-800">Kategori</span><select name="category" required class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 bg-white px-4 text-base" @error('category') aria-invalid="true" aria-describedby="category-error" @enderror><option value="">Pilih kategori</option>@foreach (['account' => 'Akun & keamanan', 'learning' => 'Akses belajar', 'exam' => 'Tryout & soal', 'transaction' => 'Transaksi', 'other' => 'Lainnya'] as $value => $label)<option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>@endforeach</select>@error('category')<span id="category-error" class="mt-1 block text-sm text-red-700">{{ $message }}</span>@enderror</label>
        <label class="block"><span class="text-sm font-bold text-slate-800">Judul kendala</span><input name="subject" value="{{ old('subject') }}" required minlength="8" maxlength="160" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 px-4 text-base" @error('subject') aria-invalid="true" aria-describedby="subject-error" @enderror>@error('subject')<span id="subject-error" class="mt-1 block text-sm text-red-700">{{ $message }}</span>@enderror</label>
        <label class="block"><span class="text-sm font-bold text-slate-800">Detail kendala</span><textarea name="message" required minlength="20" maxlength="3000" rows="8" class="mt-2 w-full rounded-xl border border-slate-300 p-4 text-base" @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ old('message') }}</textarea>@error('message')<span id="message-error" class="mt-1 block text-sm text-red-700">{{ $message }}</span>@enderror</label>
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end"><x-ui.button href="{{ route('member.support.index') }}" variant="secondary">Batal</x-ui.button><x-ui.button type="submit" x-bind:disabled="submitting" x-bind:aria-busy="submitting"><span x-show="!submitting">Kirim tiket</span><span x-show="submitting" x-cloak>Mengirim…</span></x-ui.button></div>
    </form>
@endsection
