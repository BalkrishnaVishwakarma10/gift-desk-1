@extends('layouts.app')

@section('page_title', 'Project Details')
@section('page_subtitle', 'Review project configurations, client contacts, timelines, and notes')

@section('page_actions')
    <a class="btn" href="{{ route('projects.index') }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><polyline points="15 18 9 12 15 6"/></svg>
        Back to Projects
    </a>
    <a class="btn btn-primary" href="{{ route('projects.edit', $project) }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5Z"/></svg>
        Edit Project
    </a>
@endsection

@section('content')
<div class="grid grid-2" style="gap: 20px;">
    {{-- General Information --}}
    <div class="card card-pad">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="9" y1="3" x2="9" y2="21"/><line x1="15" y1="3" x2="15" y2="21"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="3" y1="15" x2="21" y2="15"/></svg>
            General Information
        </h3>
        <div style="display:flex; flex-direction:column; gap:12px;">
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Project Name</span>
                <strong>{{ $project->name }}</strong>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Project Code</span>
                <strong style="font-family:'IBM Plex Mono',monospace;">{{ $project->code }}</strong>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px; align-items:center;">
                <span class="muted">Status</span>
                <span class="badge badge-info">{{ str_replace('_', ' ', $project->status) }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Product Name</span>
                <span>{{ $project->product_name ?: '—' }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Box Pack Size</span>
                <span>{{ $project->box_pack_size ? $project->box_pack_size . ' units per box' : '—' }}</span>
            </div>
            <div style="display:flex; justify-content:space-between;">
                <span class="muted">Order Amount</span>
                <strong>₹{{ number_format((float)$project->amount, 2) }}</strong>
            </div>
        </div>
    </div>

    {{-- Client Details --}}
    <div class="card card-pad">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Client Details
        </h3>
        <div style="display:flex; flex-direction:column; gap:12px;">
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Client Name</span>
                <strong>{{ $project->client_name }}</strong>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Client Email</span>
                <span>{{ $project->client_email ?: '—' }}</span>
            </div>
            <div style="display:flex; justify-content:space-between;">
                <span class="muted">Client Phone</span>
                <span>{{ $project->client_phone ?: '—' }}</span>
            </div>
        </div>
    </div>

    {{-- Timeline Card --}}
    <div class="card card-pad">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            Timeline Schedule
        </h3>
        <div style="display:flex; flex-direction:column; gap:12px;">
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Start Date</span>
                <span>{{ optional($project->start_date)->format('d M Y') ?: 'Not set' }}</span>
            </div>
            <div style="display:flex; justify-content:space-between;">
                <span class="muted">End Date</span>
                <span>{{ optional($project->end_date)->format('d M Y') ?: 'Not set' }}</span>
            </div>
        </div>
    </div>

    {{-- Notes & Description --}}
    <div class="card card-pad">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
            Description & Notes
        </h3>
        <div style="display:flex; flex-direction:column; gap:12px;">
            <div>
                <span class="muted" style="display:block; margin-bottom:4px;">Description</span>
                <p style="margin:0; font-size:0.9rem; line-height:1.4;">{{ $project->description ?: 'No description provided.' }}</p>
            </div>
            <div style="border-top:1px dashed var(--color-border); padding-top:10px;">
                <span class="muted" style="display:block; margin-bottom:4px;">Internal Notes</span>
                <p style="margin:0; font-size:0.9rem; line-height:1.4;">{{ $project->notes ?: 'No notes available.' }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
