@extends('layouts.backend.app')

@section('title', 'Admin | Activity Log')

@push('css')
<style>
    .activity-changes { margin: 4px 0 0; padding-left: 16px; font-size: 12px; color: #555; }
    .activity-changes del { color: #c62828; }
    .activity-changes ins { color: #2e7d32; text-decoration: none; }
    .activity-filters .form-group { margin-bottom: 10px; }
    .activity-time { white-space: nowrap; }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="row clearfix">
        <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
            <div class="card">
                <div class="header">
                    <h2>
                        Activity Log
                        <small>Who did what, and when. Entries cannot be edited or deleted from here.</small>
                    </h2>
                </div>
                <div class="body">
                    <form method="get" action="{{ route('activity.index') }}" class="row activity-filters">
                        <div class="col-md-2 col-sm-6">
                            <div class="form-group">
                                <label for="user_id">User</label>
                                <select id="user_id" name="user_id" class="form-control">
                                    <option value="">All users</option>
                                    @foreach ($users as $u)
                                        <option value="{{ $u->id }}" @selected(($filters['user_id'] ?? '') == $u->id)>{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="form-group">
                                <label for="action">Action</label>
                                <select id="action" name="action" class="form-control">
                                    <option value="">All actions</option>
                                    @foreach ($actions as $key => $label)
                                        <option value="{{ $key }}" @selected(($filters['action'] ?? '') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2 col-sm-6">
                            <div class="form-group">
                                <label for="date_from">From</label>
                                <input type="date" id="date_from" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}">
                            </div>
                        </div>
                        <div class="col-md-2 col-sm-6">
                            <div class="form-group">
                                <label for="date_to">To</label>
                                <input type="date" id="date_to" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}">
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-12">
                            <div class="form-group">
                                <label for="search">Search description</label>
                                <input type="text" id="search" name="search" class="form-control" maxlength="100"
                                    value="{{ $filters['search'] ?? '' }}" placeholder="e.g. a name">
                            </div>
                        </div>
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary waves-effect">
                                <i class="material-icons">filter_list</i> <span>Filter</span>
                            </button>
                            <a href="{{ route('activity.index') }}" class="btn btn-default waves-effect">Reset</a>
                            <span class="pull-right text-muted" style="line-height:34px;">{{ number_format($logs->total()) }} entries</span>
                        </div>
                    </form>

                    <div class="table-responsive" style="margin-top:15px;">
                        <table class="table table-bordered table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>When</th>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Details</th>
                                    <th>IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($logs as $log)
                                    <tr>
                                        <td class="activity-time" title="{{ $log->created_at?->format('Y-m-d H:i:s') }}">
                                            {{ $log->created_at?->format('d-m-Y h:i a') }}
                                        </td>
                                        <td>{{ $log->user?->name ?? '—' }}</td>
                                        <td><span class="label {{ $log->action_color }}">{{ $log->action_label }}</span></td>
                                        <td>
                                            {{ $log->description }}
                                            @if (! empty($log->properties['changes']))
                                                <ul class="activity-changes">
                                                    @foreach ($log->properties['changes'] as $field => $change)
                                                        <li>
                                                            <strong>{{ str_replace('_', ' ', $field) }}:</strong>
                                                            <del>{{ is_scalar($change['old'] ?? null) ? $change['old'] : json_encode($change['old'] ?? null) }}</del>
                                                            &rarr;
                                                            <ins>{{ is_scalar($change['new'] ?? null) ? $change['new'] : json_encode($change['new'] ?? null) }}</ins>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </td>
                                        <td>{{ $log->ip_address }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">No activity found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{ $logs->links('pagination::default') }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
