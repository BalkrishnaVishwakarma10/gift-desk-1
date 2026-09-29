@extends('layouts.app')

@section('page_title', 'Edit Order #' . $order->order_number)
@section('page_subtitle', 'Update customer contact, delivery destination, packaging specifications, and order items')

@section('page_actions')
    <a class="btn" href="{{ route('orders.show', [$order, 'from' => 'orders']) }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><polyline points="15 18 9 12 15 6"/></svg>
        Back to Order Details
    </a>
    <a class="btn" href="{{ session('orders_last_url') ?: route('orders.index') }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
        Orders List
    </a>
@endsection

@section('content')
    <form method="POST" action="{{ route('orders.update', $order) }}">
        @csrf
        @method('PUT')
        @include('orders._form', ['order' => $order])
    </form>
@endsection
