@extends('layouts.app')

@section('page_title', 'Create Project')
@section('page_subtitle', 'Add a new project and client profile')

@section('content')
    <form method="POST" action="{{ route('projects.store') }}">
        @csrf
        @include('projects._form')
        <div class="toolbar" style="margin-top: 16px;">
            <button class="btn btn-primary" type="submit">Save Project</button>
            <a class="btn" href="{{ route('projects.index') }}">Cancel</a>
        </div>
    </form>
@endsection
