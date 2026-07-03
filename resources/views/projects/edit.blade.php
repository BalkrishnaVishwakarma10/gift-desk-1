@extends('layouts.app')

@section('page_title', 'Edit Project')
@section('page_subtitle', 'Update project details and timeline')

@section('content')
    <form method="POST" action="{{ route('projects.update', $project) }}">
        @csrf
        @method('PUT')
        @include('projects._form', ['project' => $project])
        <div class="toolbar" style="margin-top: 16px;">
            <button class="btn btn-primary" type="submit">Update Project</button>
            <a class="btn" href="{{ route('projects.index') }}">Cancel</a>
        </div>
    </form>
@endsection
