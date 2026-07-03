@extends('layouts.guest')

@section('page_title', 'Login')
@section('page_subtitle', 'Access the Plantsguru operations panel')

@section('content')
        <form method="POST" action="{{ route('login') }}" class="form-grid">
            @csrf
            <label>
                <span>Email</span>
                <input class="@error('email') field-invalid @enderror" type="email" name="email" value="{{ old('email') }}" required autofocus>
                @error('email')<small class="muted">{{ $message }}</small>@enderror
            </label>

            <label>
                <span>Password</span>
                <input class="@error('password') field-invalid @enderror" type="password" name="password" required>
                @error('password')<small class="muted">{{ $message }}</small>@enderror
            </label>

            <label style="display:flex;align-items:center;gap:8px;">
                <input type="checkbox" name="remember" value="1" style="width:auto;">
                <span>Remember me</span>
            </label>

            <div class="toolbar">
                <button class="btn btn-primary" type="submit">Login</button>
                <a class="btn" href="{{ route('register') }}">Create account</a>
                <a class="btn" href="{{ route('password.request') }}">Forgot password</a>
            </div>
        </form>
@endsection
