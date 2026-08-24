@extends('layouts.auth')

@section('title', 'Daftar Akun')

@section('content')
    @php($loadingPreview = $loadingPreview ?? false)
    <section class="ui-card p-6 sm:p-8" aria-labelledby="register-title">
        <div class="text-center"><img src="{{ asset('images/brand-mark.svg') }}" alt="" class="mx-auto size-14"><p class="mt-4 text-xs font-bold uppercase tracking-[.2em] text-brand-700">Mulai dari sini</p><h1 id="register-title" class="mt-2 text-3xl font-bold text-slate-950">Buat akun ArahKarier</h1><p class="mt-2 text-sm leading-6 text-slate-600">Simpan progres belajar dan temukan katalog sesuai kebutuhanmu.</p></div>

        @if ($errors->any())<div class="mt-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert" tabindex="-1" data-validation-summary><p class="font-bold">Periksa kembali data berikut:</p><ul class="mt-2 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

        <form method="POST" action="{{ route('register.store') }}" class="mt-7 space-y-5" data-loading-form>
            @csrf
            <input type="hidden" name="terms_document_id" value="{{ config('site.legal.terms_document_id') }}">
            <input type="hidden" name="privacy_document_id" value="{{ config('site.legal.privacy_document_id') }}">

            <label class="block"><span class="text-sm font-bold text-slate-800">Nama lengkap</span><input name="name" value="{{ old('name') }}" required autocomplete="name" maxlength="120" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 px-4 text-base focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-100" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>@error('name')<span id="name-error" class="mt-2 block text-sm font-semibold text-red-700">{{ $message }}</span>@enderror</label>
            <label class="block"><span class="text-sm font-bold text-slate-800">Email</span><input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" maxlength="255" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 px-4 text-base focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-100" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>@error('email')<span id="email-error" class="mt-2 block text-sm font-semibold text-red-700">{{ $message }}</span>@enderror</label>
            <div class="grid gap-5 sm:grid-cols-2">
                <label><span class="text-sm font-bold text-slate-800">Password</span><input type="password" name="password" required autocomplete="new-password" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 px-4 text-base focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-100" aria-describedby="password-help @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>@error('password')<span id="password-error" class="mt-2 block text-sm font-semibold text-red-700">{{ $message }}</span>@enderror</label>
                <label><span class="text-sm font-bold text-slate-800">Konfirmasi password</span><input type="password" name="password_confirmation" required autocomplete="new-password" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 px-4 text-base focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-100"></label>
            </div>
            <p id="password-help" class="text-xs leading-5 text-slate-500">Minimal 10 karakter dengan huruf besar, huruf kecil, angka, dan simbol.</p>

            <div class="space-y-3 rounded-2xl bg-slate-50 p-4 text-sm leading-6 text-slate-700">
                <label class="flex items-start gap-3"><input type="checkbox" name="terms_accepted" value="1" required class="mt-1 size-5 shrink-0 rounded border-slate-300 text-brand-700" @error('terms_accepted') aria-invalid="true" @enderror><span>Saya menyetujui <a href="{{ route('public.terms') }}" target="_blank" rel="noopener" class="font-bold text-brand-800 underline">Syarat & Ketentuan</a> versi {{ config('site.legal.terms_revision') }}.</span></label>@error('terms_accepted')<p class="text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
                <label class="flex items-start gap-3"><input type="checkbox" name="privacy_accepted" value="1" required class="mt-1 size-5 shrink-0 rounded border-slate-300 text-brand-700" @error('privacy_accepted') aria-invalid="true" @enderror><span>Saya telah membaca dan menyetujui <a href="{{ route('public.privacy') }}" target="_blank" rel="noopener" class="font-bold text-brand-800 underline">Kebijakan Privasi</a> versi {{ config('site.legal.privacy_revision') }}.</span></label>@error('privacy_accepted')<p class="text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
            </div>

            <x-ui.button type="submit" class="w-full" data-loading-button :disabled="$loadingPreview" :aria-busy="$loadingPreview ? 'true' : null"><span @class(['hidden' => $loadingPreview]) data-idle-label>Daftar dan kirim kode</span><span @class(['items-center gap-2' => true, 'hidden' => ! $loadingPreview, 'inline-flex' => $loadingPreview]) data-loading-label><span class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white motion-reduce:animate-none"></span>Memproses…</span></x-ui.button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-brand-800 hover:underline">Masuk</a></p>
    </section>
@endsection
