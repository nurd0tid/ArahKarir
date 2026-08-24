@extends('layouts.admin')

@section('title', $title)

@section('content')
    <x-ui.page-header eyebrow="System" :title="$title" description="Ringkasan konfigurasi non-secret. Nilai sensitif hanya dikelola melalui .env lokal atau secret manager production." />
    @php
        $settings = [
            ['label' => 'Environment', 'value' => app()->environment()],
            ['label' => 'Debug', 'value' => config('app.debug') ? 'Aktif (lokal)' : 'Nonaktif'],
            ['label' => 'Database', 'value' => config('database.default')],
            ['label' => 'Queue', 'value' => config('queue.default')],
            ['label' => 'Cache', 'value' => config('cache.default')],
            ['label' => 'Payment provider', 'value' => config('commerce.default_provider')],
            ['label' => 'Mail transport', 'value' => config('mail.default')],
            ['label' => 'Release', 'value' => config('app.release', 'local')],
        ];
    @endphp
    <x-ui.card :padding="false" class="overflow-hidden"><dl class="divide-y divide-slate-200">@foreach($settings as $setting)<div class="grid gap-1 px-5 py-4 sm:grid-cols-[14rem_1fr]"><dt class="text-sm font-semibold text-slate-500">{{ $setting['label'] }}</dt><dd class="break-words font-mono text-sm font-bold text-slate-900">{{ $setting['value'] }}</dd></div>@endforeach</dl></x-ui.card>
@endsection
