@extends('layouts.admin')

@section('title', 'Pola Backoffice')

@section('content')
    <x-ui.page-header
        eyebrow="Backoffice foundation"
        title="Tabel, filter, dan bounded actions"
        description="Pola canonical untuk data admin: query-string stabil, pagination server-side, mobile cards, filter sheet, modal, dan confirmation penting."
    >
        <x-slot:actions>
            <x-ui.modal name="admin-bounded-modal" title="Detail tugas konten" description="Modal hanya digunakan untuk interaksi singkat yang tidak memerlukan halaman penuh.">
                <x-slot:trigger><x-ui.button type="button" variant="secondary">Buka modal</x-ui.button></x-slot:trigger>
                <p class="text-sm leading-6 text-slate-600">Reviewer dapat membaca ringkasan dan memilih tindak lanjut tanpa kehilangan posisi pada tabel.</p>
                <x-slot:footer><x-ui.button type="button" data-autofocus onclick="document.getElementById('admin-bounded-modal').close()">Tutup</x-ui.button></x-slot:footer>
            </x-ui.modal>
            <x-ui.confirm-action type="button" tone="danger" title="Arsipkan tugas terpilih?" description="Tugas hilang dari antrean aktif, tetapi bukti audit dan riwayat tetap disimpan." confirm-text="Ya, arsipkan">Coba konfirmasi</x-ui.confirm-action>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($state === 'success')
        <div role="status" class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-semibold text-emerald-900">Filter dimuat dan state URL siap dibagikan.</div>
    @endif

    @if ($state === 'error')
        <div data-validation-summary tabindex="-1" role="alert" class="mb-5 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900">
            <p class="font-bold">Data belum dapat dimuat.</p><p class="mt-1">Pertahankan filter lalu coba kembali. Request ID aman tersedia pada error shell jika masalah berlanjut.</p>
        </div>
    @endif

    <x-ui.card :padding="false">
        <x-admin.filter-panel
            name="admin-patterns-filter"
            :action="url()->current()"
            :active-count="$activeFilterCount"
            :clear-href="url()->current()"
        >
            <label class="block"><span class="mb-2 block text-sm font-bold text-slate-800">Cari tugas</span><input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" class="min-h-11 w-full rounded-xl border border-slate-300 px-3" placeholder="Judul atau penanggung jawab"></label>
            <label class="block"><span class="mb-2 block text-sm font-bold text-slate-800">Status</span><select name="status" class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3"><option value="">Semua status</option>@foreach (['draft' => 'Draft', 'review' => 'Perlu review', 'ready' => 'Siap'] as $value => $label)<option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>@endforeach</select></label>
        </x-admin.filter-panel>

        @if ($state === 'loading')
            <div aria-busy="true" aria-label="Memuat data admin" class="space-y-3 p-5">
                @foreach (range(1, 5) as $row)<x-ui.skeleton class="h-16 w-full rounded-xl" />@endforeach
            </div>
        @elseif ($state === 'empty' || $items->isEmpty())
            <div class="p-5"><x-ui.empty-state title="Tidak ada tugas yang cocok" description="Ubah filter atau bersihkan pencarian untuk melihat data lain." /></div>
        @elseif ($state === 'error')
            <div class="p-5"><x-ui.error-state title="Daftar gagal dimuat" description="Filter tetap tersimpan. Muat ulang atau hubungi support dengan request ID pada halaman error." /></div>
        @else
            <x-admin.responsive-data-list label="Tugas operasional">
                <x-slot:desktop>
                    <table class="w-full min-w-[52rem] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Tugas</th><th class="px-5 py-3">Area</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Pemilik</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($items as $item)
                                <tr><td class="px-5 py-4 font-bold text-slate-950">{{ $item['title'] }}</td><td class="px-5 py-4 text-slate-600">{{ $item['area'] }}</td><td class="px-5 py-4"><x-ui.status-badge :tone="$item['status'] === 'ready' ? 'success' : ($item['status'] === 'review' ? 'warning' : 'neutral')">{{ $item['status_label'] }}</x-ui.status-badge></td><td class="px-5 py-4 text-slate-600">{{ $item['owner'] }}</td><td class="px-5 py-4 text-right"><x-ui.button type="button" variant="ghost" onclick="window.dispatchEvent(new CustomEvent('open-modal', { detail: 'admin-bounded-modal' }))">Detail</x-ui.button></td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-slot:desktop>
                <x-slot:mobile>
                    @foreach ($items as $item)
                        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="flex items-start justify-between gap-3"><div><h2 class="font-bold text-slate-950">{{ $item['title'] }}</h2><p class="mt-1 text-sm text-slate-500">{{ $item['area'] }} · {{ $item['owner'] }}</p></div><x-ui.status-badge :tone="$item['status'] === 'ready' ? 'success' : ($item['status'] === 'review' ? 'warning' : 'neutral')">{{ $item['status_label'] }}</x-ui.status-badge></div>
                            <x-ui.button type="button" variant="secondary" class="mt-4 w-full" onclick="window.dispatchEvent(new CustomEvent('open-modal', { detail: 'admin-bounded-modal' }))">Lihat detail</x-ui.button>
                        </article>
                    @endforeach
                </x-slot:mobile>
            </x-admin.responsive-data-list>
            <div class="border-t border-slate-200 p-5">{{ $items->links() }}</div>
        @endif
    </x-ui.card>
@endsection
