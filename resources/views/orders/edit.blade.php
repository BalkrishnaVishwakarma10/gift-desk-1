@extends('layouts.app')

@section('page_title', 'Edit Order')
@section('page_subtitle', 'Update order information and packaging status')

@section('content')
    <form method="POST" action="{{ route('orders.update', $order) }}">
        @csrf
        @method('PUT')
        @include('orders._form', ['order' => $order])
        <div class="toolbar" style="margin-top: 16px;">
            <button class="btn btn-primary" type="submit">Update Order</button>
            <a class="btn" href="{{ route('orders.index') }}">Cancel</a>
        </div>
    </form>
@endsection
