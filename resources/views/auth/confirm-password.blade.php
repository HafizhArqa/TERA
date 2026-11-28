@extends('layouts.auth')

@section('title', 'Confirm Password')

@section('content')
@include('auth.partials.brand-header')
<div class="auth-card">

    <!-- Card Title -->
    <div class="auth-card-head">
        <span class="auth-head-icon" aria-hidden="true">
            <i class="bi bi-lock-fill"></i>
        </span>
        <h1 class="auth-title">Confirm Password</h1>
        <p class="auth-description mb-0">
            This is a secure area of the application. Please confirm your password before continuing.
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
                <div class="auth-alert-title">Confirmation Failed</div>
                <div class="auth-alert-text">{{ $errors->first() }}</div>
            </div>
            <button type="button" class="auth-alert-close" data-bs-dismiss="alert" aria-label="Close">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    @endif

    <form method="POST" action="{{ route('password.confirm') }}" novalidate>
        @csrf

        <!-- Password -->
        <div class="mb-4">
            <label for="password" class="form-label">Password</label>
            <div class="input-group-password">
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    class="form-control @error('password') is-invalid @enderror" 
                    required 
                    autocomplete="current-password"
                    autofocus
                    placeholder="Enter your password"
                >
                <button type="button" class="password-toggle-btn" onclick="togglePassword('password', 'password-toggle-icon')" tabindex="-1" aria-label="Toggle password visibility">
                    <i id="password-toggle-icon" class="bi bi-eye"></i>
                </button>
            </div>
            @error('password')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary-tera w-100 mb-2">
            Confirm
        </button>
    </form>
</div>
@endsection
