@extends('layouts.member')

@section('title', 'Bantuan')

@section('content')
    <x-ui.page-header eyebrow="Layanan Konsumen" title="Tiket Bantuan" description="Pantau kendala akun, pembelajaran, ujian, atau transaksi melalui nomor tiket yang tersimpan.">
        <x-slot:action><x-ui.button href="{{ route('member.support.create') }}">Buat tiket</x-ui.button></x-slot:action>
    </x-ui.page-header>

    @if ($tickets->isEmpty())
        <x-ui.empty-state title="Belum ada tiket" description="Buat tiket ketika kamu memerlukan bantuan yang perlu ditelusuri oleh tim layanan konsumen."><x-slot:action><x-ui.button href="{{ route('member.support.create') }}">Buat tiket pertama</x-ui.button></x-slot:action></x-ui.empty-state>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($tickets as $ticket)
                <a href="{{ route('member.support.show', $ticket) }}" class="ui-card flex min-h-44 flex-col p-5 transition hover:border-brand-300 hover:-translate-y-0.5 motion-reduce:transition-none">
                    <div class="flex items-center justify-between gap-3"><x-ui.status-badge :tone="in_array($ticket->status, ['resolved', 'closed'], true) ? 'success' : 'info'">{{ str($ticket->status)->replace('_', ' ')->title() }}</x-ui.status-badge><span class="text-xs text-slate-500">{{ $ticket->created_at?->translatedFormat('d M Y') }}</span></div>
                    <h2 class="mt-4 font-black text-slate-950">{{ $ticket->subject }}</h2><p class="mt-2 line-clamp-2 text-sm leading-6 text-slate-600">{{ $ticket->message }}</p><span class="mt-auto pt-4 text-xs font-bold text-brand-800">#{{ $ticket->public_id }}</span>
                </a>
            @endforeach
        </div>
        <div class="mt-8">{{ $tickets->links() }}</div>
    @endif
@endsection
