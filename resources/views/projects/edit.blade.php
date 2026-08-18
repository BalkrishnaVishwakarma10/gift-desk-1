@extends('layouts.app')

@section('page_title', 'Edit Project')
@section('page_subtitle', 'Update project details and timeline')

@section('content')
    <form method="POST" action="{{ route('projects.update', $project) }}">
        @csrf
        @method('PUT')
        @include('projects._form', ['project' => $project])
    </form>
@endsection
