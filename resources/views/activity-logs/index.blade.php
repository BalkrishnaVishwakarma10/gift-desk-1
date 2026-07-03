@extends('layouts.app')

@section('page_title', 'Activity Logs')
@section('page_subtitle', 'Audit trail for every logged system action')

@section('content')
    <div class="card card-pad">
        <form method="GET" action="{{ route('activity-logs.index') }}" class="grid grid-4" style="align-items:end;">
            <label>
                <span>Module</span>
                <input type="text" name="module" value="{{ request('module') }}">
            </label>
            <label>
                <span>Action</span>
                <input type="text" name="action" value="{{ request('action') }}">
            </label>
            <label>
                <span>Status</span>
                <input type="text" name="status" value="{{ request('status') }}">
            </label>
            <div class="toolbar">
                <button class="btn btn-primary" type="submit">Filter</button>
                <a class="btn" href="{{ route('activity-logs.index') }}">Reset</a>
            </div>
        </form>
    </div>

    <div class="section-head">
        <div>
            <h2>Audit Records</h2>
            <p>{{ $logs->total() }} records found</p>
        </div>
    </div>

    <div class="card table-wrap">
        <table>
            <thead>
            <tr>
                <th>Date & Time</th>
                <th>User</th>
                <th>Module</th>
                <th>Action</th>
                <th>Status</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td>{{ $log->created_at->format('d M Y, h:i A') }}</td>
                    <td>{{ optional($log->user)->name ?? 'System' }}</td>
                    <td>{{ $log->module }}</td>
                    <td>{{ $log->action }}</td>
                    <td><span class="badge {{ $log->status === 'success' ? 'badge-success' : 'badge-warning' }}">{{ $log->status }}</span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="5"><div class="empty">No activity logs yet.</div></td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 16px;">
        {{ $logs->links() }}
    </div>
@endsection
