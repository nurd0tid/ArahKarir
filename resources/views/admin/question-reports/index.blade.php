@extends('layouts.admin')
@section('title', 'Question Reports')
@section('content')
<x-ui.page-header eyebrow="Exam · Content QA" title="Question Reports" description="Triage laporan member berdasarkan exact attempt item dan immutable question version." />

<form method="GET" class="ui-card mb-6 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4" data-report-filters>
    <label><span class="text-xs font-bold uppercase tracking-wider text-slate-500">Status</span><select name="status" class="mt-1 min-h-11 w-full rounded-xl border border-slate-300 px-3"><option value="">Semua</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ str($status->value)->replace('_',' ')->title() }}</option>@endforeach</select></label>
    <label><span class="text-xs font-bold uppercase tracking-wider text-slate-500">Issue</span><select name="triage_issue_type" class="mt-1 min-h-11 w-full rounded-xl border border-slate-300 px-3"><option value="">Semua</option>@foreach($issueTypes as $issue)<option value="{{ $issue->value }}" @selected(request('triage_issue_type') === $issue->value)>{{ str($issue->value)->replace('_',' ')->title() }}</option>@endforeach</select></label>
    <label><span class="text-xs font-bold uppercase tracking-wider text-slate-500">Dari tanggal</span><input type="date" name="date_from" value="{{ request('date_from') }}" class="mt-1 min-h-11 w-full rounded-xl border border-slate-300 px-3"></label>
    <div class="flex items-end gap-2"><x-ui.button type="submit">Filter</x-ui.button><x-ui.button href="{{ route('admin.question-reports.index') }}" variant="secondary">Reset</x-ui.button></div>
</form>

<div class="space-y-3" data-report-queue>
@forelse($reports as $report)
    <article class="ui-card p-4 sm:p-5"><div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"><div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><a href="{{ route('admin.question-reports.show', $report) }}" class="font-black text-slate-950 hover:text-brand-700">{{ $report->public_id }}</a><x-ui.status-badge :tone="$report->status->value === 'open' ? 'warning' : 'neutral'">{{ str($report->status->value)->replace('_',' ')->title() }}</x-ui.status-badge><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">v{{ $report->questionVersion->version_no }}</span></div><p class="mt-2 truncate text-sm text-slate-600">{{ $report->examSet->title }} · {{ $report->examSubtest->title }} · {{ $report->stage->name }}</p><p class="mt-1 text-xs text-slate-500">{{ $report->reporter->name }} · {{ $report->created_at->diffForHumans() }} · Assignee: {{ $report->assignee?->name ?? 'Belum ditetapkan' }}</p></div><x-ui.button href="{{ route('admin.question-reports.show', $report) }}" variant="secondary">Tinjau detail</x-ui.button></div></article>
@empty
    <x-ui.empty-state icon="message-square-warning" title="Tidak ada laporan" description="Ubah filter atau tunggu laporan baru dari member." />
@endforelse
</div>
<div class="mt-6">{{ $reports->links() }}</div>
@endsection
