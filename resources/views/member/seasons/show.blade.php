@extends('layouts.member')

@section('title', $season->name)

@section('content')
    <x-ui.page-header eyebrow="Season" :title="$season->name" description="Konteks program tersedia untuk akunmu. Pilih season ini dari selector untuk menjadikannya aktif." />
    <x-ui.card class="max-w-3xl"><div class="flex flex-wrap items-center gap-2"><x-ui.status-badge tone="success">{{ $season->status->label() }}</x-ui.status-badge><span class="text-sm text-slate-500">{{ $season->year }}</span></div><p class="mt-4 text-sm leading-6 text-slate-600">Katalog Tahap 1, 2, dan 3 akan mengikuti season aktif, sedangkan pelaksanaan resource tetap diverifikasi berdasarkan profil dan entitlement.</p><form method="POST" action="{{ route('member.seasons.activate', $season->public_id) }}" class="mt-6">@csrf <x-ui.button type="submit">Jadikan season aktif</x-ui.button></form></x-ui.card>
@endsection
