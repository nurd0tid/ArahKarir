@extends('layouts.auth')

@section('title', 'Atur Ulang Password')

@section('content')
    <section class="ui-card p-6 sm:p-8" aria-labelledby="reset-title">
        <div class="text-center">
            <img src="{{ asset('images/brand-mark.svg') }}" alt="" class="mx-auto size-14">
            <h1 id="reset-title" class="mt-5 text-3xl font-bold text-slate-950">Buat password baru</h1>
            <p class="mt-2 text-sm leading-6 text-slate-600">Gunakan minimal 10 karakter dengan huruf besar, huruf kecil, angka, dan simbol.</p>
        </div>

        <form method="POST" action="{{ route('password.update') }}" class="mt-7 space-y-5" data-loading-form>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label class="block">
                <span class="text-sm font-bold text-slate-800">Email</span>
                <input type="email" name="email" value="{{ old('email', $request->email) }}" required autocomplete="email" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 px-4 text-base" @error('email') aria-invalid="true" aria-describedby="reset-email-error" @enderror>
                @error('email')<span id="reset-email-error" class="mt-2 block text-sm font-semibold text-red-700" role="alert">{{ $message }}</span>@enderror
            </label>
            <label class="block">
                <span class="text-sm font-bold text-slate-800">Password baru</span>
                <input type="password" name="password" required autocomplete="new-password" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 px-4 text-base" @error('password') aria-invalid="true" aria-describedby="reset-password-error" @enderror>
                @error('password')<span id="reset-password-error" class="mt-2 block text-sm font-semibold text-red-700" role="alert">{{ $message }}</span>@enderror
            </label>
            <label class="block">
                <span class="text-sm font-bold text-slate-800">Konfirmasi password baru</span>
                <input type="password" name="password_confirmation" required autocomplete="new-password" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 px-4 text-base">
            </label>
            <x-ui.button type="submit" class="w-full" data-loading-button>
                <span data-idle-label>Atur ulang password</span>
                <span class="hidden" data-loading-label>Menyimpan…</span>
            </x-ui.button>
        </form>
    </section>
@endsection
