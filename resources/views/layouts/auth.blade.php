<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>@yield('title', $title ?? 'Log In') - TERA PT Utama Telekomindo</title>
    <link rel="icon" type="image/png" href="{{ asset('images/tera-favicon.png') }}">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --tera-primary: #1d68e1;
            --tera-primary-hover: #1555bd;
            --tera-dark: #0f172a;
            --tera-gray-bg: #f8fafc;
            --tera-border: #e2e8f0;
            --tera-muted: #64748b;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--tera-gray-bg);
            color: var(--tera-dark);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            position: relative;
            overflow-x: hidden;
        }

        /* ── Floating Ambient B2B UTEL TERA Backdrop (Interactive Hover Glow Chips) ── */
        .auth-ambient-stage {
            position: fixed;
            inset: 0;
            pointer-events: none;
            overflow: hidden;
            z-index: 1;
            background-image: radial-gradient(rgba(0, 23, 75, 0.065) 1px, transparent 1px);
            background-size: 28px 28px;
        }

        .auth-watermark {
            position: absolute;
            font-weight: 800;
            letter-spacing: 0.14em;
            line-height: 1;
            user-select: none;
            white-space: nowrap;
            will-change: transform;
            pointer-events: none;
        }

        .auth-wm-1 {
            top: 6%;
            left: 3%;
            font-size: clamp(3.6rem, 7vw, 6.4rem);
            color: rgba(0, 23, 75, 0.045);
            animation: authWmDriftA 16s ease-in-out infinite alternate;
        }

        .auth-wm-2 {
            top: 10%;
            right: 4%;
            font-size: clamp(3.4rem, 6.8vw, 6rem);
            color: rgba(37, 99, 235, 0.055);
            animation: authWmDriftB 18s ease-in-out infinite alternate;
        }

        .auth-wm-3 {
            bottom: 9%;
            left: 4%;
            font-size: clamp(3.2rem, 6.2vw, 5.4rem);
            color: rgba(37, 99, 235, 0.05);
            animation: authWmDriftB 15s ease-in-out infinite alternate-reverse;
        }

        .auth-wm-4 {
            bottom: 5%;
            right: 3%;
            font-size: clamp(1.35rem, 2.4vw, 2.15rem);
            letter-spacing: 0.22em;
            color: rgba(0, 23, 75, 0.05);
            animation: authWmDriftA 20s ease-in-out infinite alternate-reverse;
        }

        /* Outer positioned wrapper handles smooth floating keyframes */
        .auth-chip-pos {
            position: absolute;
            pointer-events: auto;
            will-change: transform;
        }

        .auth-chip-pos:hover {
            animation-play-state: paused;
            z-index: 5;
        }

        .auth-chip-1 { top: 18%; left: 6%; animation: authFloatSlow 7.5s ease-in-out infinite; }
        .auth-chip-2 { top: 47%; left: 4%; animation: authFloatMid 9s ease-in-out -2.2s infinite; }
        .auth-chip-3 { bottom: 20%; left: 7%; animation: authFloatAlt 8.2s ease-in-out -4.1s infinite; }
        .auth-chip-4 { top: 20%; right: 6%; animation: authFloatAlt 8.6s ease-in-out -1.5s infinite; }
        .auth-chip-5 { top: 50%; right: 4%; animation: authFloatSlow 9.4s ease-in-out -3.4s infinite; }
        .auth-chip-6 { bottom: 18%; right: 7%; animation: authFloatMid 7.8s ease-in-out -5s infinite; }

        /* Inner chip handles buttery-smooth hover glow without fighting float transform */
        .auth-float-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.48rem 0.92rem;
            border-radius: 999px;
            background-color: rgba(255, 255, 255, 0.94);
            border: 1px solid #dbeafe;
            color: #00174B;
            font-size: 0.76rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            box-shadow: 0 10px 26px -14px rgba(0, 23, 75, 0.24);
            white-space: nowrap;
            cursor: default;
            user-select: none;
            transition: transform 0.24s cubic-bezier(0.22, 1, 0.36, 1),
                        box-shadow 0.26s ease,
                        border-color 0.22s ease,
                        background-color 0.22s ease,
                        color 0.22s ease;
        }

        .auth-float-chip i {
            color: #2563eb;
            font-size: 0.86rem;
            transition: color 0.22s ease, text-shadow 0.22s ease, transform 0.22s ease;
        }

        .auth-float-chip:hover {
            transform: scale(1.07) translateY(-2px);
            background-color: #ffffff;
            border-color: #3b82f6;
            color: #1d4ed8;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.22),
                        0 0 24px rgba(37, 99, 235, 0.55),
                        0 10px 26px -8px rgba(37, 99, 235, 0.45);
        }

        .auth-float-chip:hover i {
            color: #1d4ed8;
            transform: scale(1.1);
            text-shadow: 0 0 10px rgba(37, 99, 235, 0.55);
        }

        .auth-float-chip.chip-navy {
            background-color: #00174B;
            border-color: #00174B;
            color: #ffffff;
        }

        .auth-float-chip.chip-navy i {
            color: #60a5fa;
        }

        .auth-float-chip.chip-navy:hover {
            transform: scale(1.07) translateY(-2px);
            background-color: #0a2564;
            border-color: #60a5fa;
            color: #ffffff;
            box-shadow: 0 0 0 3px rgba(96, 165, 250, 0.34),
                        0 0 28px rgba(59, 130, 246, 0.72),
                        0 12px 28px -8px rgba(0, 23, 75, 0.55);
        }

        .auth-float-chip.chip-navy:hover i {
            color: #93c5fd;
            text-shadow: 0 0 12px rgba(147, 197, 253, 0.85);
        }

        @keyframes authFloatSlow {
            0%, 100% { transform: translate3d(0, 0, 0) rotate(-1deg); }
            50% { transform: translate3d(6px, -14px, 0) rotate(1.2deg); }
        }

        @keyframes authFloatMid {
            0%, 100% { transform: translate3d(0, 0, 0) rotate(1deg); }
            50% { transform: translate3d(-8px, -16px, 0) rotate(-1.2deg); }
        }

        @keyframes authFloatAlt {
            0%, 100% { transform: translate3d(0, 0, 0) rotate(-0.8deg); }
            50% { transform: translate3d(7px, 12px, 0) rotate(1deg); }
        }

        @keyframes authWmDriftA {
            0% { transform: translate3d(0, 0, 0); }
            100% { transform: translate3d(18px, -14px, 0); }
        }

        @keyframes authWmDriftB {
            0% { transform: translate3d(0, 0, 0); }
            100% { transform: translate3d(-18px, 14px, 0); }
        }

        @keyframes authEmblemFloat {
            0%, 100% { transform: translate3d(0, 0, 0); }
            50% { transform: translate3d(0, -5px, 0); }
        }

        @keyframes authCardReveal {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 1099.98px) {
            .auth-chip-pos {
                display: none;
            }
        }

        @media (max-width: 575.98px) {
            body {
                padding: 1.25rem 0.85rem;
            }

            .auth-card {
                padding: 1.5rem 1.2rem !important;
                border-radius: 16px !important;
            }

            .auth-title {
                font-size: 1.28rem !important;
            }

            .auth-toast-stage {
                left: 0.75rem !important;
                right: 0.75rem !important;
                max-width: calc(100vw - 1.5rem) !important;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .auth-watermark,
            .auth-chip-pos,
            .auth-brand-emblem,
            .auth-card {
                animation: none !important;
            }
        }

        .auth-container {
            width: 100%;
            max-width: 440px;
            position: relative;
            z-index: 2;
        }

        .auth-brand-emblem-wrap {
            display: flex;
            justify-content: center;
            margin-bottom: 0.7rem;
        }

        .auth-brand-emblem {
            width: 62px;
            height: 62px;
            border-radius: 16px;
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 24px -10px rgba(0, 23, 75, 0.16), 0 2px 6px rgba(15, 23, 42, 0.04);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            animation: authEmblemFloat 4.8s ease-in-out infinite;
        }

        .auth-brand-emblem-img {
            height: 38px;
            width: auto;
            display: block;
            object-fit: contain;
        }

        .brand-logo-text {
            color: #00174B;
            font-size: 1.95rem;
            font-weight: 800;
            letter-spacing: 0.12em;
            line-height: 1;
        }

        .auth-brand-divider {
            width: 140px;
            height: 1px;
            margin: 0.65rem auto 0.6rem;
            border: 0;
            background-color: #cbd5e1;
            opacity: 1;
        }

        .brand-subtitle {
            font-size: 0.77rem;
            color: var(--tera-muted);
            font-weight: 500;
            letter-spacing: 0.015em;
            line-height: 1.45;
        }

        .auth-card {
            background: #ffffff;
            border: 1px solid var(--tera-border);
            border-radius: 16px;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.06), 0 8px 10px -6px rgba(15, 23, 42, 0.04);
            padding: 2.15rem 2.25rem;
            transition: all 0.2s ease-in-out;
            animation: authCardReveal 0.35s ease-out both;
        }

        .auth-card-head {
            text-align: center;
        }

        .auth-head-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            margin-bottom: 0.75rem;
        }

        .auth-title {
            font-size: 1.48rem;
            font-weight: 800;
            letter-spacing: -0.025em;
            color: #00174B;
            margin-bottom: 0.35rem;
            line-height: 1.2;
        }

        .auth-description {
            font-size: 0.84rem;
            color: var(--tera-muted);
            line-height: 1.5;
        }

        .auth-card-divider {
            height: 1px;
            border: 0;
            background-color: #e2e8f0;
            margin: 1.2rem 0 1.4rem;
            opacity: 1;
        }

        .form-label {
            font-size: 0.84rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 0.4rem;
        }

        .form-control {
            border-radius: 10px;
            border: 1.5px solid var(--tera-border);
            padding: 0.65rem 0.95rem;
            font-size: 0.9rem;
            transition: all 0.15s ease;
        }

        .form-control:focus {
            border-color: var(--tera-primary);
            box-shadow: 0 0 0 4px rgba(29, 104, 225, 0.12);
        }

        .form-control.is-invalid {
            border-color: #ef4444;
            background-image: none;
        }

        .form-control.is-invalid:focus {
            box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.12);
        }

        .input-group-password {
            position: relative;
        }

        .input-group-password .form-control {
            padding-right: 44px;
        }

        input[type="password"]::-ms-reveal,
        input[type="password"]::-ms-clear,
        .input-group-password input::-ms-reveal,
        .input-group-password input::-ms-clear {
            display: none !important;
            width: 0 !important;
            height: 0 !important;
        }

        input[type="password"]::-webkit-credentials-auto-fill-button,
        input[type="password"]::-webkit-contacts-auto-fill-button {
            visibility: hidden;
            pointer-events: none;
            position: absolute;
            right: 0;
        }

        .password-toggle-btn {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            width: 34px;
            height: 34px;
            border-radius: 8px;
            background: transparent;
            border: none;
            color: var(--tera-muted);
            cursor: pointer;
            padding: 0;
            z-index: 10;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .password-toggle-btn:hover {
            background-color: #f1f5f9;
            color: var(--tera-dark);
        }

        /* ── OTP Inputs ── */
        .auth-otp-icon-box {
            width: 58px;
            height: 58px;
            border-radius: 50%;
            background-color: #00174B;
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.55rem;
            margin-bottom: 0.9rem;
        }

        .auth-otp-email-pill {
            display: inline-block;
            margin-top: 0.45rem;
            padding: 0.25rem 0.72rem;
            border-radius: 999px;
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e40af;
            font-size: 0.8rem;
            font-weight: 600;
            word-break: break-all;
        }

        .otp-inputs-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 0.5rem;
            max-width: 340px;
            margin: 0 auto;
        }

        .otp-digit-input {
            width: 100% !important;
            height: 54px !important;
            font-size: 1.35rem !important;
            font-weight: 700 !important;
            text-align: center;
            padding: 0 !important;
            border-radius: 10px !important;
            border: 1.5px solid #cbd5e1 !important;
            background-color: #f8fafc !important;
            color: #00174B !important;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
        }

        .otp-digit-input:focus {
            border-color: var(--tera-primary) !important;
            background-color: #ffffff !important;
            box-shadow: 0 0 0 3.5px rgba(29, 104, 225, 0.15) !important;
            outline: none;
        }

        .otp-digit-input.filled {
            border-color: #00174B !important;
            background-color: #eff6ff !important;
        }

        /* ── Alerts & Toasts ── */
        @keyframes authAlertFadeIn {
            from { opacity: 0; transform: translateY(-6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .auth-alert {
            position: relative;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            padding: 0.85rem 0.95rem;
            border-radius: 12px;
            border: 1px solid transparent;
            margin-bottom: 1.25rem;
            animation: authAlertFadeIn 0.25s ease-out both;
        }

        .auth-alert-success {
            background-color: #f0fdf4;
            border-color: #bbf7d0;
            color: #065f46;
            box-shadow: 0 4px 12px -6px rgba(16, 185, 129, 0.22);
        }

        .auth-alert-danger {
            background-color: #fef2f2;
            border-color: #fecaca;
            color: #991b1b;
            box-shadow: 0 4px 12px -6px rgba(239, 68, 68, 0.2);
        }

        .auth-alert-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 1rem;
            line-height: 1;
            color: #ffffff;
        }

        .auth-alert-success .auth-alert-icon { background-color: #10b981; }
        .auth-alert-danger .auth-alert-icon { background-color: #ef4444; }
        .auth-alert-body { flex: 1 1 auto; min-width: 0; }
        .auth-alert-title { font-size: 0.82rem; font-weight: 700; line-height: 1.3; margin-bottom: 0.15rem; }
        .auth-alert-text { font-size: 0.8rem; line-height: 1.45; opacity: 0.92; word-break: break-word; }

        .auth-alert-close {
            width: 26px;
            height: 26px;
            border-radius: 999px;
            border: none;
            background: rgba(15, 23, 42, 0.06);
            color: inherit;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            cursor: pointer;
            padding: 0;
            font-size: 0.78rem;
        }

        @keyframes authToastSlideIn {
            from { opacity: 0; transform: translateY(-12px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        @keyframes authToastProgress {
            from { width: 100%; }
            to { width: 0%; }
        }

        .auth-toast-stage {
            position: fixed;
            top: 1.25rem;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1090;
            width: min(460px, calc(100vw - 2rem));
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            pointer-events: none;
        }

        .auth-page-toast {
            position: relative;
            overflow: hidden;
            pointer-events: auto;
            display: flex;
            align-items: center;
            gap: 0.9rem;
            padding: 0.95rem 1.05rem;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 14px;
            box-shadow: 0 18px 38px -12px rgba(15, 23, 42, 0.16), 0 4px 12px -4px rgba(16, 185, 129, 0.12);
            animation: authToastSlideIn 0.28s cubic-bezier(0.16, 1, 0.3, 1) both;
            transition: opacity 0.25s ease, transform 0.25s ease;
        }

        .auth-page-toast.is-hiding { opacity: 0; transform: translateY(-8px); }

        .auth-toast-icon {
            width: 40px;
            height: 40px;
            border-radius: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #059669;
            font-size: 1.15rem;
        }

        .auth-toast-body { flex: 1 1 auto; min-width: 0; }
        .auth-toast-title { font-size: 0.875rem; font-weight: 700; color: #0f172a; line-height: 1.3; margin-bottom: 0.18rem; }
        .auth-toast-text { font-size: 0.8rem; color: #475569; line-height: 1.45; margin: 0; word-break: break-word; }

        .auth-toast-close {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            border: none;
            background: transparent;
            color: #94a3b8;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            padding: 0;
            font-size: 0.8rem;
        }

        .auth-toast-close:hover { background: #f1f5f9; color: #0f172a; }
        .auth-toast-progress { position: absolute; left: 0; right: 0; bottom: 0; height: 3px; background: #ecfdf5; }
        .auth-toast-progress-bar { height: 100%; background-color: #10b981; animation: authToastProgress 6s linear forwards; }
        .auth-page-toast:hover .auth-toast-progress-bar { animation-play-state: paused; }

        .btn-primary-tera {
            background-color: var(--tera-primary);
            border-color: var(--tera-primary);
            color: #ffffff;
            font-weight: 600;
            font-size: 0.92rem;
            padding: 0.72rem 1.25rem;
            border-radius: 10px;
            transition: all 0.2s ease;
        }

        .btn-primary-tera:hover, .btn-primary-tera:focus {
            background-color: var(--tera-primary-hover);
            border-color: var(--tera-primary-hover);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(29, 104, 225, 0.25);
        }

        .auth-link {
            color: var(--tera-primary);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            transition: color 0.15s ease;
        }

        .auth-link:hover {
            color: var(--tera-primary-hover);
            text-decoration: underline;
        }

        .company-footer {
            font-size: 0.78rem;
            color: var(--tera-muted);
            text-align: center;
            margin-top: 1.5rem;
        }

        @media (max-width: 575.98px) {
            .auth-card {
                padding: 1.65rem 1.35rem;
            }
            .auth-toast-stage {
                top: 0.85rem;
                width: calc(100vw - 1.5rem);
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    <!-- Ambient Floating B2B UTEL TERA Backdrop (Hover-Glowing Interactive Spans) -->
    <div class="auth-ambient-stage" aria-hidden="true">
        <span class="auth-watermark auth-wm-1">B2B</span>
        <span class="auth-watermark auth-wm-2">TERA</span>
        <span class="auth-watermark auth-wm-3">UTEL</span>
        <span class="auth-watermark auth-wm-4">PT UTAMA TELEKOMINDO</span>

        <span class="auth-chip-pos auth-chip-1">
            <span class="auth-float-chip chip-navy">
                <i class="bi bi-buildings-fill"></i>
                <span>B2B &bull; UTEL TERA</span>
            </span>
        </span>
        <span class="auth-chip-pos auth-chip-2">
            <span class="auth-float-chip">
                <i class="bi bi-broadcast-pin"></i>
                <span>VHF / UHF Two-Way Radio</span>
            </span>
        </span>
        <span class="auth-chip-pos auth-chip-3">
            <span class="auth-float-chip">
                <i class="bi bi-shield-check"></i>
                <span>24-Hour SLA Guarantee</span>
            </span>
        </span>

        <span class="auth-chip-pos auth-chip-4">
            <span class="auth-float-chip">
                <i class="bi bi-reception-4"></i>
                <span>PT Utama Telekomindo</span>
            </span>
        </span>
        <span class="auth-chip-pos auth-chip-5">
            <span class="auth-float-chip chip-navy">
                <i class="bi bi-cpu-fill"></i>
                <span>Enterprise Rental Platform</span>
            </span>
        </span>
        <span class="auth-chip-pos auth-chip-6">
            <span class="auth-float-chip">
                <i class="bi bi-file-earmark-check-fill"></i>
                <span>B2B Contracts &amp; Billing</span>
            </span>
        </span>
    </div>

    @if (session('status') || session('success'))
        @php
            $authRawStatus = session('status') ?? session('success');
            $authToastTitle = session('status_title', $authRawStatus === 'verification-link-sent' ? 'Verification Link Sent' : 'Notice');
            $authToastMessage = $authRawStatus === 'verification-link-sent'
                ? 'A new verification link has been sent to the email address you provided during registration.'
                : $authRawStatus;
        @endphp
        <div class="auth-toast-stage" aria-live="polite" aria-atomic="true">
            <div class="auth-page-toast" id="authPageToast" role="status">
                <span class="auth-toast-icon" aria-hidden="true">
                    <i class="bi {{ session('status_icon', 'bi-check-circle-fill') }}"></i>
                </span>
                <div class="auth-toast-body">
                    <div class="auth-toast-title">{{ $authToastTitle }}</div>
                    <p class="auth-toast-text">{{ $authToastMessage }}</p>
                </div>
                <button type="button" class="auth-toast-close" onclick="dismissAuthToast()" aria-label="Close notification">
                    <i class="bi bi-x-lg"></i>
                </button>
                <div class="auth-toast-progress" aria-hidden="true">
                    <div class="auth-toast-progress-bar"></div>
                </div>
            </div>
        </div>
    @endif

    <div class="auth-container">
        @yield('content')

        <div class="company-footer">
            &copy; {{ date('Y') }} PT Utama Telekomindo &bull; TERA v1.0
        </div>
    </div>

    <!-- Bootstrap 5.3 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

    <script>
        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (!input || !icon) return;

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        }

        function dismissAuthToast() {
            const toast = document.getElementById('authPageToast');
            if (!toast) return;
            toast.classList.add('is-hiding');
            setTimeout(() => toast.closest('.auth-toast-stage')?.remove(), 250);
        }

        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            const toast = document.getElementById('authPageToast');
            if (!toast) return;

            let remaining = 6000;
            let start = Date.now();
            let timer = setTimeout(dismissAuthToast, remaining);

            toast.addEventListener('mouseenter', function () {
                clearTimeout(timer);
                remaining = Math.max(800, remaining - (Date.now() - start));
            });

            toast.addEventListener('mouseleave', function () {
                start = Date.now();
                timer = setTimeout(dismissAuthToast, remaining);
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
