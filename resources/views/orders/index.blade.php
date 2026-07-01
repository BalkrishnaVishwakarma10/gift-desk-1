@extends('layouts.app')

@section('content')
    <main>
        <h1>Orders</h1>
        <a href="{{ route('orders.create') }}">Create Order</a>
        <div>
            @foreach ($orders as $order)
                <article>
                    <h2>{{ $order->order_number }}</h2>
                    <p>{{ $order->customer_name }}</p>
                    <p>{{ $order->packaging_status }}</p>
                </article>
            @endforeach
        </div>
    </main>
@endsection

