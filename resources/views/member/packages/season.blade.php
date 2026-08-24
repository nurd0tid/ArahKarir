@extends('layouts.member')

@section('title', 'Paket '.$season->name)

@section('content')
    <x-ui.page-header eyebrow="Paket belajar" title="Akses {{ $season->name }}" description="Season historis tetap dapat ditemukan, tetapi konten terlindungi hanya dibuka oleh entitlement yang sesuai." />
    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]"><x-ui.card><x-ui.status-badge tone="warning">Paket diperlukan</x-ui.status-badge><h2 class="mt-4 text-2xl font-bold text-slate-950">Pilih akses untuk {{ $season->name }}</h2><p class="mt-2 text-sm leading-6 text-slate-600">Rincian plan dan harga akan dihitung server oleh domain commerce. Tidak ada akses yang aktif hanya karena halaman ini dibuka.</p><x-ui.button href="{{ route('member.dashboard') }}" variant="secondary" class="mt-6">Kembali ke dashboard</x-ui.button></x-ui.card><x-ui.locked-state title="Season belum terbuka" description="Aktifkan paket yang memberikan entitlement season ini." /></div>
@endsection
