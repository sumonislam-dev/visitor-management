@extends('layouts.backend.app')

@section('title', 'Change Password')

@section('content')
<div class="container-fluid">
    <div class="row clearfix">
        <div class="col-lg-6 col-md-8 col-sm-12 col-xs-12">
            <div class="card">
                <div class="header">
                    <h2>Change Password</h2>
                </div>
                <div class="body">
                    <form action="{{ route('password.update') }}" method="post" autocomplete="off">
                        @csrf
                        @method('PUT')

                        <div class="form-group">
                            <label class="form-label" for="current_password">Current Password</label>
                            <div class="form-line {{ $errors->has('current_password') ? 'error focused' : '' }}">
                                <input type="password" id="current_password" name="current_password" class="form-control"
                                    autocomplete="current-password" required>
                            </div>
                            @error('current_password')
                                <label class="error">{{ $message }}</label>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="password">New Password</label>
                            <div class="form-line {{ $errors->has('password') ? 'error focused' : '' }}">
                                <input type="password" id="password" name="password" class="form-control"
                                    autocomplete="new-password" minlength="8" required>
                            </div>
                            <small class="text-muted">At least 8 characters.</small>
                            @error('password')
                                <br><label class="error">{{ $message }}</label>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="password_confirmation">Confirm New Password</label>
                            <div class="form-line">
                                <input type="password" id="password_confirmation" name="password_confirmation"
                                    class="form-control" autocomplete="new-password" minlength="8" required>
                            </div>
                        </div>

                        <p class="text-muted">You will stay signed in here; other browsers using your account will be signed out.</p>

                        <button type="submit" class="btn btn-primary waves-effect">
                            <i class="material-icons">lock</i>
                            <span>Update Password</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
