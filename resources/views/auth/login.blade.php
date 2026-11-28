@extends('layouts.auth')

@section('title', 'Log In')

@section('content')
    @include('auth.partials.brand-header')

<div class="auth-card">
    <!-- Card Title -->
    <div class="auth-card-head">
        <span class="auth-head-icon" aria-hidden="true">
            <i class="bi bi-box-arrow-in-right"></i>
        </span>
        <h1 class="auth-title">Welcome Back</h1>
        <p class="auth-description mb-0">Please enter your account details to manage access</p>
    </div>
    <hr class="auth-card-divider" aria-hidden="true">

    <!-- General Error Alert (Single Notification) -->
    @if (session('error') || $errors->any())
        @php
            $loginErrorText = session('error') ?: ($errors->first('login') ?: ($errors->first('password') ?: $errors->first()));
            $loginErrorLower = strtolower((string) $loginErrorText);
            $isAccountMissing = str_contains($loginErrorLower, 'not found')
                || str_contains($loginErrorLower, 'not registered')
                || str_contains($loginErrorLower, 'tidak ditemukan')
                || str_contains($loginErrorLower, 'belum terdaftar');
        @endphp
        <div class="alert fade show auth-alert auth-alert-danger" role="alert">
            <span class="auth-alert-icon" aria-hidden="true">
                <i class="bi {{ $isAccountMissing ? 'bi-person-x-fill' : 'bi-exclamation-triangle-fill' }}"></i>
            </span>
            <div class="auth-alert-body">
                <div class="auth-alert-title">{{ $isAccountMissing ? 'Account Not Found' : 'Login Failed' }}</div>
                <div class="auth-alert-text">{{ $loginErrorText }}</div>
            </div>
            <button type="button" class="auth-alert-close" data-bs-dismiss="alert" aria-label="Close">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    @endif

    <!-- Login Form -->
    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf

        <!-- Email Address / Username -->
        <div class="mb-3">
            <label for="login" class="form-label">Email Address</label>
            <input
                type="text"
                id="login"
                name="login"
                class="form-control @error('login') is-invalid @enderror"
                value="{{ old('login') }}"
                placeholder="name@company.com or username"
                required
                autofocus
                autocomplete="username"
            >
        </div>

        <!-- Password -->
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="password" class="form-label mb-0">Password</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="auth-link">
                        Forgot Password?
                    </a>
                @endif
            </div>
            <div class="input-group-password">
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control @error('password') is-invalid @enderror"
                    placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;"
                    required
                    autocomplete="current-password"
                >
                <button type="button" class="password-toggle-btn" onclick="togglePassword('password', 'password-toggle-icon')" tabindex="-1" aria-label="Toggle password visibility">
                    <i id="password-toggle-icon" class="bi bi-eye"></i>
                </button>
            </div>
        </div>

        <!-- Submit Button -->
        <button type="submit" class="btn btn-primary-tera w-100 mb-3">
            Log In
        </button>

        <!-- Register Link -->
        <div class="text-center">
            <span class="text-muted small">Don't have an account?</span>
            <a href="{{ route('register') }}" class="auth-link ms-1">
                Register
            </a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    function fillLogin(email, password) {
        document.getElementById('login').value = email;
        document.getElementById('password').value = password;
    }
</script>
@endpush
