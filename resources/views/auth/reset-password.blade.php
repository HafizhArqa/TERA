@extends('layouts.auth')

@section('title', 'Reset Password')

@section('content')
    @include('auth.partials.brand-header')
    
<div class="auth-card">
    <!-- Brand Header -->


    <!-- Card Title -->
    <div class="auth-card-head">
        <span class="auth-head-icon" aria-hidden="true">
            <i class="bi bi-shield-lock-fill"></i>
        </span>
        <h1 class="auth-title">Reset Password</h1>
        <p class="auth-description mb-0">
            Please enter your new password to secure your account.
        </p>
    </div>
    <hr class="auth-card-divider" aria-hidden="true">

    <!-- Error Alert -->
    @if ($errors->any())
        <div class="alert fade show auth-alert auth-alert-danger" role="alert">
            <span class="auth-alert-icon" aria-hidden="true">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </span>
            <div class="auth-alert-body">
                <div class="auth-alert-title">Password Reset Failed</div>
                <div class="auth-alert-text">{{ $errors->first() }}</div>
            </div>
            <button type="button" class="auth-alert-close" data-bs-dismiss="alert" aria-label="Close">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    @endif

    <!-- Reset Password Form -->
    <form method="POST" action="{{ route('password.store') }}" novalidate>
        @csrf

        <!-- Password Reset Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <!-- Email Address -->
        <div class="mb-3">
            <label for="email" class="form-label">Email Address</label>
            <input 
                type="email" 
                id="email" 
                name="email" 
                class="form-control @error('email') is-invalid @enderror" 
                value="{{ old('email', $resolvedEmail ?? $request->query('email', session('password_reset_email'))) }}" 
                required 
                readonly
            >
            @error('email')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <!-- New Password -->
        <div class="mb-3">
            <label for="password" class="form-label">New Password</label>
            <div class="input-group-password">
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    class="form-control @error('password') is-invalid @enderror" 
                    placeholder="Minimum 8 characters" 
                    required 
                    autocomplete="new-password"
                >
                <button type="button" class="password-toggle-btn" onclick="togglePassword('password', 'password-toggle-icon')" tabindex="-1" aria-label="Toggle password visibility">
                    <i id="password-toggle-icon" class="bi bi-eye"></i>
                </button>
            </div>
            @error('password')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <!-- Confirm Password -->
        <div class="mb-4">
            <label for="password_confirmation" class="form-label">Confirm New Password</label>
            <div class="input-group-password">
                <input 
                    type="password" 
                    id="password_confirmation" 
                    name="password_confirmation" 
                    class="form-control @error('password_confirmation') is-invalid @enderror" 
                    placeholder="Re-enter your new password" 
                    required 
                    autocomplete="new-password"
                >
                <button type="button" class="password-toggle-btn" onclick="togglePassword('password_confirmation', 'password-confirm-toggle-icon')" tabindex="-1" aria-label="Toggle password confirmation visibility">
                    <i id="password-confirm-toggle-icon" class="bi bi-eye"></i>
                </button>
            </div>
            @error('password_confirmation')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <!-- Submit Button -->
        <button type="submit" class="btn btn-primary-tera w-100 mb-3">
            Reset Password
        </button>

        <!-- Back to Login Link -->
        <div class="text-center">
            <a href="{{ route('login') }}" class="auth-link d-inline-flex align-items-center">
                <i class="bi bi-arrow-left me-1"></i> Back to Log In
            </a>
        </div>
    </form>
</div>
@endsection
