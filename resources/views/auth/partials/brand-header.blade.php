@php
    $authLogoUrl = asset('images/tera-logo-navy.png') . '?v=' . (file_exists(public_path('images/tera-logo-navy.png')) ? filemtime(public_path('images/tera-logo-navy.png')) : 1);
@endphp
<div class="auth-brand-header text-center mb-4">
    <div class="auth-brand-emblem-wrap">
        <div class="auth-brand-emblem" aria-hidden="true">
            <img src="{{ $authLogoUrl }}" alt="TERA PT Utama Telekomindo" class="auth-brand-emblem-img">
        </div>
    </div>
    <div class="brand-logo-text">TERA</div>
    <hr class="auth-brand-divider" aria-hidden="true">
    <div class="brand-subtitle">PT Utama Telekomindo &bull; Telecommunication Equipment Rental Application</div>
</div>
