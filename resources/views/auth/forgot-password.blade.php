@extends('layouts.auth')

@section('title', 'Forgot Password')

@section('content')
    @include('auth.partials.brand-header')
    
<div class="auth-card">
    <!-- Card Title -->
    <div class="auth-card-head">
        <span class="auth-head-icon" aria-hidden="true">
            <i class="bi bi-key-fill"></i>
        </span>
        <h1 class="auth-title">Forgot Password?</h1>
        <p class="auth-description mb-0">
            No problem. Enter your account email address below and we will send you a password reset code.
        </p>
    </div>
    <hr class="auth-card-divider" aria-hidden="true">

    <!-- Error Alert (Single Notification) -->
    @if ($errors->any())
        @php
            $forgotErrorText = $errors->first();
            $forgotErrorLower = strtolower((string) $forgotErrorText);
            $isMissingAccount = str_contains($forgotErrorLower, 'not found')
                || str_contains($forgotErrorLower, 'not registered')
                || str_contains($forgotErrorLower, 'tidak ditemukan')
                || str_contains($forgotErrorLower, 'belum terdaftar');
        @endphp
        <div class="alert fade show auth-alert auth-alert-danger" role="alert">
            <span class="auth-alert-icon" aria-hidden="true">
                <i class="bi {{ $isMissingAccount ? 'bi-person-x-fill' : 'bi-exclamation-triangle-fill' }}"></i>
            </span>
            <div class="auth-alert-body">
                <div class="auth-alert-title">{{ $isMissingAccount ? 'Account Not Found' : 'Request Failed' }}</div>
                <div class="auth-alert-text">{{ $forgotErrorText }}</div>
            </div>
            <button type="button" class="auth-alert-close" data-bs-dismiss="alert" aria-label="Close">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    @endif

    <!-- Forgot Password Form -->
    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf

        <!-- Email Address -->
        <div class="mb-4">
            <label for="email" class="form-label">Email Address</label>
            <input 
                type="email" 
                id="email" 
                name="email" 
                class="form-control @error('email') is-invalid @enderror" 
                value="{{ old('email', request('email')) }}" 
                placeholder="name@company.com" 
                required 
                autofocus
            >
        </div>

        <!-- Submit Button -->
        <button type="submit" class="btn btn-primary-tera w-100 mb-3">
            Send Password Reset Code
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
