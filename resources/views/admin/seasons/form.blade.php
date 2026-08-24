@extends('layouts.admin')

@section('title', $season->exists ? 'Edit Season' : 'Buat Season')

@section('content')
    <x-ui.page-header eyebrow="Programs" :title="$season->exists ? 'Edit season' : 'Buat season'" description="Visibility dan entitlement adalah dua keputusan berbeda; keduanya dikonfigurasi eksplisit." />

    @if ($errors->any())
        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-5 text-sm text-red-900" role="alert" tabindex="-1" data-validation-summary>
            <p class="font-bold">Periksa data season:</p>
            <ul class="mt-2 list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $season->exists ? route('admin.seasons.update', $season) : route('admin.seasons.store') }}" data-loading-form class="max-w-4xl space-y-6">
        @csrf
        @if($season->exists) @method('PUT') @endif

        <x-ui.card>
            <div class="grid gap-5 sm:grid-cols-2">
                <label class="block"><span class="text-sm font-bold text-slate-800">Kode</span><input name="code" required maxlength="60" value="{{ old('code', $season->code) }}" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 px-4 uppercase"></label>
                <label class="block"><span class="text-sm font-bold text-slate-800">Nama</span><input name="name" required maxlength="160" value="{{ old('name', $season->name) }}" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 px-4"></label>
                <label class="block"><span class="text-sm font-bold text-slate-800">Tahun</span><input type="number" name="year" min="2000" max="2200" required value="{{ old('year', $season->year ?? now()->year) }}" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 px-4"></label>
                <label class="block"><span class="text-sm font-bold text-slate-800">Status</span><select name="status" required class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 bg-white px-4">@foreach(\App\Enums\SeasonStatus::cases() as $status)<option value="{{ $status->value }}" @selected(old('status', $season->status?->value) === $status->value)>{{ $status->label() }}</option>@endforeach</select></label>
                <label class="block"><span class="text-sm font-bold text-slate-800">Mulai</span><input type="datetime-local" name="starts_at" value="{{ old('starts_at', $season->starts_at?->format('Y-m-d\TH:i')) }}" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 px-4"></label>
                <label class="block"><span class="text-sm font-bold text-slate-800">Berakhir</span><input type="datetime-local" name="ends_at" value="{{ old('ends_at', $season->ends_at?->format('Y-m-d\TH:i')) }}" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 px-4"></label>
                <label class="block"><span class="text-sm font-bold text-slate-800">Urutan tampil</span><input type="number" name="display_order" min="0" max="65535" required value="{{ old('display_order', $season->display_order ?? 0) }}" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 px-4"></label>
            </div>
        </x-ui.card>

        <x-ui.card x-data="{ protectedSeason: {{ \Illuminate\Support\Js::from((bool) old('requires_entitlement', $season->requires_entitlement))->toHtml() }} }">
            <h2 class="text-lg font-bold text-slate-950">Akses member</h2>
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <label class="flex min-h-12 items-center gap-3 rounded-xl border border-slate-200 p-3"><input type="hidden" name="is_selectable" value="0"><input type="checkbox" name="is_selectable" value="1" @checked(old('is_selectable', $season->is_selectable))><span class="font-semibold">Tampil di selector</span></label>
                <label class="flex min-h-12 items-center gap-3 rounded-xl border border-slate-200 p-3"><input type="hidden" name="is_default" value="0"><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $season->is_default))><span class="font-semibold">Season default</span></label>
                <label class="flex min-h-12 items-center gap-3 rounded-xl border border-slate-200 p-3 sm:col-span-2"><input type="hidden" name="requires_entitlement" value="0"><input type="checkbox" name="requires_entitlement" value="1" x-model="protectedSeason"><span><strong class="block">Memerlukan entitlement</strong><span class="text-xs text-slate-500">Jangan gunakan nama plan sebagai authority.</span></span></label>
                <label class="block sm:col-span-2" x-show="protectedSeason"><span class="text-sm font-bold text-slate-800">Kode entitlement</span><input name="required_entitlement_code" :disabled="! protectedSeason" value="{{ old('required_entitlement_code', $season->required_entitlement_code) }}" placeholder="season.example.read" class="mt-2 min-h-12 w-full rounded-xl border border-slate-300 px-4"></label>
            </div>
        </x-ui.card>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-ui.button href="{{ route('admin.seasons.index') }}" variant="secondary">Batal</x-ui.button>
            <x-ui.button type="submit" data-loading-button :disabled="$loadingPreview ?? false" :aria-busy="($loadingPreview ?? false) ? 'true' : 'false'"><span data-idle-label @class(['hidden' => $loadingPreview ?? false])>Simpan season</span><span data-loading-label @class(['inline-flex' => $loadingPreview ?? false, 'hidden' => ! ($loadingPreview ?? false)])>Menyimpan…</span></x-ui.button>
        </div>
    </form>
@endsection
