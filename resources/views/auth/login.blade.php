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
    <form method="POST" action="{{ route('login', [], false) }}" id="teraLoginForm" novalidate>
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
        <button type="submit" id="teraLoginSubmitBtn" class="btn btn-primary-tera w-100 mb-3">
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

    (function initResilientLoginForm() {
        const form = document.getElementById('teraLoginForm');
        const submitBtn = document.getElementById('teraLoginSubmitBtn');
        if (!form || !submitBtn) return;

        const csrfEndpoint = @json(route('csrf.token', [], false));
        let lastTokenSyncAt = Date.now();
        let isSubmitting = false;
        let refreshInFlight = null;

        function refreshCsrfToken(timeoutMs = 2000) {
            if (refreshInFlight) {
                return refreshInFlight;
            }

            refreshInFlight = (async () => {
                const controller = new AbortController();
                const timer = setTimeout(() => controller.abort(), timeoutMs);
                try {
                    const res = await fetch(csrfEndpoint, {
                        method: 'GET',
                        credentials: 'same-origin',
                        cache: 'no-store',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        signal: controller.signal,
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data && data.token) {
                        const tokenInput = form.querySelector('input[name="_token"]');
                        if (tokenInput) tokenInput.value = data.token;
                        lastTokenSyncAt = Date.now();
                    }
                } catch (_) {
                    // Fallback ke token yang ada jika jaringan sementara tidak merespons
                } finally {
                    clearTimeout(timer);
                    refreshInFlight = null;
                }
            })();

            return refreshInFlight;
        }

        // Segarkan CSRF token secara senyap saat pengguna berpindah kembali ke tab login (termasuk skenario 2 tab)
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible' && (Date.now() - lastTokenSyncAt) > 3000) {
                refreshCsrfToken();
            }
        });

        window.addEventListener('focus', function () {
            if ((Date.now() - lastTokenSyncAt) > 15000) {
                refreshCsrfToken();
            }
        });

        // Cegah double-submit (klik 2x) dan pastikan token segar sebelum POST jika halaman sempat idle
        form.addEventListener('submit', async function (event) {
            if (isSubmitting) {
                event.preventDefault();
                return;
            }

            isSubmitting = true;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Signing in...';

            if (refreshInFlight || (Date.now() - lastTokenSyncAt) > 15000) {
                event.preventDefault();
                await (refreshInFlight || refreshCsrfToken(2000));
                form.submit();
            }
        });
    })();
</script>
@endpush
