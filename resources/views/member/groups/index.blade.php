@extends('layouts.member')

@section('title', 'Grup Belajar')

@section('content')
    <x-ui.page-header eyebrow="Komunitas" title="Grup Belajar" description="Pilih komunitas yang sesuai. URL undangan rahasia baru dibaca server sesudah profil dan entitlement diverifikasi." />

    @if ($loadingPreview ?? false)
        <x-ui.card aria-busy="true"><x-ui.skeleton label="Memuat pilihan grup" /></x-ui.card>
    @elseif ($errorPreview ?? false)
        <x-ui.error-state title="Grup belum dapat dimuat" description="URL undangan tidak disertakan pada respons gagal."><x-slot:action><x-ui.button href="{{ url()->current() }}" variant="secondary">Muat ulang</x-ui.button></x-slot:action></x-ui.error-state>
    @elseif (empty($groups))
        <x-ui.empty-state title="Belum ada grup aktif" description="Kembali setelah pengelola menerbitkan komunitas untuk season ini." />
    @else
        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <x-ui.card>
                <div class="flex items-start gap-4"><x-ui.icon-tile icon="users" /><div><h2 class="text-xl font-bold text-slate-950">Belajar bersama, tetap aman</h2><p class="mt-2 text-sm leading-6 text-slate-600">Katalog hanya menunjukkan provider, deskripsi, dan status akses. Invite link tidak pernah ada di page source awal.</p></div></div>
                <div class="mt-6 flex flex-wrap gap-2">@foreach ($groups as $group)<x-ui.status-badge :tone="$group->statusTone">{{ $group->providerLabel }} · {{ $group->statusLabel }}</x-ui.status-badge>@endforeach</div>
            </x-ui.card>

            <x-ui.modal name="learning-group-picker" title="Grup Belajar ArahKarier" description="Pilih grup yang ingin kamu ikuti.">
                <x-slot:trigger><button type="button" class="flex min-h-44 w-full flex-col items-center justify-center rounded-2xl bg-brand-800 p-6 text-center text-white shadow-lg hover:bg-brand-900" data-open-group-modal><i data-lucide="users" class="size-9" aria-hidden="true"></i><span class="mt-3 text-lg font-bold">Pilih grup belajar</span><span class="mt-1 text-sm text-brand-100">{{ count($groups) }} pilihan tersedia</span></button></x-slot:trigger>
                <div class="grid gap-3 sm:grid-cols-3" data-group-list>
                    @foreach ($groups as $group)
                        <article class="flex min-h-48 flex-col rounded-2xl border border-slate-200 p-4 text-center" data-group-card="{{ $group->publicId }}" data-access-state="{{ $group->accessState }}">
                            <span class="mx-auto grid size-12 place-items-center rounded-2xl {{ $group->provider === 'telegram' ? 'bg-sky-50 text-sky-700' : ($group->provider === 'whatsapp' ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-indigo-700') }}"><i data-lucide="users" class="size-6" aria-hidden="true"></i></span>
                            <h3 class="mt-3 text-sm font-bold text-slate-950">{{ $group->name }}</h3>
                            <p class="mt-1 flex-1 text-xs leading-5 text-slate-600">{{ $group->summary }}</p>
                            @if ($group->joinUrl)
                                <form method="POST" action="{{ $group->joinUrl }}" class="mt-3">@csrf<button type="submit" class="min-h-11 w-full rounded-xl bg-brand-700 px-3 py-2 text-sm font-bold text-white hover:bg-brand-800" @if ($loop->first) data-autofocus @endif>{{ $group->ctaLabel }} · {{ $group->statusLabel }}</button></form>
                            @else
                                <x-ui.button href="{{ route('member.packages.index') }}" variant="secondary" class="mt-3 w-full">{{ $group->ctaLabel }}</x-ui.button>
                            @endif
                        </article>
                    @endforeach
                </div>
            </x-ui.modal>
        </div>
    @endif
@endsection
