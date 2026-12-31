@extends('layouts.app')

@php
    use App\Modules\Rentals\Models\RentalVisit;
    $lockedSite = $selectedSiteId ? $sites->firstWhere('id', $selectedSiteId) : null;
@endphp

@section('page_title', 'Assign Visit')
@section('page_subtitle', $lockedSite ? $lockedSite->site_code.' · '.$lockedSite->company_name : 'Schedule a new site survey or maintenance visit')

@section('page_actions')
    @if ($lockedSite)
        <a class="btn" href="{{ route('rentals.sites.show', $lockedSite) }}">← Back to Site</a>
    @else
        <a class="btn" href="{{ route('rentals.dashboard') }}">← Dashboard</a>
    @endif
    <a class="btn" href="{{ route('rentals.visits.index') }}">All Visits</a>
@endsection

@section('content')
    <div class="card card-pad" style="max-width: 680px;">
        <form method="POST" action="{{ route('rentals.visits.store') }}">
            @csrf

            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap:16px;">
                <div style="display:flex; flex-direction:column; gap:5px; grid-column: 1 / -1;">
                    <label for="rental_site_id" style="font-size:0.80rem; font-weight:600;">Office Rental Site <span style="color:var(--color-danger);">*</span></label>
                    @if ($lockedSite)
                        <input type="hidden" name="rental_site_id" value="{{ $lockedSite->id }}">
                        <input type="hidden" name="redirect_to_site" value="1">
                        <input type="text" readonly value="{{ $lockedSite->company_name }} — {{ $lockedSite->site_name }} ({{ $lockedSite->site_code }})" style="padding:9px 10px; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface-alt); color:var(--color-muted); font-size:0.88rem; cursor:not-allowed;">
                    @else
                        <select id="rental_site_id" name="rental_site_id" required style="padding:9px 10px; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.88rem;">
                            <option value="">— Select site —</option>
                            @foreach ($sites as $site)
                                <option value="{{ $site->id }}" {{ (string) old('rental_site_id', $selectedSiteId) === (string) $site->id ? 'selected' : '' }}>
                                    {{ $site->company_name }} — {{ $site->site_name }} ({{ $site->site_code }})
                                </option>
                            @endforeach
                        </select>
                    @endif
                    @error('rental_site_id') <span style="font-size:0.80rem; color:var(--color-danger);">{{ $message }}</span> @enderror
                </div>

                <div style="display:flex; flex-direction:column; gap:5px;">
                    <label for="visit_type" style="font-size:0.80rem; font-weight:600;">Visit Type <span style="color:var(--color-danger);">*</span></label>
                    <select id="visit_type" name="visit_type" required style="padding:9px 10px; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.88rem;">
                        @foreach (RentalVisit::TYPES as $val => $label)
                            <option value="{{ $val }}" {{ old('visit_type', $selectedType) === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('visit_type') <span style="font-size:0.80rem; color:var(--color-danger);">{{ $message }}</span> @enderror
                </div>

                <div style="display:flex; flex-direction:column; gap:5px;">
                    <label for="assigned_staff_id" style="font-size:0.80rem; font-weight:600;">Assign Field Staff</label>
                    <select id="assigned_staff_id" name="assigned_staff_id" style="padding:9px 10px; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.88rem;">
                        <option value="">— Use site default staff —</option>
                        @foreach ($staffMembers as $staff)
                            <option value="{{ $staff->id }}" {{ (string) old('assigned_staff_id') === (string) $staff->id ? 'selected' : '' }}>
                                {{ $staff->name }} ({{ ucfirst(str_replace('_', ' ', $staff->role)) }})
                            </option>
                        @endforeach
                    </select>
                    @error('assigned_staff_id') <span style="font-size:0.80rem; color:var(--color-danger);">{{ $message }}</span> @enderror
                </div>

                <div style="display:flex; flex-direction:column; gap:5px;">
                    <label for="scheduled_date" style="font-size:0.80rem; font-weight:600;">Scheduled Date <span style="color:var(--color-danger);">*</span></label>
                    <input type="date" id="scheduled_date" name="scheduled_date" required value="{{ old('scheduled_date', today()->toDateString()) }}" style="padding:9px 10px; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.88rem;">
                    @error('scheduled_date') <span style="font-size:0.80rem; color:var(--color-danger);">{{ $message }}</span> @enderror
                </div>

                <div style="display:flex; flex-direction:column; gap:5px;">
                    <label for="scheduled_time_slot" style="font-size:0.80rem; font-weight:600;">Time Slot</label>
                    <input type="text" id="scheduled_time_slot" name="scheduled_time_slot" value="{{ old('scheduled_time_slot', '10:00 AM - 12:00 PM') }}" placeholder="e.g. 10:00 AM - 12:00 PM" style="padding:9px 10px; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.88rem;">
                    @error('scheduled_time_slot') <span style="font-size:0.80rem; color:var(--color-danger);">{{ $message }}</span> @enderror
                </div>

                <div style="display:flex; flex-direction:column; gap:5px; grid-column: 1 / -1;">
                    <label for="visit_notes" style="font-size:0.80rem; font-weight:600;">Instructions / Notes</label>
                    <textarea id="visit_notes" name="visit_notes" rows="3" placeholder="e.g. Bring 2 Areca palms for replacement at reception" style="padding:9px 10px; border-radius:8px; border:1px solid var(--color-border); background:var(--color-surface); color:var(--color-text); font-size:0.88rem; font-family:inherit;">{{ old('visit_notes') }}</textarea>
                    @error('visit_notes') <span style="font-size:0.80rem; color:var(--color-danger);">{{ $message }}</span> @enderror
                </div>
            </div>

            <div style="margin-top:22px; padding-top:16px; border-top:1px solid var(--color-border); display:flex; gap:10px;">
                <button class="btn btn-primary" type="submit">Assign Visit</button>
                <a class="btn" href="{{ $lockedSite ? route('rentals.sites.show', $lockedSite) : route('rentals.visits.index') }}">Cancel</a>
            </div>
        </form>
    </div>
@endsection
