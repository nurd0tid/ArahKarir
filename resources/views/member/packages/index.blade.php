@extends('layouts.member')

@section('title', 'Paket Belajar')

@section('content')
    <x-ui.page-header eyebrow="Paket belajar" title="Pilih akses yang sesuai tujuanmu" description="Harga, periode, dan entitlement dihitung oleh server. Membuka halaman atau kembali dari checkout tidak pernah mengaktifkan akses secara otomatis.">
        <x-slot:actions>
            <x-ui.button href="{{ route('member.transactions.index') }}" variant="secondary"><i data-lucide="scroll-text" class="size-4" aria-hidden="true"></i>Riwayat transaksi</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($errors->has('purchase'))
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert" tabindex="-1" data-validation-summary>
            <p class="font-bold">Paket belum dapat diproses</p>
            <p class="mt-1">{{ $errors->first('purchase') }}</p>
        </div>
    @endif

    @if ($errorPreview ?? false)
        <x-ui.error-state title="Paket belum dapat dimuat" description="Tidak ada harga sementara yang ditampilkan. Muat ulang untuk meminta data terbaru dari server.">
            <x-slot:action><x-ui.button href="{{ url()->current() }}" variant="secondary">Muat ulang</x-ui.button></x-slot:action>
        </x-ui.error-state>
    @elseif ($loadingPreview ?? false)
        <div class="grid gap-5 lg:grid-cols-2 2xl:grid-cols-3" aria-busy="true">
            @foreach (range(1, 3) as $item)
                <x-ui.card><x-ui.skeleton label="Memuat paket {{ $item }}" /></x-ui.card>
            @endforeach
        </div>
    @elseif (empty($plans))
        <x-ui.empty-state title="Belum ada paket tersedia" description="Paket yang aktif akan muncul di sini setelah harga server dipublikasikan.">
            <x-slot:action><x-ui.button href="{{ route('member.dashboard') }}" variant="secondary">Kembali ke dashboard</x-ui.button></x-slot:action>
        </x-ui.empty-state>
    @else
        <div class="grid items-start gap-5 lg:grid-cols-2 2xl:grid-cols-3" data-plan-grid>
            @foreach ($plans as $plan)
                <article class="group relative flex h-full flex-col overflow-hidden rounded-3xl border bg-white p-5 shadow-[0_18px_50px_-30px_rgb(15_23_42/0.45)] transition duration-200 motion-safe:hover:-translate-y-1 motion-reduce:transition-none sm:p-6 {{ $plan->featured ? 'border-brand-400 ring-2 ring-brand-100' : 'border-slate-200' }}" data-plan-card="{{ $plan->code }}">
                    @if ($plan->featured)
                        <div class="absolute right-0 top-0 rounded-bl-2xl bg-brand-700 px-4 py-2 text-xs font-bold text-white">Direkomendasikan</div>
                    @endif
                    <div class="flex items-start gap-3 pr-20">
                        <x-ui.icon-tile icon="badge-check" />
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-[0.14em] text-brand-700">{{ str($plan->code)->replace('_', ' ') }}</p>
                            <h2 class="mt-1 text-xl font-bold text-slate-950">{{ $plan->name }}</h2>
                        </div>
                    </div>
                    <p class="mt-4 text-sm leading-6 text-slate-600">{{ $plan->description }}</p>
                    <div class="mt-5 flex flex-wrap items-end gap-x-3 gap-y-1">
                        <p class="text-3xl font-black tracking-tight text-slate-950">{{ $plan->price }}</p>
                        <p class="pb-1 text-sm text-slate-500">/ {{ $plan->duration }}</p>
                    </div>
                    @if ($plan->active)
                        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900"><span class="font-bold">Paket aktif</span>@if ($plan->activeUntil) hingga {{ $plan->activeUntil }}@endif</div>
                    @endif
                    <div class="my-5 h-px bg-slate-200"></div>
                    <h3 class="text-sm font-bold text-slate-950">Yang kamu dapatkan</h3>
                    @if ($plan->features === [])
                        <p class="mt-3 text-sm leading-6 text-slate-600">Katalog seluruh tahap dan resource yang ditandai gratis tetap dapat ditemukan.</p>
                    @else
                        <ul class="mt-3 flex-1 space-y-3 text-sm leading-5 text-slate-700">
                            @foreach ($plan->features as $feature)
                                <li class="flex gap-2"><i data-lucide="check" class="mt-0.5 size-4 shrink-0 text-brand-700" aria-hidden="true"></i><span>{{ $feature }}</span></li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="mt-6">
                        @if ($plan->purchasable)
                            <form method="POST" action="{{ route('member.packages.purchase', $plan->publicId) }}" data-loading-form>
                                @csrf
                                <input type="hidden" name="idempotency_key" value="{{ $plan->idempotencyKey }}">
                                <x-ui.button type="submit" class="w-full" data-loading-button>
                                    <span data-idle-label>{{ $plan->active ? 'Perpanjang paket' : 'Pilih paket' }}</span>
                                    <span class="hidden items-center gap-2" data-loading-label><span class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white motion-reduce:animate-none" aria-hidden="true"></span>Membuat order…</span>
                                </x-ui.button>
                            </form>
                        @else
                            <button type="button" class="min-h-11 w-full rounded-xl border border-slate-300 bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-600" disabled>Termasuk akses dasar</button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
        <p class="mt-6 text-center text-xs leading-5 text-slate-500">Aktivasi premium hanya terjadi setelah webhook pembayaran sah diterima. Harga pada order disalin dari harga server saat order dibuat.</p>
    @endif
@endsection
