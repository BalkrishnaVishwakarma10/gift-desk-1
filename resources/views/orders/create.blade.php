@extends('layouts.app')

@section('page_title', 'Create Order')
@section('page_subtitle', 'Record a new order manually')

@section('page_actions')
    <a class="btn" href="{{ route('orders.index') }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><polyline points="15 18 9 12 15 6"/></svg>
        Back to Orders
    </a>
@endsection

@section('content')
    <form method="POST" action="{{ route('orders.store') }}">
        @csrf
        @include('orders._form')
    </form>
@endsection
