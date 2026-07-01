@extends('layouts.app')

@section('content')
    <main>
        <h1>Activity Logs</h1>
        <div>
            @foreach ($logs as $log)
                <article>
                    <h2>{{ $log->module }} / {{ $log->action }}</h2>
                    <p>{{ $log->status }}</p>
                    <p>{{ optional($log->user)->name }}</p>
                </article>
            @endforeach
        </div>
    </main>
@endsection

