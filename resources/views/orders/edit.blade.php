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

    <section class="grid grid-2" style="margin-top: 18px;">
        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2>Packaging Update</h2>
                    <p>Move the order through the allowed sequence only.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('orders.packaging.update', $order) }}" class="form-grid">
                @csrf
                @method('PATCH')
                <label>
                    <span>Status</span>
                    <select name="status" class="@error('status') field-invalid @enderror">
                        @foreach (['pending' => 'Pending', 'ready_for_packing' => 'Ready for Packing', 'packed' => 'Packed', 'shipped' => 'Shipped'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $order->packaging_status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status')<small class="input-error">{{ $message }}</small>@enderror
                </label>
                <label>
                    <span>Notes</span>
                    <textarea name="notes" class="@error('notes') field-invalid @enderror">{{ old('notes') }}</textarea>
                    @error('notes')<small class="input-error">{{ $message }}</small>@enderror
                </label>
                <button class="btn btn-primary" type="submit">Update Packaging</button>
            </form>
        </div>

        <div class="card card-pad">
            <div class="section-head">
                <div>
                    <h2>Documents</h2>
                    <p>Labels and invoices are enabled after packed or shipped.</p>
                </div>
            </div>
            <div class="grid">
                <form method="POST" action="{{ route('orders.label', $order) }}">
                    @csrf
                    <button class="btn {{ in_array($order->packaging_status, ['packed', 'shipped']) ? 'btn-primary' : '' }}" type="submit" @disabled(! in_array($order->packaging_status, ['packed', 'shipped']))>
                        Print Label
                    </button>
                </form>
                <form method="POST" action="{{ route('orders.invoice', $order) }}">
                    @csrf
                    <button class="btn {{ in_array($order->packaging_status, ['packed', 'shipped']) ? 'btn-primary' : '' }}" type="submit" @disabled(! in_array($order->packaging_status, ['packed', 'shipped']))>
                        Print Invoice
                    </button>
                </form>
                <div class="muted">Use the packaging flow before generating documents.</div>
            </div>
        </div>
    </section>
@endsection
