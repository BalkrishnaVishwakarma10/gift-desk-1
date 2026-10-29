@extends('layouts.app')

@section('page_title', 'Project Details')
@section('page_subtitle', 'Review project configurations, client contacts, timelines, packaging, and delivery settings')

@section('page_actions')
    <a class="btn" href="{{ route('projects.index') }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><polyline points="15 18 9 12 15 6"/></svg>
        Back to Projects
    </a>
    @if(auth()->user()?->isAdmin())
        <button type="button" class="btn" onclick="openSendToClientModal({{ $project->id }}, '{{ addslashes($project->name) }}')" style="display:inline-flex; align-items:center; gap:6px; background:var(--color-surface); border:1.5px solid var(--color-brand); color:var(--color-brand); font-weight:600;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
            Send to Client
        </button>
        <a class="btn btn-primary" href="{{ route('projects.edit', $project) }}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5Z"/></svg>
            Edit Project
        </a>
    @endif
@endsection

@section('content')
<div class="grid grid-2" style="gap: 20px;">
    {{-- Card 1: Project Information --}}
    <div class="card card-pad">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="9" y1="3" x2="9" y2="21"/><line x1="15" y1="3" x2="15" y2="21"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="3" y1="15" x2="21" y2="15"/></svg>
            Project Information
        </h3>
        <div style="display:flex; flex-direction:column; gap:12px;">
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Project Name</span>
                <strong>{{ $project->name }}</strong>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Project ID</span>
                <strong style="font-family:'IBM Plex Mono',monospace;">{{ $project->code }}</strong>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Project Mode</span>
                <span>{{ $project->project_mode ?: '—' }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px; align-items:center;">
                <span class="muted">Status</span>
                <span class="badge badge-info">{{ str_replace('_', ' ', $project->status) }}</span>
            </div>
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

    {{-- Card 2: Client Details --}}
    <div class="card card-pad">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Client Information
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
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Client Phone</span>
                <span>{{ $project->client_phone ?: '—' }}</span>
            </div>
            @if($project->client_alternate_phone)
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Alternate Phone</span>
                <span>{{ $project->client_alternate_phone }}</span>
            </div>
            @endif
            <div style="display:flex; justify-content:space-between;">
                <span class="muted">Client GST</span>
                <span>{{ $project->client_gst ?: '—' }}</span>
            </div>
        </div>
    </div>

    {{-- Card 3: Purchase Order --}}
    <div class="card card-pad">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            Purchase Order
        </h3>
        <div style="display:flex; flex-direction:column; gap:12px;">
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">PO Number</span>
                <span>{{ $project->po_number ?: '—' }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">PO Date</span>
                <span>{{ optional($project->po_date)->format('d M Y') ?: '—' }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Total Orders Quantity</span>
                <span>{{ $project->order_quantity ? number_format((int)$project->order_quantity) . ' orders' : '—' }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Project Value</span>
                <span>{{ $project->project_value ? '₹' . number_format((float)$project->project_value, 2) : '—' }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Amount Per Item</span>
                <strong>₹{{ number_format((float)$project->amount, 2) }}</strong>
            </div>
            @php
                $packSize = max(1, (int) ($project->box_pack_size ?? 1));
                $calculatedOrderVal = (float) $project->amount * $packSize;
            @endphp
            <div style="display:flex; justify-content:space-between;">
                <span class="muted">Amount Per Order (Pack of {{ $packSize }})</span>
                <strong style="color:var(--color-brand);">₹{{ number_format($calculatedOrderVal, 2) }}</strong>
            </div>
        </div>
    </div>

    {{-- Card 4: Product Information & Plant Items --}}
    <div class="card card-pad">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            Product & Plant Requirements
        </h3>
        <div style="display:flex; flex-direction:column; gap:12px;">
            @if(is_array($project->plant_items) && count($project->plant_items) > 0)
                <div style="border-bottom:1px dashed var(--color-border); padding-bottom:10px;">
                    <span class="muted" style="display:block; margin-bottom:6px;">Plant Items & Quantities</span>
                    <div style="display:flex; flex-direction:column; gap:6px;">
                        @foreach($project->plant_items as $pItem)
                            @if(!empty($pItem['name']))
                                <div style="display:flex; justify-content:space-between; font-size:0.9rem; background:var(--color-background-soft); padding:6px 12px; border-radius:6px; border:1px solid var(--color-border);">
                                    <strong style="color:var(--color-text);">{{ $pItem['name'] }}</strong>
                                    <span style="color:var(--color-brand-strong); font-weight:600;">{{ !empty($pItem['quantity']) ? $pItem['quantity'] . ' units' : '—' }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @else
                <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                    <span class="muted">Product Names</span>
                    <span>{{ $project->product_name ?: '—' }}</span>
                </div>
            @endif

            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Box Pack Size</span>
                <span>{{ $project->box_pack_size ? $project->box_pack_size . ' units per box' : '—' }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Pot Type</span>
                <span>{{ $project->pot_type ?: '—' }}</span>
            </div>
            <div style="display:flex; justify-content:space-between;">
                <span class="muted">Pot Size</span>
                <span>{{ $project->pot_size ?: '—' }}</span>
            </div>
        </div>
    </div>

    {{-- Card 5: Packaging --}}
    <div class="card card-pad">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
            Packaging Details
        </h3>
        <div style="display:flex; flex-direction:column; gap:12px;">
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Box Type</span>
                <span>{{ $project->box_type ?: '—' }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Sub Box Type</span>
                <span>{{ $project->sub_box_type ?: '—' }}</span>
            </div>
            <div>
                <span class="muted" style="display:block; margin-bottom:6px;">Branding</span>
                @if(is_array($project->branding) && count($project->branding) > 0)
                    <div style="display:flex; flex-wrap:wrap; gap:6px;">
                        @foreach($project->branding as $b)
                            <span style="background:var(--color-brand-soft); color:var(--color-brand-strong); font-size:0.8rem; font-weight:600; padding:3px 10px; border-radius:12px; border:1px solid #b3d9c5;">{{ $b }}</span>
                        @endforeach
                    </div>
                @else
                    <span>—</span>
                @endif
            </div>
        </div>
    </div>

    {{-- Card 6: Delivery Information --}}
    <div class="card card-pad">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
            Delivery Information
        </h3>
        <div style="display:flex; flex-direction:column; gap:12px;">
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Delivery Location</span>
                <span>{{ $project->delivery_location ?: '—' }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Delivery Mode</span>
                <span>{{ $project->delivery_mode ?: '—' }}</span>
            </div>
            <div style="display:flex; justify-content:space-between;">
                <span class="muted">Occasion</span>
                <span>{{ $project->occasion ?: '—' }}</span>
            </div>
        </div>
    </div>

    {{-- Card 7: Description & Notes --}}
    <div class="card card-pad" style="grid-column: span 2;">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
            Description & Notes
        </h3>
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px;">
            <div>
                <span class="muted" style="display:block; margin-bottom:4px;">Description</span>
                <p style="margin:0; font-size:0.9rem; line-height:1.4;">{{ $project->description ?: 'No description provided.' }}</p>
            </div>
            <div>
                <span class="muted" style="display:block; margin-bottom:4px;">Internal Notes</span>
                <p style="margin:0; font-size:0.9rem; line-height:1.4;">{{ $project->notes ?: 'No notes available.' }}</p>
            </div>
        </div>
    </div>
</div>

@if(auth()->user()?->isAdmin())
    @include('projects.partials.send-to-client-modal')
@endif
@endsection
