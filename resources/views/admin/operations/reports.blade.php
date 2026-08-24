@extends('layouts.admin')

@section('title', $title)

@section('content')
    <x-ui.page-header eyebrow="Performance" :title="$title" description="Ringkasan dihitung dari sumber data PostgreSQL saat halaman dibuka; bukan angka hardcoded di browser." />
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($metrics as $metric)
            <x-ui.card><p class="text-sm font-semibold text-slate-500">{{ $metric['label'] }}</p><p class="mt-3 text-4xl font-black tracking-tight text-slate-950">{{ number_format($metric['value'], 0, ',', '.') }}</p></x-ui.card>
        @endforeach
    </div>
@endsection
