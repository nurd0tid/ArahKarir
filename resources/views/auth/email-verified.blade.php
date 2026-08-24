@extends('layouts.auth')

@section('title', 'Email Terverifikasi')

@section('content')
    <section class="ui-card p-8 text-center" aria-labelledby="verified-title">
        <div class="mx-auto grid size-16 place-items-center rounded-full bg-emerald-100 text-emerald-800"><i data-lucide="check" class="size-8" aria-hidden="true"></i></div>
        <h1 id="verified-title" class="mt-5 text-3xl font-bold text-slate-950">Email berhasil diverifikasi</h1>
        <p class="mx-auto mt-3 max-w-md text-sm leading-7 text-slate-600">Akunmu sudah memiliki email terverifikasi. Tahap berikutnya adalah masuk ke portal dan melengkapi profil belajar.</p>
        <x-ui.button href="{{ route('home') }}" class="mt-7">Kembali ke beranda</x-ui.button>
    </section>
@endsection
