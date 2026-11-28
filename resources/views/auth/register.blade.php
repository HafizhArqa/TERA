@extends('layouts.auth')

@section('title', 'Register')

@section('content')
    @include('auth.partials.brand-header')

<div class="auth-card">
    <!-- Card Title -->
    <div class="auth-card-head">
        <span class="auth-head-icon" aria-hidden="true">
            <i class="bi bi-person-plus-fill"></i>
        </span>
        <h1 class="auth-title">Create New Account</h1>
        <p class="auth-description mb-0">Register your TERA corporate client account</p>
    </div>
    <hr class="auth-card-divider" aria-hidden="true">

    <!-- General Error Alert -->
    @if ($errors->any())
        <div class="alert fade show auth-alert auth-alert-danger" role="alert">
            <span class="auth-alert-icon" aria-hidden="true">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </span>
            <div class="auth-alert-body">
                <div class="auth-alert-title">Registration Failed</div>
                <div class="auth-alert-text">{{ $errors->first() }}</div>
            </div>
            <button type="button" class="auth-alert-close" data-bs-dismiss="alert" aria-label="Close">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    @endif

    <!-- Registration Form -->
    <form method="POST" action="{{ route('register') }}" novalidate>
        @csrf

        <!-- Full Name -->
        <div class="mb-3">
            <label for="nama" class="form-label">Full Name</label>
            <input 
                type="text" 
                id="nama" 
                name="nama" 
                class="form-control @error('nama') is-invalid @enderror" 
                value="{{ old('nama') }}" 
                placeholder="e.g. Alexandre Dumas" 
                required 
                autofocus
            >
        </div>

        <!-- Username -->
        <div class="mb-3">
            <label for="username" class="form-label">Username</label>
            <input 
                type="text" 
                id="username" 
                name="username" 
                class="form-control @error('username') is-invalid @enderror" 
                value="{{ old('username') }}" 
                placeholder="e.g. alexandre" 
                required
            >
        </div>

        <!-- Email Address -->
        <div class="mb-3">
            <label for="email" class="form-label">Email Address</label>
            <input 
                type="email" 
                id="email" 
                name="email" 
                class="form-control @error('email') is-invalid @enderror" 
                value="{{ old('email') }}" 
                placeholder="name@company.com" 
                required
            >
        </div>

        <!-- Password -->
        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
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
        </div>

        <!-- Confirm Password -->
        <div class="mb-4">
            <label for="password_confirmation" class="form-label">Confirm Password</label>
            <div class="input-group-password">
                <input 
                    type="password" 
                    id="password_confirmation" 
                    name="password_confirmation" 
                    class="form-control @error('password_confirmation') is-invalid @enderror" 
                    placeholder="Re-enter your password" 
                    required 
                    autocomplete="new-password"
                >
                <button type="button" class="password-toggle-btn" onclick="togglePassword('password_confirmation', 'password-confirm-toggle-icon')" tabindex="-1" aria-label="Toggle password confirmation visibility">
                    <i id="password-confirm-toggle-icon" class="bi bi-eye"></i>
                </button>
            </div>
        </div>

        <!-- Submit Button -->
        <button type="submit" class="btn btn-primary-tera w-100 mb-3">
            Register
        </button>

        <!-- Back to Login Link -->
        <div class="text-center">
            <span class="text-muted small">Already have an account?</span>
            <a href="{{ route('login') }}" class="auth-link ms-1">
                Log In
            </a>
        </div>
    </form>
</div>
@endsection
