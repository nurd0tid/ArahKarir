@extends('layouts.auth')

@section('title', 'Verifikasi Email')

@section('content')
    <section class="ui-card p-6 sm:p-8" aria-labelledby="otp-title">
        <div class="text-center"><div class="mx-auto grid size-14 place-items-center rounded-2xl bg-brand-100 text-brand-800"><i data-lucide="shield-check" class="size-7" aria-hidden="true"></i></div><p class="mt-4 text-xs font-bold uppercase tracking-[.2em] text-brand-700">Keamanan akun</p><h1 id="otp-title" class="mt-2 text-3xl font-bold text-slate-950">Verifikasi email</h1><p class="mt-2 text-sm leading-6 text-slate-600">Masukkan kode 6 digit yang dikirim ke <strong class="text-slate-800">{{ $maskedEmail }}</strong>. Kode berlaku 10 menit.</p></div>

        @if (session('success'))<div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-900" role="status">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-950" role="alert">{{ session('error') }}</div>@endif

        @if ($challengeId)
            <form method="POST" action="{{ route('verification.otp.verify') }}" class="mt-7 space-y-5" data-loading-form>
                @csrf
                <input type="hidden" name="challenge_id" value="{{ $challengeId }}">
                <label class="block text-center"><span class="text-sm font-bold text-slate-800">Kode verifikasi</span><input name="otp" value="{{ old('otp') }}" required inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" class="mt-3 min-h-16 w-full rounded-2xl border border-slate-300 px-4 text-center font-mono text-3xl font-bold tracking-[.35em] text-slate-950 focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-100" aria-describedby="otp-help @error('otp') otp-error @enderror" @error('otp') aria-invalid="true" @enderror>@error('otp')<span id="otp-error" data-field-error="otp" class="mt-2 block text-sm font-semibold text-red-700" role="alert" tabindex="-1" data-validation-summary>{{ $message }}</span>@enderror</label>
                <p id="otp-help" class="text-center text-xs leading-5 text-slate-500">Maksimal 5 percobaan. Kode baru akan membatalkan kode sebelumnya.</p>
                <x-ui.button type="submit" class="w-full" data-loading-button><span data-idle-label>Verifikasi email</span><span class="hidden items-center gap-2" data-loading-label><span class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white motion-reduce:animate-none"></span>Memverifikasi…</span></x-ui.button>
            </form>
        @else
            <div class="mt-7 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-950" role="alert"><p class="font-bold">Belum ada kode aktif.</p><p class="mt-1">Kirim kode baru untuk melanjutkan verifikasi.</p></div>
        @endif

        <form method="POST" action="{{ route('verification.otp.resend') }}" class="mt-5 text-center" data-loading-form>@csrf <button type="submit" class="min-h-11 rounded-xl px-4 text-sm font-bold text-brand-800 hover:bg-brand-50" data-loading-button><span data-idle-label>Kirim ulang kode</span><span class="hidden" data-loading-label>Mengirim…</span></button></form>
        <form method="POST" action="{{ route('logout') }}" class="mt-2 text-center">@csrf <button type="submit" class="min-h-11 rounded-xl px-4 text-sm font-semibold text-slate-600 hover:bg-slate-100">Keluar</button></form>
    </section>
@endsection
