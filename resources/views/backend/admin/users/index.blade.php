@extends('layouts.backend.app')

@section('title', 'Admin | Users')

@push('css')
<style>
    .user-row-inactive td { color: #9e9e9e; }
    .user-actions form { display: inline; }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="block-header">
        <a href="{{ route('users.create') }}" class="btn btn-primary waves-effect pull-right" style="margin-bottom:10px;">
            <i class="material-icons">person_add</i>
            <span>Add User</span>
        </a>
    </div>

    <div class="row clearfix">
        <div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
            <div class="card">
                <div class="header">
                    <h2>
                        Users
                        <span class="badge bg-blue">{{ $users->count() }}</span>
                        <small>Disabled users cannot sign in. Users are disabled rather than deleted so the activity log stays complete.</small>
                    </h2>
                </div>
                <div class="body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Name</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($users as $user)
                                    @php($isMe = $user->is(auth()->user()))
                                    <tr class="{{ $user->is_active ? '' : 'user-row-inactive' }}">
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            {{ $user->name }}
                                            @if ($isMe) <span class="label bg-teal">You</span> @endif
                                        </td>
                                        <td>{{ $user->username }}</td>
                                        <td>{{ $user->email }}</td>
                                        <td>{{ $user->phone }}</td>
                                        <td>{{ $user->role?->name ?? '—' }}</td>
                                        <td>
                                            @if ($user->is_active)
                                                <span class="label bg-green">Active</span>
                                            @else
                                                <span class="label bg-grey">Disabled</span>
                                            @endif
                                        </td>
                                        <td class="user-actions">
                                            <a href="{{ route('users.edit', $user) }}" class="btn btn-info btn-sm waves-effect" title="Edit">
                                                <i class="material-icons">edit</i>
                                            </a>
                                            @unless ($isMe)
                                                <form action="{{ route('users.status', $user) }}" method="post"
                                                    onsubmit="return confirm('{{ $user->is_active ? 'Disable' : 'Enable' }} {{ addslashes($user->name) }}?');">
                                                    @csrf
                                                    @if ($user->is_active)
                                                        <button type="submit" class="btn btn-danger btn-sm waves-effect" title="Disable">
                                                            <i class="material-icons">block</i>
                                                        </button>
                                                    @else
                                                        <button type="submit" class="btn btn-success btn-sm waves-effect" title="Enable">
                                                            <i class="material-icons">check_circle</i>
                                                        </button>
                                                    @endif
                                                </form>
                                            @endunless
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
