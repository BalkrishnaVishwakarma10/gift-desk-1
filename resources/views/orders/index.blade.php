@extends('layouts.app')

@section('page_title', 'Orders')
@section('page_subtitle', 'Search, import, edit, and manage every order')

@section('page_actions')
    <a class="btn btn-primary" href="{{ route('orders.create') }}">Create Order</a>
@endsection

@section('content')
    <div class="card card-pad">
        <form method="GET" action="{{ route('orders.index') }}" class="grid grid-4" style="align-items:end;">
            <label>
                <span>Search</span>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Order or customer">
            </label>
            <label>
                <span>Project ID</span>
                <input type="text" name="project_id" value="{{ request('project_id') }}" placeholder="Numeric project id">
            </label>
            <label>
                <span>Status</span>
                <input type="text" name="status" value="{{ request('status') }}" placeholder="pending / completed">
            </label>
            <div class="toolbar">
                <button class="btn btn-primary" type="submit">Filter</button>
                <a class="btn" href="{{ route('orders.index') }}">Reset</a>
            </div>
        </form>
    </div>

    <section class="grid grid-2" style="margin-top: 18px;">
        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2>Bulk Import CSV</h2>
                    <p>Upload a CSV file with the order columns.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('orders.import') }}" enctype="multipart/form-data" class="form-grid">
                @csrf
                <label>
                    <span>Project ID</span>
                    <input type="number" name="project_id" value="{{ old('project_id') }}" required>
                </label>
                <label>
                    <span>CSV File</span>
                    <input type="file" name="csv_file" accept=".csv,.txt" required>
                </label>
                <div>
                    <button class="btn btn-primary" type="submit">Import Orders</button>
                </div>
            </form>
        </div>
        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2>Packaging Flow</h2>
                    <p>Orders move in one direction only.</p>
                </div>
            </div>
            <div class="grid">
                <span class="badge badge-warning">Pending</span>
                <span class="badge badge-warning">Ready for Packing</span>
                <span class="badge badge-success">Packed</span>
                <span class="badge badge-info">Shipped</span>
            </div>
        </div>
    </section>

    <div class="section-head">
        <div>
            <h2>Order List</h2>
            <p>{{ $orders->total() }} records found</p>
        </div>
    </div>

    <div class="card table-wrap">
        <table>
            <thead>
            <tr>
                <th>Order</th>
                <th>Customer</th>
                <th>Project</th>
                <th>Status</th>
                <th>Packaging</th>
                <th>Total</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td>
                        <strong>{{ $order->order_number }}</strong>
                        <div class="muted">{{ optional($order->order_date)->format('d M Y') }}</div>
                    </td>
                    <td>
                        <div>{{ $order->customer_name }}</div>
                        <div class="muted">{{ $order->customer_email ?: 'No email' }}</div>
                    </td>
                    <td>{{ optional($order->project)->name }}</td>
                    <td>{{ $order->status }}</td>
                    <td><span class="badge badge-info">{{ str_replace('_', ' ', $order->packaging_status) }}</span></td>
                    <td>{{ number_format((float) $order->grand_total, 2) }}</td>
                    <td>
                        <div class="toolbar">
                            <a class="btn" href="{{ route('orders.edit', $order) }}">Edit</a>
                            <form method="POST" action="{{ route('orders.destroy', $order) }}" onsubmit="return confirm('Delete this order?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-danger" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7"><div class="empty">No orders available yet.</div></td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $orders->links() }}
    </div>
@endsection
