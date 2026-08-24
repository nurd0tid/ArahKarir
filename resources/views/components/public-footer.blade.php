@php
    $contactEmail = config('site.contact.email');
    $whatsappUrl = config('site.contact.whatsapp_url');
    $instagramUrl = config('site.social.instagram_url');
    $tiktokUrl = config('site.social.tiktok_url');
    $youtubeUrl = config('site.social.youtube_url');
@endphp

<footer class="border-t border-brand-800 bg-brand-950 text-white">
    <x-ui.page-container class="grid gap-10 py-12 sm:py-16 lg:grid-cols-[1.2fr_0.8fr_0.8fr]">
        <div>
            <x-brand-mark href="{{ url('/') }}" tone="inverse" />
            <p class="mt-5 max-w-xl text-sm leading-7 text-brand-100">{{ config('site.description') }}</p>

            <div class="mt-5 flex items-center gap-3" aria-label="Media sosial ArahKarier">
                <a href="{{ $instagramUrl }}" target="_blank" rel="noopener noreferrer" class="grid size-11 place-items-center rounded-full border border-white/20 text-white transition hover:-translate-y-0.5 hover:bg-white/10 motion-reduce:transition-none" aria-label="Instagram ArahKarier">
                    <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
                </a>
                <a href="{{ $tiktokUrl }}" target="_blank" rel="noopener noreferrer" class="grid size-11 place-items-center rounded-full border border-white/20 text-white transition hover:-translate-y-0.5 hover:bg-white/10 motion-reduce:transition-none" aria-label="TikTok ArahKarier">
                    <svg viewBox="0 0 24 24" class="size-5" fill="currentColor" aria-hidden="true"><path d="M14.4 3h3.1c.3 2.2 1.6 3.7 3.5 4.1v3.1a8 8 0 0 1-3.5-1.1v6.3a6.4 6.4 0 1 1-6.4-6.4c.4 0 .8 0 1.2.1v3.2a3.3 3.3 0 1 0 2.1 3.1V3Z"/></svg>
                </a>
            </div>

            @if ($contactEmail || $whatsappUrl)
                <div class="mt-6 flex flex-wrap gap-3 text-sm font-semibold">
                    @if ($contactEmail)
                        <a href="mailto:{{ $contactEmail }}" class="rounded-xl border border-white/15 px-4 py-2.5 hover:bg-white/10">{{ $contactEmail }}</a>
                    @endif
                    @if ($whatsappUrl)
                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="rounded-xl border border-white/15 px-4 py-2.5 hover:bg-white/10">Hubungi via WhatsApp</a>
                    @endif
                </div>
            @endif
        </div>

        <nav aria-label="Tautan produk">
            <p class="text-sm font-bold uppercase tracking-[0.16em] text-brand-300">Jelajahi</p>
            <ul class="mt-4 space-y-3 text-sm text-brand-100">
                <li><a href="{{ url('/#keunggulan') }}" class="hover:text-white">Keunggulan</a></li>
                <li><a href="{{ url('/#paket-belajar') }}" class="hover:text-white">Paket Belajar</a></li>
                <li><a href="{{ url('/#faq') }}" class="hover:text-white">FAQ</a></li>
                <li><a href="{{ url('/blog') }}" class="hover:text-white">Blog</a></li>
            </ul>
        </nav>

        <nav aria-label="Tautan perusahaan">
            <p class="text-sm font-bold uppercase tracking-[0.16em] text-brand-300">Perusahaan</p>
            <ul class="mt-4 space-y-3 text-sm text-brand-100">
                <li><a href="{{ url('/tentang-kami') }}" class="hover:text-white">Tentang Kami</a></li>
                <li><a href="{{ url('/layanan-konsumen') }}" class="hover:text-white">Layanan Konsumen</a></li>
                <li><a href="{{ url('/terms') }}" class="hover:text-white">Syarat & Ketentuan</a></li>
                <li><a href="{{ url('/privacy') }}" class="hover:text-white">Kebijakan Privasi</a></li>
            </ul>

            @if ($youtubeUrl)
                <div class="mt-6 flex flex-wrap gap-3 text-sm font-semibold">
                    @if ($youtubeUrl)<a href="{{ $youtubeUrl }}" target="_blank" rel="noopener noreferrer" class="hover:text-brand-200">YouTube</a>@endif
                </div>
            @endif
        </nav>
    </x-ui.page-container>

    <div class="border-t border-white/10">
        <x-ui.page-container class="flex flex-col gap-2 py-5 text-xs text-brand-200 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ now()->year }} {{ config('site.brand') }}. Hak cipta dilindungi.</p>
            <p>Belajar terarah untuk keputusan karier yang lebih percaya diri.</p>
        </x-ui.page-container>
    </div>
</footer>
