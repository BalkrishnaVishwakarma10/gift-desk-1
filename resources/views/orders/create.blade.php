@extends('layouts.app')

@section('page_title', 'Create Order')
@section('page_subtitle', 'Record a new order manually')

@section('content')
    <form method="POST" action="{{ route('orders.store') }}">
        @csrf
        @include('orders._form')
    </form>
@endsection
