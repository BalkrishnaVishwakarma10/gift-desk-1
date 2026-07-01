@extends('layouts.app')

@section('content')
    <main>
        <h1>Dashboard</h1>
        <section>
            <p>Total Projects: {{ $summary['total_projects'] ?? 0 }}</p>
            <p>Total Orders: {{ $summary['total_orders'] ?? 0 }}</p>
            <p>Ready for Packing: {{ $summary['ready_for_packing'] ?? 0 }}</p>
            <p>Packed Orders: {{ $summary['packed_orders'] ?? 0 }}</p>
            <p>Shipped Orders: {{ $summary['shipped_orders'] ?? 0 }}</p>
            <p>Pending Orders: {{ $summary['pending_orders'] ?? 0 }}</p>
        </section>
    </main>
@endsection
