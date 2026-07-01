@extends('layouts.app')

@section('content')
    <main>
        <h1>Projects</h1>
        <a href="{{ route('projects.create') }}">Create Project</a>
        <div>
            @foreach ($projects as $project)
                <article>
                    <h2>{{ $project->name }}</h2>
                    <p>{{ $project->client_name }}</p>
                </article>
            @endforeach
        </div>
    </main>
@endsection

