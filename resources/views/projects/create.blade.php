@extends('layouts.app')

@section('page_title', 'Create Project')
@section('page_subtitle', 'Add a new project and client profile')

@section('content')
    <form method="POST" action="{{ route('projects.store') }}">
        @csrf
        @include('projects._form')
    </form>
@endsection
