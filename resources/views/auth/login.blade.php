@extends('layouts.auth')

@section('title', ($backofficeLogin ?? false) ? 'Masuk Backoffice' : 'Masuk')

@section('content')
    <section class="ui-card p-6 sm:p-8" aria-labelledby="login-title">
        <div class="text-center"><img src="{{ asset('images/brand-mark.svg') }}" alt="" class="mx-auto size-14"><p class="mt-4 text-xs font-black uppercase tracking-[0.18em] text-brand-700">{{ ($backofficeLogin ?? false) ? 'Portal operasional' : 'Portal belajar' }}</p><h1 id="login-title" class="mt-2 text-3xl font-bold text-slate-950">{{ ($backofficeLogin ?? false) ? 'Masuk Backoffice' : 'Masuk ke akun' }}</h1><p class="mt-2 text-sm text-slate-600">{{ ($backofficeLogin ?? false) ? 'Khusus Superadmin, Admin, Staff, dan Customer Service.' : 'Lanjutkan progres belajar dari perangkatmu.' }}</p></div>
        @if (session('status'))<div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900" role="status">{{ session('status') }}</div>@endif
        <form method="POST" action="{{ route('login.store') }}" class="mt-7 space-y-5" data-loading-form data-auth-login-form @if($loadingPreview ?? false) data-loading-preview @endif>
            @csrf
            @if ($backofficeLogin ?? false)<input type="hidden" name="login_context" value="backoffice">@endif
            <label class="block"><span class="text-sm font-bold text-slate-800">Email</span><input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 px-4 text-base" @if($errors->any()) aria-invalid="true" aria-describedby="login-error" @endif></label>
            <label class="block"><span class="text-sm font-bold text-slate-800">Password</span><input type="password" name="password" required autocomplete="current-password" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 px-4 text-base" @if($errors->any()) aria-invalid="true" aria-describedby="login-error" @endif><span id="login-error" @class(['mt-2 block text-sm font-semibold text-red-700' => true, 'hidden' => ! $errors->any()]) role="alert" data-auth-login-error>@if($errors->any())Email atau password tidak sesuai, atau akun belum dapat digunakan.@endif</span></label>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center {{ ($backofficeLogin ?? false) ? '' : 'sm:justify-between' }}">
                <label class="flex min-h-11 cursor-pointer items-center gap-3 text-sm text-slate-700"><input type="checkbox" name="remember" value="1" class="size-5 rounded border-slate-300 text-brand-700 focus:ring-brand-500"><span>Ingat saya di perangkat ini</span></label>
                @unless ($backofficeLogin ?? false)<a href="{{ route('password.request') }}" class="inline-flex min-h-11 items-center text-sm font-bold text-brand-800 hover:underline">Lupa password?</a>@endunless
            </div>
            @if ($loadingPreview ?? false)
                <x-ui.button type="submit" class="w-full" data-loading-button disabled aria-busy="true"><span class="hidden" data-idle-label>Masuk</span><span class="inline-flex" data-loading-label>Memeriksa…</span></x-ui.button>
            @else
                <x-ui.button type="submit" class="w-full" data-loading-button aria-busy="false"><span data-idle-label>Masuk</span><span class="hidden" data-loading-label>Memeriksa…</span></x-ui.button>
            @endif
        </form>
        @unless ($backofficeLogin ?? false)<p class="mt-6 text-center text-sm text-slate-600">Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-brand-800 hover:underline">Daftar</a></p>@endunless
        @if ($backofficeLogin ?? false)<p class="mt-6 text-center text-xs leading-5 text-slate-500">Pemulihan akun privileged hanya dapat diminta oleh operator berizin dari dashboard. Seluruh permintaan dicatat.</p>@endif
    </section>
@endsection
