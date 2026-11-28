@extends('layouts.auth')

@section('title', 'Verify Email')

@section('content')
@include('auth.partials.brand-header')
<div class="auth-card">

    <!-- Card Title -->
    <div class="auth-card-head">
        <span class="auth-head-icon" aria-hidden="true">
            <i class="bi bi-envelope-check-fill"></i>
        </span>
        <h1 class="auth-title">Verify Email</h1>
        <p class="auth-description mb-0">
            Thanks for signing up! Before getting started, please verify your email address by clicking the link we just sent to your email.
        </p>
    </div>
    <hr class="auth-card-divider" aria-hidden="true">

    <div class="d-grid gap-2">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary-tera w-100 mb-2">
                Resend Verification Email
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-secondary w-100">
                Log Out
            </button>
        </form>
    </div>
</div>
@endsection
