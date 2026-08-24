@extends('layouts.admin')

@section('title', $title)

@section('content')
    <x-ui.page-header :eyebrow="$eyebrow" :title="$title" :description="$description" />

    <form method="GET" action="{{ url()->current() }}" class="ui-card mb-6 grid gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end" role="search">
        <label class="block">
            <span class="text-sm font-bold text-slate-800">Cari data</span>
            <input name="q" value="{{ $search }}" maxlength="100" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 px-4 text-base focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-100" placeholder="ID publik, nama, judul, atau status">
        </label>
        <div class="flex gap-2">
            <x-ui.button type="submit">Cari</x-ui.button>
            @if ($search !== '')
                <x-ui.button href="{{ url()->current() }}" variant="secondary">Reset</x-ui.button>
            @endif
        </div>
    </form>

    @if ($rows->isEmpty())
        <x-ui.empty-state title="Belum ada data" description="Tidak ada record yang cocok dengan filter saat ini. Seed demo akan mengisi domain yang memang tersedia.">
            <x-slot:action>
                @if ($search !== '')
                    <x-ui.button href="{{ url()->current() }}" variant="secondary">Hapus pencarian</x-ui.button>
                @endif
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <x-ui.card :padding="false" class="overflow-hidden">
            <div class="overflow-x-auto" data-admin-operations-table>
                <table class="min-w-[52rem] w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-bold uppercase tracking-wide text-slate-500">
                        <tr>@foreach ($columns as $label)<th scope="col" class="px-5 py-4">{{ $label }}</th>@endforeach<th scope="col" class="px-5 py-4 text-right">Aksi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($rows as $row)
                            <tr class="hover:bg-slate-50/80">
                                @foreach ($columns as $column => $label)
                                    <td class="max-w-xs px-5 py-4 align-top text-slate-700 first:font-semibold first:text-slate-950">
                                        <span class="line-clamp-3 break-words">{{ $row[$column] }}</span>
                                    </td>
                                @endforeach
                                <td class="px-5 py-4 text-right"><a href="{{ $row['_detail_url'] }}" class="inline-flex min-h-11 items-center gap-2 whitespace-nowrap rounded-xl border border-slate-300 px-4 text-sm font-black text-brand-800 hover:border-brand-400 hover:bg-brand-50">Lihat detail <i data-lucide="arrow-up-right" class="size-4" aria-hidden="true"></i></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
        <div class="mt-6">{{ $rows->links() }}</div>
    @endif
@endsection
