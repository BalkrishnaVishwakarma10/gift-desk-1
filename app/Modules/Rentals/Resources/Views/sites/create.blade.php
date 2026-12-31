@extends('layouts.app')

@section('page_title', 'Add Rental Site')
@section('page_subtitle', 'Register a new office plant rental site with client, contract, plants, pots, and staff')

@section('page_actions')
    <a class="btn" href="{{ route('rentals.sites.index') }}">← All Sites</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('rentals.sites.store') }}" enctype="multipart/form-data">
        @csrf
        @include('rentals::sites._form')

        <div class="sf-sticky-bar">
            <a class="btn" href="{{ route('rentals.sites.index') }}">Cancel</a>
            <button class="btn btn-primary" type="submit" style="min-width:140px; justify-content:center;">Create Site</button>
        </div>
    </form>
@endsection
