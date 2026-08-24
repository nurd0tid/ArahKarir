@extends('layouts.member')

@section('title', 'Detail Tiket')

@section('content')
    <x-ui.page-header eyebrow="Tiket #{{ $ticket->public_id }}" :title="$ticket->subject" description="Detail ini hanya dapat dibuka oleh pemilik tiket dan petugas berizin." />
    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <x-ui.card><p class="whitespace-pre-line text-sm leading-7 text-slate-700">{{ $ticket->message }}</p></x-ui.card>
        <aside class="space-y-4"><x-ui.card><dl class="space-y-4 text-sm"><div><dt class="font-bold text-slate-500">Status</dt><dd class="mt-1 font-black text-slate-950">{{ str($ticket->status)->replace('_', ' ')->title() }}</dd></div><div><dt class="font-bold text-slate-500">Kategori</dt><dd class="mt-1 text-slate-800">{{ str($ticket->category)->title() }}</dd></div><div><dt class="font-bold text-slate-500">Dibuat</dt><dd class="mt-1 text-slate-800">{{ $ticket->created_at?->translatedFormat('d F Y, H:i') }}</dd></div></dl></x-ui.card><x-ui.button href="{{ route('member.support.index') }}" variant="secondary" class="w-full">Kembali ke daftar</x-ui.button></aside>
    </div>
@endsection
