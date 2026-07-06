@extends('layouts.app')

@section('page_title', 'Order Details')
@section('page_subtitle', 'Review order specifications, customers, and financials')

@section('page_actions')
    <a class="btn" href="{{ route('orders.index') }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><polyline points="15 18 9 12 15 6"/></svg>
        Back to Orders
    </a>
    <a class="btn btn-primary" href="{{ route('orders.edit', $order) }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5Z"/></svg>
        Edit Order
    </a>
@endsection

@section('content')
<div class="grid grid-2" style="gap: 20px;">
    {{-- General Card --}}
    <div class="card card-pad">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            General Information
        </h3>
        <div style="display:flex; flex-direction:column; gap:12px;">
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Order Number</span>
                <strong style="font-family:'IBM Plex Mono',monospace;">{{ $order->order_number }}</strong>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Project</span>
                <strong>{{ optional($order->project)->name ?? '—' }}</strong>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Order Date</span>
                <span>{{ optional($order->order_date)->format('d M Y') }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px; align-items:center;">
                <span class="muted">Status</span>
                <span class="badge" style="
                    {{ $order->status === 'completed' ? 'background:var(--color-brand-soft);color:var(--color-brand-strong);' : '' }}
                    {{ $order->status === 'cancelled' ? 'background:var(--color-danger-soft);color:var(--color-danger);' : '' }}
                ">{{ ucfirst($order->status) }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <span class="muted">Packaging Status</span>
                @php
                    $pkgCls = match($order->packaging_status) {
                        'packed'            => 'badge-success',
                        'shipped'           => 'badge-info',
                        'ready_for_packing' => 'badge-warning',
                        default             => 'badge-warning',
                    };
                @endphp
                <span class="badge {{ $pkgCls }}">{{ str_replace('_', ' ', $order->packaging_status) }}</span>
            </div>
        </div>
    </div>

    {{-- Customer Card --}}
    <div class="card card-pad">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Customer Details
        </h3>
        <div style="display:flex; flex-direction:column; gap:12px;">
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Name</span>
                <strong>{{ $order->customer_name }}</strong>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Mobile Number</span>
                <span>{{ $order->customer_phone ?: '—' }}</span>
            </div>
            <div style="display:flex; justify-content:space-between;">
                <span class="muted">Email ID</span>
                <span>{{ $order->customer_email ?: '—' }}</span>
            </div>
        </div>
    </div>

    {{-- Dimensions & Weight Card --}}
    <div class="card card-pad">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"/><line x1="12" y1="2" x2="12" y2="22"/><line x1="2" y1="12" x2="22" y2="12"/></svg>
            Dimensions & Weight
        </h3>
        <div style="display:flex; flex-direction:column; gap:12px;">
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Length</span>
                <span>{{ floatval($order->length) }} cm</span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Width</span>
                <span>{{ floatval($order->width) }} cm</span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Height</span>
                <span>{{ floatval($order->height) }} cm</span>
            </div>
            <div style="display:flex; justify-content:space-between;">
                <span class="muted">Weight</span>
                <strong>{{ floatval($order->weight) }} kg</strong>
            </div>
        </div>
    </div>

    {{-- Financial Card --}}
    <div class="card card-pad">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            Financial Overview
        </h3>
        <div style="display:flex; flex-direction:column; gap:12px;">
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Subtotal</span>
                <span>₹{{ number_format((float) $order->subtotal, 2) }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Shipping Cost</span>
                <span>₹{{ number_format((float) $order->shipping_cost, 2) }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; border-bottom:1px dashed var(--color-border); padding-bottom:6px;">
                <span class="muted">Tax Amount</span>
                <span>₹{{ number_format((float) $order->tax_amount, 2) }}</span>
            </div>
            <div style="display:flex; justify-content:space-between; padding-top:4px;">
                <span style="font-weight:700;">Grand Total</span>
                <strong style="font-size:1.1rem; color:var(--color-brand-strong);">₹{{ number_format((float) $order->grand_total, 2) }}</strong>
            </div>
        </div>
    </div>

    {{-- Addresses & Notes Card --}}
    <div class="card card-pad" style="grid-column: span 2;">
        <h3 style="margin-top:0; margin-bottom:16px; border-bottom:1px solid var(--color-border); padding-bottom:8px; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            Delivery & Administrative Info
        </h3>
        <div class="grid grid-2" style="gap:24px; margin-bottom:18px;">
            <div>
                <span class="muted" style="display:block; margin-bottom:6px; font-weight:600;">Shipping Address</span>
                <div style="background:var(--color-surface-alt); padding:12px; border-radius:8px; border:1px solid var(--color-border); white-space:pre-line; font-size:0.9rem;">{{ $order->shipping_address ?: '—' }}</div>
            </div>
            <div>
                <span class="muted" style="display:block; margin-bottom:6px; font-weight:600;">Billing Address</span>
                <div style="background:var(--color-surface-alt); padding:12px; border-radius:8px; border:1px solid var(--color-border); white-space:pre-line; font-size:0.9rem;">{{ $order->billing_address ?: '—' }}</div>
            </div>
        </div>
        <div>
            <span class="muted" style="display:block; margin-bottom:6px; font-weight:600;">Notes / Instructions</span>
            <div style="background:var(--color-surface-alt); padding:12px; border-radius:8px; border:1px solid var(--color-border); white-space:pre-line; font-size:0.9rem; min-height:60px;">{{ $order->notes ?: 'No additional notes provided.' }}</div>
        </div>
    </div>
</div>
@endsection
