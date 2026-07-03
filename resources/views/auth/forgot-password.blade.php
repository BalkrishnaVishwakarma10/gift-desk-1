@extends('layouts.guest')

@section('page_title', 'Forgot Password')
@section('page_subtitle', 'Request a reset link for your account')

@section('content')
        <form method="POST" action="{{ route('password.email') }}" class="form-grid">
            @csrf
            <label>
                <span>Email</span>
                <input class="@error('email') field-invalid @enderror" type="email" name="email" value="{{ old('email') }}" required>
                @error('email')<small class="muted">{{ $message }}</small>@enderror
            </label>

            <div class="toolbar">
                <button class="btn btn-primary" type="submit">Send Reset Link</button>
                <a class="btn" href="{{ route('login') }}">Back to login</a>
            </div>
        </form>
@endsection
