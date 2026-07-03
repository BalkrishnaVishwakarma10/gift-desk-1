@extends('layouts.app')

@section('page_title', 'Create Order')
@section('page_subtitle', 'Record a new order manually')

@section('content')
    <form method="POST" action="{{ route('orders.store') }}">
        @csrf
        @include('orders._form')
        <div class="toolbar" style="margin-top: 16px;">
            <button class="btn btn-primary" type="submit">Save Order</button>
            <a class="btn" href="{{ route('orders.index') }}">Cancel</a>
        </div>
    </form>
@endsection
