@extends('layouts.auth')

@section('title', 'Lupa Password')

@section('content')
    <section class="ui-card p-6 sm:p-8" aria-labelledby="forgot-title">
        <div class="text-center">
            <img src="{{ asset('images/brand-mark.svg') }}" alt="" class="mx-auto size-14">
            <h1 id="forgot-title" class="mt-5 text-3xl font-bold text-slate-950">Lupa password?</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">Masukkan email akun. Jika akun tersedia, kami mengirim tautan reset melalui kanal email yang aman.</p>
        </div>

        @if (session('status'))
            <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900" role="status">Permintaan diterima. Periksa email kamu bila akun tersebut terdaftar.</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="mt-7 space-y-5" data-loading-form>
            @csrf
            <label class="block">
                <span class="text-sm font-bold text-slate-800">Email</span>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 px-4 text-base" @error('email') aria-invalid="true" aria-describedby="forgot-email-error" @enderror>
                @error('email')<span id="forgot-email-error" class="mt-2 block text-sm font-semibold text-red-700" role="alert">{{ $message }}</span>@enderror
            </label>
            <x-ui.button type="submit" class="w-full" data-loading-button>
                <span data-idle-label>Kirim tautan reset</span>
                <span class="hidden" data-loading-label>Mengirim…</span>
            </x-ui.button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600"><a href="{{ route('login') }}" class="font-bold text-brand-800 hover:underline">Kembali ke login</a></p>
    </section>
@endsection
