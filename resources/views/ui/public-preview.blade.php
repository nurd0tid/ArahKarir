@extends('layouts.public')

@section('title', 'Fondasi UI · ArahKarier')

@section('content')
    <section class="overflow-hidden border-b border-brand-100 bg-gradient-to-br from-brand-50 via-white to-amber-50 py-14 sm:py-20">
        <x-ui.page-container>
            <div class="grid items-center gap-10 lg:grid-cols-[1.15fr_0.85fr]">
                <div>
                    <x-ui.status-badge tone="success">Design system v1</x-ui.status-badge>
                    <h1 class="mt-5 max-w-3xl text-4xl font-bold tracking-tight text-slate-950 sm:text-5xl lg:text-6xl">
                        Belajar terarah, tumbuh dengan <span class="text-brand-700">percaya diri.</span>
                    </h1>
                    <p class="mt-5 max-w-2xl text-base leading-7 text-slate-600 sm:text-lg">
                        Fondasi visual ArahKarier memakai hierarchy lapang, card ringan, dan bahasa hijau modern yang konsisten di public site maupun dashboard.
                    </p>
                    <div class="mt-7 flex flex-col gap-3 sm:flex-row">
                        <x-ui.button href="#component-states">Lihat komponen</x-ui.button>
                        <x-ui.button href="{{ route('ui.preview.member') }}" variant="secondary">Buka shell member</x-ui.button>
                    </div>
                </div>

                <x-ui.card class="relative overflow-hidden border-brand-200 bg-brand-900 p-0 text-white">
                    <div class="absolute -right-16 -top-16 size-56 rounded-full bg-brand-500/30 blur-2xl"></div>
                    <div class="relative p-6 sm:p-8">
                        <div class="flex items-center justify-between">
                            <x-ui.icon-tile icon="sparkles" class="bg-white/15 text-white" />
                            <x-ui.status-badge tone="warning">Responsive</x-ui.status-badge>
                        </div>
                        <p class="mt-10 text-sm font-semibold text-brand-200">Progress belajar minggu ini</p>
                        <p class="mt-2 text-4xl font-bold">72%</p>
                        <div class="mt-5 h-2 overflow-hidden rounded-full bg-white/15" aria-label="Progress 72 persen">
                            <div class="h-full w-[72%] rounded-full bg-amber-400"></div>
                        </div>
                        <div class="mt-8 grid grid-cols-2 gap-3 text-sm">
                            <div class="rounded-2xl bg-white/10 p-4"><strong class="block text-2xl">12</strong><span class="text-brand-100">Materi selesai</span></div>
                            <div class="rounded-2xl bg-white/10 p-4"><strong class="block text-2xl">4</strong><span class="text-brand-100">Tryout aktif</span></div>
                        </div>
                    </div>
                </x-ui.card>
            </div>
        </x-ui.page-container>
    </section>

    <section id="component-states" class="scroll-mt-24 py-14 sm:py-20">
        <x-ui.page-container>
            <x-ui.page-header
                eyebrow="Reusable primitives"
                title="State yang jujur dan mudah dipahami"
                heading="h2"
                description="Loading, success, empty, locked, validation, dan error mempunyai tampilan eksplisit tanpa data palsu."
            >
                <x-slot:actions>
                    <x-ui.button type="button" variant="secondary" onclick="AppUI.toast('success', 'Perubahan berhasil disimpan.')">Coba toast</x-ui.button>
                    <x-ui.modal name="foundation-modal" title="Dialog terakses" description="Native dialog menjaga fokus dan dapat ditutup dengan Escape.">
                        <x-slot:trigger>
                            <x-ui.button type="button">Buka modal</x-ui.button>
                        </x-slot:trigger>
                        <p class="text-sm leading-6 text-slate-600">Konten modal dibatasi, dapat discroll pada layar pendek, dan fokus kembali ke trigger setelah ditutup.</p>
                        <label for="modal-note" class="mt-5 block text-sm font-semibold text-slate-800">Catatan</label>
                        <textarea id="modal-note" data-autofocus rows="4" class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-2 text-base" placeholder="Tuliskan catatan singkat"></textarea>
                        <x-slot:footer>
                            <x-ui.button type="button" variant="secondary" onclick="document.getElementById('foundation-modal').close()">Batal</x-ui.button>
                            <x-ui.button type="button" onclick="document.getElementById('foundation-modal').close(); AppUI.toast('success', 'Catatan tersimpan.')">Simpan</x-ui.button>
                        </x-slot:footer>
                    </x-ui.modal>
                </x-slot:actions>
            </x-ui.page-header>

            <div class="grid gap-5 lg:grid-cols-2">
                <x-ui.card>
                    <div class="mb-5 flex items-center justify-between gap-3">
                        <div><p class="font-bold text-slate-950">Loading / skeleton</p><p class="mt-1 text-sm text-slate-500">Mengikuti ukuran konten akhir.</p></div>
                        <x-ui.status-badge tone="info">Loading</x-ui.status-badge>
                    </div>
                    <x-ui.skeleton />
                </x-ui.card>

                <x-ui.card>
                    <div class="flex items-start gap-4">
                        <x-ui.icon-tile icon="check" />
                        <div><p class="font-bold text-slate-950">Success state</p><p class="mt-1 text-sm leading-6 text-slate-600">Perubahan tersimpan dan feedback ringan disampaikan melalui toast.</p></div>
                    </div>
                    <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">Profil belajar sudah sinkron.</div>
                </x-ui.card>

                <x-ui.empty-state title="Belum ada aktivitas" description="Mulai satu materi untuk membangun riwayat belajar.">
                    <x-slot:action><x-ui.button href="{{ route('ui.preview.member.learning') }}">Mulai belajar</x-ui.button></x-slot:action>
                </x-ui.empty-state>

                <x-ui.locked-state>
                    <x-slot:action><x-ui.button href="{{ route('ui.preview.member.packages') }}" variant="secondary">Lihat paket</x-ui.button></x-slot:action>
                </x-ui.locked-state>

                <x-ui.card>
                    <label for="preview-email" class="text-sm font-semibold text-slate-900">Email</label>
                    <input id="preview-email" type="email" value="format-salah" aria-invalid="true" aria-describedby="preview-email-error" class="mt-2 w-full rounded-xl border border-red-400 bg-red-50 px-3 py-2.5 text-base text-slate-900">
                    <p id="preview-email-error" class="mt-2 text-sm font-medium text-red-700">Masukkan format email yang valid.</p>
                </x-ui.card>

                <x-ui.error-state request-id="01K-DEMO-SAFE-ID">
                    <x-slot:action><x-ui.button type="button" variant="secondary">Coba lagi</x-ui.button></x-slot:action>
                </x-ui.error-state>
            </div>

            <x-ui.card class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-bold text-slate-950">Konfirmasi berdampak tinggi</p>
                    <p class="mt-1 text-sm text-slate-600">SweetAlert2 hanya dipakai untuk aksi konsekuensial/destruktif.</p>
                </div>
                <x-ui.confirm-action tone="danger" title="Hapus sesi lain?" description="Semua perangkat lain akan diminta masuk kembali." confirm-text="Ya, keluarkan perangkat">Coba konfirmasi</x-ui.confirm-action>
            </x-ui.card>
        </x-ui.page-container>
    </section>
@endsection
