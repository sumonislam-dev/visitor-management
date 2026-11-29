@extends('layouts.backend.app')

@php($editing = $user->exists)
@php($isMe = $editing && $user->is(auth()->user()))

@section('title', $editing ? 'Admin | Users | Edit' : 'Admin | Users | Add')

@section('content')
<div class="container-fluid">
    <div class="block-header">
        <a href="{{ route('users.index') }}" class="btn btn-primary waves-effect pull-right" style="margin-bottom:10px;">
            <i class="material-icons">keyboard_return</i>
            <span>Return</span>
        </a>
    </div>

    <div class="row clearfix">
        <div class="col-lg-8 col-md-10 col-sm-12 col-xs-12">
            <div class="card">
                <div class="header">
                    <h2>{{ $editing ? 'Edit User: ' . $user->name : 'Add User' }}</h2>
                </div>
                <div class="body">
                    <form action="{{ $editing ? route('users.update', $user) : route('users.store') }}" method="post" autocomplete="off">
                        @csrf
                        @if ($editing) @method('PUT') @endif

                        <div class="row">
                            @foreach ([
                                'name'     => ['Full Name', 'text'],
                                'username' => ['Username', 'text'],
                                'email'    => ['Email (used to sign in)', 'email'],
                                'phone'    => ['Phone', 'text'],
                            ] as $field => [$label, $type])
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                                        <div class="form-line {{ $errors->has($field) ? 'error focused' : '' }}">
                                            <input type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" class="form-control"
                                                value="{{ old($field, $user->$field) }}" required>
                                        </div>
                                        @error($field) <label class="error">{{ $message }}</label> @enderror
                                    </div>
                                </div>
                            @endforeach

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label" for="role_id">Role</label>
                                    <select id="role_id" name="role_id" class="form-control" required {{ $isMe ? 'disabled' : '' }}>
                                        @foreach ($roles as $role)
                                            <option value="{{ $role->id }}" @selected((int) old('role_id', $user->role_id ?? $roles->firstWhere('slug', 'author')?->id) === $role->id)>
                                                {{ $role->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @if ($isMe)
                                        {{-- Disabled selects are not submitted; send the current role unchanged --}}
                                        <input type="hidden" name="role_id" value="{{ $user->role_id }}">
                                        <small class="text-muted">You cannot change your own role.</small>
                                    @else
                                        <small class="text-muted">Admin: everything. Author: visitors only.</small>
                                    @endif
                                    @error('role_id') <br><label class="error">{{ $message }}</label> @enderror
                                </div>
                            </div>
                        </div>

                        <h4 style="margin-top:20px;">{{ $editing ? 'Reset Password' : 'Password' }}</h4>
                        @if ($editing)
                            <p class="text-muted">Leave blank to keep the current password. A new password signs this user out everywhere.</p>
                        @endif
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label" for="password">{{ $editing ? 'New Password' : 'Password' }}</label>
                                    <div class="form-line {{ $errors->has('password') ? 'error focused' : '' }}">
                                        <input type="password" id="password" name="password" class="form-control"
                                            autocomplete="new-password" minlength="8" {{ $editing ? '' : 'required' }}>
                                    </div>
                                    <small class="text-muted">At least 8 characters.</small>
                                    @error('password') <br><label class="error">{{ $message }}</label> @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label" for="password_confirmation">Confirm Password</label>
                                    <div class="form-line">
                                        <input type="password" id="password_confirmation" name="password_confirmation"
                                            class="form-control" autocomplete="new-password" minlength="8" {{ $editing ? '' : 'required' }}>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary waves-effect">
                            <i class="material-icons">save</i>
                            <span>{{ $editing ? 'Save Changes' : 'Create User' }}</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
