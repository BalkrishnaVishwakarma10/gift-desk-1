@extends('layouts.app')

@section('page_title', 'Edit Rental Site')
@section('page_subtitle', $site->site_code.' · '.$site->company_name)

@section('page_actions')
    <a class="btn" href="{{ route('rentals.sites.show', $site) }}">← Back to Site</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('rentals.sites.update', $site) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('rentals::sites._form')

        <div class="sf-sticky-bar">
            <a class="btn" href="{{ route('rentals.sites.show', $site) }}">Cancel</a>
            <button class="btn btn-primary" type="submit" style="min-width:140px; justify-content:center;">Save Changes</button>
        </div>
    </form>
@endsection
