@extends('layouts.member')

@section('title', 'Riwayat Transaksi')

@section('content')
    <x-ui.page-header eyebrow="Akun" title="Riwayat transaksi" description="Pantau status order dan pembayaran. Redirect browser tidak dianggap sebagai bukti pembayaran.">
        <x-slot:actions><x-ui.button href="{{ route('member.packages.index') }}" variant="secondary">Lihat paket</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    @if ($errors->has('payment'))
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert" tabindex="-1" data-validation-summary><p class="font-bold">Pembayaran tidak dapat diulang</p><p class="mt-1">{{ $errors->first('payment') }}</p></div>
    @endif

    @if (session('payment_reference'))
        <div class="mb-6 rounded-2xl border border-sky-200 bg-sky-50 p-4 text-sm text-sky-950" role="status"><p class="font-bold">Sesi sandbox tersedia</p><p class="mt-1 break-all font-mono text-xs">{{ session('payment_reference') }}</p></div>
    @endif

    @if ($errorPreview ?? false)
        <x-ui.error-state title="Riwayat belum dapat dimuat" description="Order tidak diubah. Coba muat ulang untuk mengambil status terbaru dari server."><x-slot:action><x-ui.button href="{{ url()->current() }}" variant="secondary">Muat ulang</x-ui.button></x-slot:action></x-ui.error-state>
    @elseif ($loadingPreview ?? false)
        <x-ui.card aria-busy="true"><x-ui.skeleton label="Memuat riwayat transaksi" /></x-ui.card>
    @elseif ($orders->isEmpty())
        <x-ui.empty-state title="Belum ada transaksi" description="Pilih paket belajar untuk membuat order pertamamu. Tidak ada transaksi contoh atau status palsu yang ditampilkan."><x-slot:action><x-ui.button href="{{ route('member.packages.index') }}">Beli paket</x-ui.button></x-slot:action></x-ui.empty-state>
    @else
        <x-ui.card :padding="false" class="overflow-hidden">
            <div class="hidden overflow-x-auto md:block" data-transaction-table>
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-4">Order</th><th class="px-5 py-4">Paket</th><th class="px-5 py-4">Jumlah</th><th class="px-5 py-4">Status</th><th class="px-5 py-4">Dibuat</th><th class="px-5 py-4 text-right">Tindakan</th></tr></thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($orders as $order)
                            <tr><td class="px-5 py-4"><span class="font-mono text-xs text-slate-700">{{ $order->publicId }}</span></td><td class="px-5 py-4 font-semibold text-slate-950">{{ $order->planName }}</td><td class="px-5 py-4 text-slate-700">{{ $order->amount }}</td><td class="px-5 py-4"><x-ui.status-badge :tone="$order->statusTone">{{ $order->statusLabel }}</x-ui.status-badge>@if ($order->paymentStatus)<p class="mt-1 text-xs text-slate-500">Payment: {{ $order->paymentStatus }}</p>@endif</td><td class="px-5 py-4 text-slate-600">{{ $order->createdAt }}@if ($order->paidAt)<p class="mt-1 text-xs">Lunas {{ $order->paidAt }}</p>@endif</td><td class="px-5 py-4 text-right">@if ($order->retryable)<form method="POST" action="{{ route('member.transactions.payment.retry', $order->publicId) }}" data-loading-form>@csrf <x-ui.button type="submit" variant="secondary" data-loading-button><span data-idle-label>Coba bayar</span><span class="hidden" data-loading-label>Memproses…</span></x-ui.button></form>@else<span class="text-xs text-slate-500">Tidak ada tindakan</span>@endif</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <ol class="divide-y divide-slate-200 md:hidden" data-transaction-cards>
                @foreach ($orders as $order)
                    <li class="p-5"><div class="flex flex-wrap items-start justify-between gap-3"><div class="min-w-0"><p class="font-bold text-slate-950">{{ $order->planName }}</p><p class="mt-1 break-all font-mono text-xs text-slate-500">{{ $order->publicId }}</p></div><x-ui.status-badge :tone="$order->statusTone">{{ $order->statusLabel }}</x-ui.status-badge></div><dl class="mt-4 grid grid-cols-2 gap-3 text-sm"><div><dt class="text-xs text-slate-500">Jumlah</dt><dd class="mt-1 font-semibold text-slate-900">{{ $order->amount }}</dd></div><div><dt class="text-xs text-slate-500">Dibuat</dt><dd class="mt-1 text-slate-700">{{ $order->createdAt }}</dd></div></dl>@if ($order->retryable)<form method="POST" action="{{ route('member.transactions.payment.retry', $order->publicId) }}" class="mt-4" data-loading-form>@csrf <x-ui.button type="submit" variant="secondary" class="w-full" data-loading-button><span data-idle-label>Coba bayar</span><span class="hidden" data-loading-label>Memproses…</span></x-ui.button></form>@endif</li>
                @endforeach
            </ol>
        </x-ui.card>
        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
@endsection
