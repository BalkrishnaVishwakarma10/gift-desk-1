@extends('layouts.app')

@section('page_title', 'Projects')
@section('page_subtitle', 'Manage client projects, timelines, and search filters')

@section('page_actions')
    <a class="btn btn-primary" href="{{ route('projects.create') }}">Create Project</a>
@endsection

@section('content')
    <div class="card card-pad">
        <form method="GET" action="{{ route('projects.index') }}" class="grid grid-2" style="align-items:end;">
            <label>
                <span>Search projects</span>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, code, or client">
            </label>
            <div class="toolbar">
                <button class="btn btn-primary" type="submit">Search</button>
                <a class="btn" href="{{ route('projects.index') }}">Reset</a>
            </div>
        </form>
    </div>

    <div class="section-head">
        <div>
            <h2>Project List</h2>
            <p>{{ $projects->total() }} records found</p>
        </div>
    </div>

    <div class="card table-wrap">
        <table>
            <thead>
            <tr>
                <th>Name</th>
                <th>Code</th>
                <th>Products & Pack Size</th>
                <th>Client</th>
                <th>Status</th>
                <th>Orders</th>
                <th>Timeline</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($projects as $project)
                <tr>
                    <td>
                        <strong>{{ $project->name }}</strong>
                        <div class="muted">{{ $project->description ?: 'No description' }}</div>
                    </td>
                    <td>{{ $project->code }}</td>
                    <td>
                        @if($project->product_name)
                            <div>{{ $project->product_name }}</div>
                            <div class="muted" style="font-size:0.8rem;">{{ $project->box_pack_size }} per box</div>
                        @else
                            <div class="muted">—</div>
                        @endif
                    </td>
                    <td>
                        <div>{{ $project->client_name }}</div>
                        <div class="muted">{{ $project->client_email ?: 'No email' }}</div>
                    </td>
                    <td><span class="badge badge-info">{{ str_replace('_', ' ', $project->status) }}</span></td>
                    <td>{{ $project->orders_count ?? $project->orders()->count() }}</td>
                    <td>
                        <div class="muted">{{ optional($project->start_date)->format('d M Y') ?: 'Not started' }}</div>
                        <div class="muted">{{ optional($project->end_date)->format('d M Y') ?: 'No end date' }}</div>
                    </td>
                    <td>
                        <div class="toolbar">
                            <a class="btn" href="{{ route('projects.edit', $project) }}">Edit</a>
                            <form method="POST" action="{{ route('projects.destroy', $project) }}" data-confirm="Are you sure you want to delete project '{{ addslashes($project->name) }}'? This action cannot be undone.">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-danger" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">
                        <div class="empty">No projects available yet.</div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $projects->links() }}
    </div>
@endsection
