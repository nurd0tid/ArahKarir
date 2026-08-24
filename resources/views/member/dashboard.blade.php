@extends('layouts.member')

@section('title', 'Dashboard Member')

@section('content')
    <x-ui.page-header eyebrow="Portal member" title="Selamat datang, {{ $user->name }}" description="Katalog pembelajaran tetap dapat kamu temukan. Lengkapi profil sebelum menjalankan aktivitas belajar tertentu." />

    @if (! $completion->complete)
        <section class="mb-6 rounded-2xl border border-sky-200 bg-sky-50 p-5" aria-labelledby="profile-notice-title">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div><p id="profile-notice-title" class="font-bold text-sky-950">Lengkapi data diri untuk mulai belajar</p><p class="mt-1 text-sm leading-6 text-sky-900">Kelengkapan saat ini {{ $completion->percent }}%. Dashboard dan katalog tetap terbuka tanpa membocorkan konten terkunci.</p></div>
                <x-ui.button href="{{ route('member.profile.show') }}" class="shrink-0">Lengkapi profil</x-ui.button>
            </div>
        </section>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-6">
            <x-ui.card class="border-brand-200 bg-gradient-to-br from-brand-800 to-brand-950 text-white">
                <x-ui.status-badge tone="warning">Program aktif</x-ui.status-badge><h2 class="mt-4 text-2xl font-bold sm:text-3xl">Temukan jalur belajarmu</h2><p class="mt-2 max-w-2xl text-sm leading-6 text-brand-100">Tahap 1, 2, dan 3 tetap discoverable. Server akan memeriksa profil dan entitlement sebelum membuka pelaksanaan atau isi terlindungi.</p><x-ui.button href="{{ route('member.learning.index') }}" variant="inverse" class="mt-6">Buka katalog belajar</x-ui.button>
            </x-ui.card>
            <div class="grid gap-4 sm:grid-cols-3">
                @foreach ([['Tahap 1', 'Dasar dan latihan terstruktur', 'sparkles'], ['Tahap 2', 'Pendalaman kompetensi', 'bar-chart-3'], ['Tahap 3', 'Persiapan lanjutan', 'shield-check']] as [$label, $description, $icon])
                    <x-ui.card class="group"><x-ui.icon-tile :icon="$icon" /><h3 class="mt-4 font-bold text-slate-950">{{ $label }}</h3><p class="mt-1 text-sm leading-6 text-slate-500">{{ $description }}</p></x-ui.card>
                @endforeach
            </div>
        </div>
        <aside class="space-y-6" aria-label="Ringkasan profil">
            <x-member.xp-avatar-widget :user="$user" :avatar-url="$avatarUrl" :xp="$xp" :access-tier="$accessTier" />
            <x-ui.card class="text-center"><p class="font-bold text-slate-950">{{ $profile?->username ? '@'.$profile->username : 'Username belum diatur' }}</p><p class="mt-1 text-sm text-slate-500">Profil {{ $completion->percent }}%</p></x-ui.card>
        </aside>
    </div>

    @if (session('profile_gate_route'))
        <div class="fixed bottom-4 left-4 right-4 z-30 rounded-2xl border border-amber-200 bg-white p-4 shadow-xl sm:left-auto sm:max-w-sm"><p class="text-sm font-semibold text-slate-900">Lengkapi profil untuk membuka tindakan ini.</p><a href="{{ session('profile_gate_route') }}" class="mt-2 inline-flex min-h-11 items-center font-bold text-brand-800 hover:underline">Lengkapi profil</a></div>
    @endif
@endsection
