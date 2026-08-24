@extends('layouts.public')

@section('title', 'Layanan Konsumen ArahKarir')
@section('meta_description', 'Hubungi layanan konsumen ArahKarir melalui kanal resmi atau tiket bantuan yang dapat dilacak untuk kendala akun, belajar, ujian, dan transaksi.')
@section('canonical', url('/layanan-konsumen'))
@section('og_title', 'Layanan Konsumen ArahKarir')

@section('content')
    @php
        $canCreateTicket = auth()->check() && auth()->user()?->hasRole('Member');
        $channels = collect([
            ['url' => config('site.contact.whatsapp_url'), 'icon' => 'message-circle', 'title' => 'WhatsApp', 'description' => 'Konsultasi langsung untuk kendala akun, paket, transaksi, atau akses belajar.', 'cta' => 'Mulai percakapan', 'tone' => 'emerald'],
            ['url' => config('site.contact.telegram_url'), 'icon' => 'send', 'title' => 'Telegram Group', 'description' => 'Bergabung ke ruang diskusi gratis dan ikuti pengumuman komunitas ArahKarir.', 'cta' => 'Gabung grup sekarang', 'tone' => 'sky'],
            ['url' => config('site.contact.email') ? 'mailto:'.config('site.contact.email') : null, 'icon' => 'mail', 'title' => 'Email Support', 'description' => config('site.contact.email') ?: 'Kirim kronologi lengkap melalui alamat dukungan resmi.', 'cta' => 'Tulis email', 'tone' => 'brand'],
        ])->filter(fn (array $channel): bool => filled($channel['url']))->values();
    @endphp

    <section class="relative overflow-hidden border-b border-brand-100 bg-[linear-gradient(105deg,#eef6ff_0%,#e9f1ff_48%,#eeeafe_100%)]">
        <x-ui.page-container class="relative grid min-h-[20rem] items-center gap-6 pt-12 sm:min-h-[22rem] sm:pt-16 md:grid-cols-[minmax(0,1fr)_22rem] md:pt-0 lg:grid-cols-[minmax(0,1fr)_28rem]">
            <div class="relative z-10 pb-10 md:py-16">
                <p class="text-sm font-black uppercase tracking-[0.18em] text-brand-700">Kami siap membantu</p>
                <h1 class="mt-4 max-w-3xl text-4xl font-black tracking-tight text-slate-950 sm:text-5xl">Layanan Konsumen</h1>
                <p class="mt-5 max-w-2xl text-base leading-7 text-slate-700 sm:text-lg">Temukan jalur bantuan yang tepat untuk pertanyaan teknis, strategi belajar, paket, atau kendala di tengah perjalananmu.</p>
            </div>
            <div class="relative mx-auto h-64 w-full max-w-sm self-end sm:h-72 md:h-80 lg:h-[22rem]" data-consumer-hero-image data-public-page-hero-image>
                <div class="absolute inset-x-5 bottom-0 h-[72%] rounded-t-[9rem] bg-brand-700/10" aria-hidden="true"></div>
                <img src="{{ asset('images/homepage/cta-student.webp') }}" width="640" height="640" alt="Pendamping layanan konsumen ArahKarir" class="absolute inset-0 size-full object-contain object-bottom" fetchpriority="high">
            </div>
        </x-ui.page-container>
    </section>

    <section class="relative overflow-hidden py-16 sm:py-20 lg:py-24">
        <div class="pointer-events-none absolute inset-x-0 top-24 -z-10 h-[42rem] bg-[radial-gradient(circle_at_center,rgba(224,214,255,.55),transparent_68%)]" aria-hidden="true"></div>
        <x-ui.page-container>
            <div class="mx-auto max-w-3xl text-center">
                <x-ui.status-badge tone="info">Mari terhubung</x-ui.status-badge>
                <h2 class="mt-5 text-3xl font-black tracking-tight text-brand-800 sm:text-4xl">Butuh bantuan teknis?</h2>
                <p class="mx-auto mt-4 max-w-2xl text-base leading-7 text-slate-600">Ada pertanyaan soal fitur atau paket? Ingin konsultasi strategi belajar? Pilih kanal resmi di bawah—tim kami akan membantu dengan konteks yang jelas dan aman.</p>
            </div>

            @if ($channels->isNotEmpty())
                <div class="mx-auto mt-10 grid max-w-5xl gap-5 md:grid-cols-3" data-consumer-channels>
                    @foreach ($channels as $channel)
                        <a href="{{ $channel['url'] }}" @if(str_starts_with($channel['url'], 'http')) target="_blank" rel="noopener noreferrer" @endif data-support-channel="{{ str($channel['title'])->slug() }}" class="group flex min-h-64 flex-col items-center rounded-3xl border border-slate-200 bg-white px-6 py-8 text-center shadow-[0_24px_60px_-36px_rgb(15_23_42/0.45)] transition hover:-translate-y-1 hover:border-brand-300 hover:shadow-[0_28px_70px_-34px_rgb(4_120_87/0.4)] focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-brand-200 motion-reduce:transition-none">
                            <span @class(['grid size-16 place-items-center rounded-full ring-1', 'bg-emerald-50 text-emerald-700 ring-emerald-100' => $channel['tone'] === 'emerald', 'bg-sky-50 text-sky-700 ring-sky-100' => $channel['tone'] === 'sky', 'bg-brand-50 text-brand-700 ring-brand-100' => $channel['tone'] === 'brand'])><i data-lucide="{{ $channel['icon'] }}" class="size-8" aria-hidden="true"></i></span>
                            <h3 class="mt-6 text-2xl font-black text-slate-950">{{ $channel['title'] }}</h3>
                            <p class="mt-3 flex-1 text-sm leading-6 text-slate-600">{{ $channel['description'] }}</p>
                            <span class="mt-5 inline-flex items-center gap-2 font-black text-brand-800">{{ $channel['cta'] }} <i data-lucide="arrow-up-right" class="size-4 transition group-hover:translate-x-0.5 group-hover:-translate-y-0.5 motion-reduce:transition-none" aria-hidden="true"></i></span>
                        </a>
                    @endforeach
                </div>
            @endif

            <div class="mx-auto mt-10 grid max-w-5xl overflow-hidden rounded-[2rem] border border-brand-200 bg-brand-950 text-white shadow-[0_28px_80px_-42px_rgb(6_78_59/0.8)] lg:grid-cols-[minmax(0,1fr)_22rem]">
                <div class="p-7 sm:p-9">
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-start"><span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-white/10 text-brand-200"><i data-lucide="life-buoy" class="size-7" aria-hidden="true"></i></span><div><p class="text-xs font-black uppercase tracking-[0.18em] text-brand-300">Bantuan yang dapat dilacak</p><h2 class="mt-2 text-2xl font-black sm:text-3xl">Buat tiket melalui akunmu</h2><p class="mt-3 max-w-2xl text-sm leading-7 text-brand-50/80">Tiket memiliki nomor referensi, riwayat status, dan hanya dapat dibuka oleh pemilik akun serta petugas berizin. Jangan pernah menyertakan password, OTP, atau jawaban ujian.</p><x-ui.button href="{{ $canCreateTicket ? route('member.support.create') : route('login') }}" variant="inverse" class="mt-6">{{ $canCreateTicket ? 'Buat tiket bantuan' : 'Masuk sebagai member' }}</x-ui.button></div></div>
                </div>
                <aside class="border-t border-white/10 bg-white/5 p-7 lg:border-l lg:border-t-0" aria-label="Informasi sebelum menghubungi">
                    <p class="text-xs font-black uppercase tracking-[0.18em] text-brand-300">Siapkan informasi ini</p>
                    <ul class="mt-5 space-y-4 text-sm leading-6 text-brand-50/85"><li class="flex gap-3"><i data-lucide="check-circle-2" class="mt-0.5 size-5 shrink-0 text-brand-300"></i>Halaman, waktu, dan kronologi kendala.</li><li class="flex gap-3"><i data-lucide="check-circle-2" class="mt-0.5 size-5 shrink-0 text-brand-300"></i>Request ID atau nomor transaksi yang aman.</li><li class="flex gap-3"><i data-lucide="shield-check" class="mt-0.5 size-5 shrink-0 text-brand-300"></i>Screenshot yang sudah menyembunyikan data pribadi.</li></ul>
                    @if (config('site.contact.support_hours'))<p class="mt-6 rounded-xl bg-white/10 p-4 text-sm text-brand-50">Jam respons: {{ config('site.contact.support_hours') }}</p>@endif
                </aside>
            </div>

            @if ($channels->isEmpty())
                <div class="mx-auto mt-8 max-w-5xl rounded-2xl border border-amber-200 bg-amber-50 p-5 text-center text-sm leading-6 text-amber-900" role="status">Kanal eksternal sedang diperbarui. Tiket bantuan tetap tersedia setelah login dan menjadi jalur resmi yang dapat dilacak.</div>
            @endif

            <div class="mt-12 text-center"><p class="text-sm font-bold text-slate-500">Ikuti kabar ArahKarir</p><div class="mt-4 flex justify-center gap-3"><a href="{{ config('site.social.instagram_url') }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram ArahKarir" class="grid size-12 place-items-center rounded-full bg-slate-950 text-white transition hover:bg-brand-800 motion-reduce:transition-none"><svg viewBox="0 0 24 24" class="size-5 fill-current" aria-hidden="true"><path d="M7.8 2h8.4A5.8 5.8 0 0 1 22 7.8v8.4a5.8 5.8 0 0 1-5.8 5.8H7.8A5.8 5.8 0 0 1 2 16.2V7.8A5.8 5.8 0 0 1 7.8 2Zm-.2 2A3.6 3.6 0 0 0 4 7.6v8.8A3.6 3.6 0 0 0 7.6 20h8.8a3.6 3.6 0 0 0 3.6-3.6V7.6A3.6 3.6 0 0 0 16.4 4H7.6Zm9.65 1.5a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5ZM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10Zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z"/></svg></a><a href="{{ config('site.social.tiktok_url') }}" target="_blank" rel="noopener noreferrer" aria-label="TikTok ArahKarir" class="grid size-12 place-items-center rounded-full bg-slate-700 text-white transition hover:bg-brand-800 motion-reduce:transition-none"><svg viewBox="0 0 24 24" class="size-5 fill-current" aria-hidden="true"><path d="M15.5 3c.4 2.1 1.6 3.4 3.5 3.9v3.2a8.2 8.2 0 0 1-3.5-1.2v6.3a6.2 6.2 0 1 1-5.4-6.1v3.3a3 3 0 1 0 2.1 2.8V3h3.3Z"/></svg></a></div></div>
        </x-ui.page-container>
    </section>
@endsection
