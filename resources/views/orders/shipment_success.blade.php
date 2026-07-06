@extends('layouts.app')

@section('page_title', 'Shipment Booked')
@section('page_subtitle', 'Shipment successfully created')

@section('content')
<div class="page" style="max-width: 600px; margin: 40px auto; text-align: center;">
    <div class="card card-pad" style="display: flex; flex-direction: column; align-items: center; gap: 20px; padding: 40px 30px;">
        
        <div style="width: 64px; height: 64px; border-radius: 50%; background: var(--color-brand-soft); color: var(--color-brand); display: flex; align-items: center; justify-content: center; margin-bottom: 10px;">
            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        </div>

        <h2 style="margin: 0; font-size: 1.5rem; font-weight: 600; color: var(--color-text);">Shipment Booked Successfully!</h2>
        
        <p style="margin: 0; color: var(--color-muted); font-size: 0.95rem; line-height: 1.5;">
            Order <strong>#{{ $order->order_number }}</strong> has been booked with <strong>{{ $order->courier_name }}</strong>.<br>
            AWB Tracking Number: <strong style="font-family: 'IBM Plex Mono', monospace; font-size: 1rem; color: var(--color-brand);">{{ $order->labels->last()->label_number ?? $order->order_number }}</strong>
        </p>

        <div style="margin-top: 10px; padding: 12px 24px; border-radius: 8px; background: var(--color-surface-alt); border: 1px solid var(--color-border); font-size: 0.85rem; color: var(--color-muted); display: flex; align-items: center; gap: 8px;">
            <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: var(--color-brand); animation: pulse 1.5s infinite;"></span>
            Redirecting to orders list in 2 seconds...
        </div>

        <a href="{{ route('orders.index') }}" class="btn btn-primary" style="margin-top: 10px; padding: 8px 18px;">Go to Orders List</a>
    </div>
</div>

<script>
    // Auto-redirect to orders index after 2 seconds
    setTimeout(function() {
        window.location.href = "{{ route('orders.index') }}";
    }, 2000);
</script>

<style>
@keyframes pulse {
    0% { transform: scale(0.95); opacity: 0.5; }
    50% { transform: scale(1.1); opacity: 1; }
    100% { transform: scale(0.95); opacity: 0.5; }
}
</style>
@endsection
