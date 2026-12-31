@extends('rentals::layouts.mobile')

@section('title', 'My Visits')
@section('header_title', 'My Visits')
@section('header_subtitle', auth()->user()?->name.' · '.today()->format('D, d M'))

@section('content')
    {{-- Quick Summary Chips --}}
    <div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:8px; margin-bottom:14px;">
        <button type="button" onclick="switchTab('overdue')" data-tab-chip="overdue" class="m-chip" style="background:#fff; border:1px solid var(--border); border-radius:12px; padding:10px 4px; text-align:center; cursor:pointer;">
            <div style="font-size:18px; font-weight:700; color:{{ $overdueVisits->isNotEmpty() ? 'var(--danger)' : 'var(--text)' }};">{{ $overdueVisits->count() }}</div>
            <div style="font-size:11px; color:var(--muted); font-weight:600;">Overdue</div>
        </button>
        <button type="button" onclick="switchTab('today')" data-tab-chip="today" class="m-chip is-active" style="background:#fff; border:1.5px solid var(--brand); border-radius:12px; padding:10px 4px; text-align:center; cursor:pointer;">
            <div style="font-size:18px; font-weight:700; color:var(--brand);">{{ $todayVisits->count() }}</div>
            <div style="font-size:11px; color:var(--muted); font-weight:600;">Today</div>
        </button>
        <button type="button" onclick="switchTab('upcoming')" data-tab-chip="upcoming" class="m-chip" style="background:#fff; border:1px solid var(--border); border-radius:12px; padding:10px 4px; text-align:center; cursor:pointer;">
            <div style="font-size:18px; font-weight:700;">{{ $upcomingVisits->count() }}</div>
            <div style="font-size:11px; color:var(--muted); font-weight:600;">Next</div>
        </button>
        <button type="button" onclick="switchTab('done')" data-tab-chip="done" class="m-chip" style="background:#fff; border:1px solid var(--border); border-radius:12px; padding:10px 4px; text-align:center; cursor:pointer;">
            <div style="font-size:18px; font-weight:700;">{{ $recentCompleted->count() }}</div>
            <div style="font-size:11px; color:var(--muted); font-weight:600;">Done</div>
        </button>
    </div>

    @php
        $panels = [
            'overdue' => ['label' => 'Overdue Visits', 'items' => $overdueVisits, 'empty' => 'No overdue visits — great job!', 'color' => 'var(--danger)'],
            'today' => ['label' => 'Today\'s Visits', 'items' => $todayVisits, 'empty' => 'No visits scheduled for today.', 'color' => 'var(--brand)'],
            'upcoming' => ['label' => 'Upcoming Visits', 'items' => $upcomingVisits, 'empty' => 'No upcoming visits assigned yet.', 'color' => 'var(--info)'],
        ];
    @endphp

    @foreach ($panels as $key => $panel)
        <section data-tab-panel="{{ $key }}" style="display:{{ $key === 'today' ? 'block' : 'none' }};">
            <div style="font-size:13px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:10px;">
                {{ $panel['label'] }}
            </div>

            @if ($panel['items']->isEmpty())
                <div class="m-card" style="text-align:center; padding:28px 16px; color:var(--muted); font-size:14px;">
                    {{ $panel['empty'] }}
                </div>
            @else
                <div style="display:flex; flex-direction:column; gap:12px;">
                    @foreach ($panel['items'] as $visit)
                        <div class="m-card" style="border-left:4px solid {{ $panel['color'] }}; display:flex; flex-direction:column; gap:10px;">
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px;">
                                <div style="min-width:0;">
                                    <div style="font-size:16px; font-weight:700; line-height:1.25;">{{ $visit->site->company_name }}</div>
                                    <div style="font-size:12.5px; color:var(--muted); margin-top:2px;">{{ $visit->site->site_name }} · {{ $visit->site->site_code }}</div>
                                </div>
                                <span class="m-badge {{ $visit->visit_type === 'survey' ? 'm-badge-blue' : 'm-badge-green' }}">
                                    {{ $visit->visit_type === 'survey' ? 'Survey' : 'Maintenance' }}
                                </span>
                            </div>

                            <div style="display:flex; flex-wrap:wrap; gap:6px; font-size:12px;">
                                <span class="m-badge {{ $visit->is_overdue ? 'm-badge-red' : 'm-badge-amber' }}">
                                    {{ $visit->scheduled_date?->format('d M Y') }}
                                </span>
                                @if ($visit->scheduled_time_slot)
                                    <span class="m-badge" style="background:#f1f5f9; color:#334155;">{{ $visit->scheduled_time_slot }}</span>
                                @endif
                                @if ($visit->site->total_plants > 0)
                                    <span class="m-badge" style="background:#f1f5f9; color:#334155;">{{ $visit->site->total_plants }} plants</span>
                                @endif
                            </div>

                            @if ($visit->site->full_address)
                                <div style="font-size:13px; color:#334155; line-height:1.4;">{{ $visit->site->full_address }}</div>
                            @endif

                            @if ($visit->visit_notes)
                                <div style="font-size:12.5px; background:#f8faf9; border:1px solid var(--border); border-radius:10px; padding:8px 10px; color:#334155;">
                                    <strong>Note:</strong> {{ $visit->visit_notes }}
                                </div>
                            @endif

                            <div style="display:flex; gap:8px; margin-top:2px;">
                                <a href="{{ route('rentals.visits.complete-form', $visit) }}" class="m-btn m-btn-primary" style="flex:1;">
                                    Log Visit
                                </a>
                                @if ($visit->site->contact_phone)
                                    <a href="tel:{{ $visit->site->contact_phone }}" class="m-btn" style="padding:0 12px;" title="Call {{ $visit->site->contact_name ?: 'Contact' }}" aria-label="Call">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                                    </a>
                                @endif
                                @if ($visit->site->map_link)
                                    <a href="{{ $visit->site->map_link }}" target="_blank" rel="noopener" class="m-btn" style="padding:0 12px;" title="Open Map" aria-label="Open Map">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endforeach

    <section data-tab-panel="done" style="display:none;">
        <div style="font-size:13px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:0.04em; margin-bottom:10px;">
            Recently Completed
        </div>

        @if ($recentCompleted->isEmpty())
            <div class="m-card" style="text-align:center; padding:28px 16px; color:var(--muted); font-size:14px;">
                No completed visits yet.
            </div>
        @else
            <div style="display:flex; flex-direction:column; gap:10px;">
                @foreach ($recentCompleted as $visit)
                    <a href="{{ route('rentals.visits.show', $visit) }}" class="m-card" style="display:flex; justify-content:space-between; align-items:center; gap:10px;">
                        <div style="min-width:0;">
                            <div style="font-weight:700; font-size:15px;">{{ $visit->site->company_name }}</div>
                            <div style="font-size:12px; color:var(--muted); margin-top:2px;">
                                {{ $visit->completed_at?->format('d M Y, h:i A') }} · {{ $visit->type_label }}
                            </div>
                        </div>
                        <span class="m-badge m-badge-green">Done</span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
@endsection

@section('bottom_bar')
    <nav style="display:grid; grid-template-columns: repeat(4, 1fr); gap:6px;">
        @foreach (['overdue' => 'Overdue', 'today' => 'Today', 'upcoming' => 'Next', 'done' => 'Done'] as $tabKey => $tabLabel)
            <button type="button" onclick="switchTab('{{ $tabKey }}')" data-nav-btn="{{ $tabKey }}"
                style="border:none; background:transparent; padding:6px 4px; border-radius:10px; font-size:11.5px; font-weight:700; color:{{ $tabKey === 'today' ? 'var(--brand)' : 'var(--muted)' }}; background:{{ $tabKey === 'today' ? 'var(--brand-soft)' : 'transparent' }}; cursor:pointer; font-family:inherit;">
                {{ $tabLabel }}
            </button>
        @endforeach
    </nav>
@endsection

@push('scripts')
<script>
    function switchTab(name) {
        document.querySelectorAll('[data-tab-panel]').forEach(el => {
            el.style.display = el.dataset.tabPanel === name ? 'block' : 'none';
        });
        document.querySelectorAll('[data-tab-chip]').forEach(el => {
            const active = el.dataset.tabChip === name;
            el.style.borderColor = active ? 'var(--brand)' : 'var(--border)';
            el.style.borderWidth = active ? '1.5px' : '1px';
        });
        document.querySelectorAll('[data-nav-btn]').forEach(el => {
            const active = el.dataset.navBtn === name;
            el.style.color = active ? 'var(--brand)' : 'var(--muted)';
            el.style.background = active ? 'var(--brand-soft)' : 'transparent';
        });
    }
    @if ($todayVisits->isEmpty() && $overdueVisits->isNotEmpty())
        switchTab('overdue');
    @endif
</script>
@endpush
