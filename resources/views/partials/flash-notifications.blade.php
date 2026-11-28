@php
    $hasFlash = session('success')
        || session('error')
        || session('warning')
        || session('info')
        || (isset($errors) && $errors->any());
@endphp

@if($hasFlash)
@once
<style>
@keyframes teraFlashSlideIn {
    0% {
        opacity: 0;
        transform: translateY(-14px) scale(0.98);
    }
    100% {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

@keyframes teraFlashProgress {
    from { width: 100%; }
    to { width: 0%; }
}

.tera-flash-wrap {
    position: fixed;
    top: 1.15rem;
    left: 50%;
    transform: translateX(-50%);
    z-index: 1090;
    width: min(460px, calc(100vw - 2rem));
    pointer-events: none;
    margin: 0 !important;
    padding: 0 !important;
}

.tera-flash-stack {
    display: flex;
    flex-direction: column;
    gap: 0.65rem;
    margin: 0;
}

.tera-flash-card {
    position: relative;
    overflow: hidden;
    pointer-events: auto;
    border-radius: 14px;
    padding: 0.8rem 1rem;
    display: flex;
    align-items: center;
    gap: 0.78rem;
    background: #ffffff !important;
    background-image: none !important;
    border: 1px solid #cbd5e1;
    animation: teraFlashSlideIn 0.3s cubic-bezier(0.16, 1, 0.3, 1) both;
    transition: opacity 0.24s ease, transform 0.24s ease;
    box-shadow: 0 16px 36px -12px rgba(15, 23, 42, 0.16), 0 4px 10px -4px rgba(15, 23, 42, 0.08);
}

.tera-flash-card.is-hiding {
    opacity: 0;
    transform: translateY(-10px);
}

.tera-flash-success {
    border-color: #a7f3d0;
}

.tera-flash-danger {
    border-color: #fecaca;
}

.tera-flash-warning {
    border-color: #eab308;
}

.tera-flash-info {
    border-color: #bfdbfe;
}

.tera-flash-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 1.1rem;
    line-height: 1;
    background-image: none !important;
}

.tera-flash-icon i {
    line-height: 1;
    display: inline-flex;
}

.tera-flash-success .tera-flash-icon {
    background-color: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #059669;
}
.tera-flash-danger .tera-flash-icon {
    background-color: #fef2f2;
    border: 1px solid #fecaca;
    color: #dc2626;
}
.tera-flash-warning .tera-flash-icon {
    background-color: #fef9c3;
    border: 1px solid #eab308;
    color: #854d0e;
}
.tera-flash-info .tera-flash-icon {
    background-color: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #2563eb;
}

.tera-flash-body {
    flex: 1 1 auto;
    min-width: 0;
}

.tera-flash-title {
    font-size: 0.875rem;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.3;
    margin-bottom: 0.16rem;
}

.tera-flash-text {
    font-size: 0.815rem;
    color: #475569;
    line-height: 1.48;
    word-break: break-word;
}

.tera-flash-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.45rem;
    margin-top: 0.5rem;
}

.tera-btn-wa-primary {
    background-color: #16a34a;
    color: #ffffff !important;
    border: none;
    border-radius: 999px;
    padding: 0.34rem 0.82rem;
    font-size: 0.75rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.38rem;
    box-shadow: 0 3px 10px -4px rgba(22, 163, 74, 0.4);
    transition: transform 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
    text-decoration: none !important;
    white-space: nowrap;
}
.tera-btn-wa-primary:hover {
    transform: translateY(-1px);
    background-color: #15803d;
    box-shadow: 0 6px 16px -4px rgba(22, 163, 74, 0.48);
    color: #ffffff !important;
}

.tera-btn-wa-secondary {
    background: #ffffff;
    color: #15803d !important;
    border: 1.5px solid rgba(22, 163, 74, 0.42);
    border-radius: 10px;
    padding: 0.4rem 0.85rem;
    font-size: 0.78rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 0.42rem;
    transition: all 0.15s ease;
    text-decoration: none !important;
    white-space: nowrap;
}
.tera-btn-wa-secondary:hover {
    background: #16a34a;
    border-color: #16a34a;
    color: #ffffff !important;
    transform: translateY(-1px);
    box-shadow: 0 6px 14px -4px rgba(22, 163, 74, 0.4);
}

.tera-flash-close {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    border: none;
    background: rgba(15, 23, 42, 0.05);
    color: #64748b;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    align-self: center;
    cursor: pointer;
    transition: background-color 0.15s ease, color 0.15s ease;
    font-size: 0.85rem;
    line-height: 1;
    padding: 0;
}
.tera-flash-close:hover {
    background: rgba(15, 23, 42, 0.12);
    color: #0f172a;
}

.tera-flash-progress {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    height: 3px;
    background: rgba(15, 23, 42, 0.05);
}

.tera-flash-progress-bar {
    height: 100%;
    animation: teraFlashProgress 6s linear forwards;
}

.tera-flash-success .tera-flash-progress-bar {
    background-color: #10b981;
}

.tera-flash-info .tera-flash-progress-bar {
    background-color: #2563eb;
}

.tera-flash-card:hover .tera-flash-progress-bar {
    animation-play-state: paused;
}

@media (max-width: 575.98px) {
    .tera-flash-wrap {
        top: 0.85rem;
        width: calc(100vw - 1.5rem);
    }
    .tera-flash-card {
        padding: 0.85rem 0.95rem;
        gap: 0.72rem;
    }
}

@media print {
    .tera-flash-wrap {
        display: none !important;
    }
}
</style>
@endonce

<div class="tera-flash-wrap" id="teraFlashOverlay" aria-live="polite" aria-atomic="true">
    <div class="tera-flash-stack">
        @if(session('success'))
            @php
                $hasWaActions = session('client_wa_url') || session('admin_wa_url') || session('wa_redirect_url');
            @endphp
            <div class="alert fade show tera-flash-card tera-flash-success mb-0" role="status" data-auto-dismiss="{{ $hasWaActions ? 'false' : 'true' }}">
                <div class="tera-flash-icon" aria-hidden="true">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
                <div class="tera-flash-body">
                    <div class="tera-flash-title">Berhasil</div>
                    <div class="tera-flash-text">{{ session('success') }}</div>

                    @if($hasWaActions)
                        <div class="tera-flash-actions">
                            @if(session('client_wa_url'))
                                <a href="{{ session('client_wa_url') }}" target="_blank" rel="noopener noreferrer" class="tera-btn-wa-primary">
                                    <i class="bi bi-whatsapp"></i>
                                    <span>Chat WA Klien</span>
                                </a>
                            @endif
                            @if(session('admin_wa_url'))
                                <a href="{{ session('admin_wa_url') }}" target="_blank" rel="noopener noreferrer" class="tera-btn-wa-secondary">
                                    <i class="bi bi-whatsapp"></i>
                                    <span>Chat WA Admin</span>
                                </a>
                            @endif
                            @if(session('wa_redirect_url'))
                                <a href="{{ session('wa_redirect_url') }}" target="_blank" rel="noopener noreferrer" id="btnFlashWaRedirect" class="tera-btn-wa-primary">
                                    <i class="bi bi-whatsapp"></i>
                                    <span>{{ session('wa_redirect_label', 'Chat WA Admin') }}</span>
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
                <button type="button" class="tera-flash-close" onclick="dismissTeraFlash(this)" aria-label="Tutup notifikasi">
                    <i class="bi bi-x-lg"></i>
                </button>
                @if(!$hasWaActions)
                    <div class="tera-flash-progress" aria-hidden="true">
                        <div class="tera-flash-progress-bar"></div>
                    </div>
                @endif
            </div>
        @endif

        @if(session('error'))
            <div class="alert fade show tera-flash-card tera-flash-danger mb-0" role="alert" data-auto-dismiss="false">
                <div class="tera-flash-icon" aria-hidden="true">
                    <i class="bi bi-x-octagon-fill"></i>
                </div>
                <div class="tera-flash-body">
                    <div class="tera-flash-title">Gagal</div>
                    <div class="tera-flash-text">{{ session('error') }}</div>
                </div>
                <button type="button" class="tera-flash-close" onclick="dismissTeraFlash(this)" aria-label="Tutup notifikasi">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        @endif

        @if(session('warning'))
            <div class="alert fade show tera-flash-card tera-flash-warning mb-0" role="alert" data-auto-dismiss="false">
                <div class="tera-flash-icon" aria-hidden="true">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                </div>
                <div class="tera-flash-body">
                    <div class="tera-flash-title">Peringatan</div>
                    <div class="tera-flash-text">{{ session('warning') }}</div>
                </div>
                <button type="button" class="tera-flash-close" onclick="dismissTeraFlash(this)" aria-label="Tutup notifikasi">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        @endif

        @if(session('info'))
            <div class="alert fade show tera-flash-card tera-flash-info mb-0" role="status" data-auto-dismiss="true">
                <div class="tera-flash-icon" aria-hidden="true">
                    <i class="bi bi-info-circle-fill"></i>
                </div>
                <div class="tera-flash-body">
                    <div class="tera-flash-title">Informasi</div>
                    <div class="tera-flash-text">{{ session('info') }}</div>
                </div>
                <button type="button" class="tera-flash-close" onclick="dismissTeraFlash(this)" aria-label="Tutup notifikasi">
                    <i class="bi bi-x-lg"></i>
                </button>
                <div class="tera-flash-progress" aria-hidden="true">
                    <div class="tera-flash-progress-bar"></div>
                </div>
            </div>
        @endif

        @if(isset($errors) && $errors->any())
            <div class="alert fade show tera-flash-card tera-flash-danger mb-0" role="alert" data-auto-dismiss="false">
                <div class="tera-flash-icon" aria-hidden="true">
                    <i class="bi bi-shield-exclamation"></i>
                </div>
                <div class="tera-flash-body">
                    <div class="tera-flash-title">Periksa Kembali Isian Formulir</div>
                    <ul class="mb-0 ps-3 tera-flash-text" style="margin-top: 0.25rem;">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
                <button type="button" class="tera-flash-close" onclick="dismissTeraFlash(this)" aria-label="Tutup notifikasi">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        @endif
    </div>
</div>

@once
<script>
window.dismissTeraFlash = function (triggerOrCard) {
    const card = triggerOrCard && triggerOrCard.classList && triggerOrCard.classList.contains('tera-flash-card')
        ? triggerOrCard
        : (triggerOrCard && triggerOrCard.closest ? triggerOrCard.closest('.tera-flash-card') : null);
    if (!card || card.dataset.dismissing === '1') return;
    card.dataset.dismissing = '1';
    card.classList.add('is-hiding');
    setTimeout(function () {
        const wrap = card.closest('.tera-flash-wrap');
        card.remove();
        if (wrap && !wrap.querySelector('.tera-flash-card')) {
            wrap.remove();
        }
    }, 240);
};

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('#teraFlashOverlay .tera-flash-card[data-auto-dismiss="true"]').forEach(function (card) {
        let remaining = 6000;
        let start = Date.now();
        let timer = setTimeout(function () { window.dismissTeraFlash(card); }, remaining);

        card.addEventListener('mouseenter', function () {
            clearTimeout(timer);
            remaining = Math.max(800, remaining - (Date.now() - start));
        });

        card.addEventListener('mouseleave', function () {
            start = Date.now();
            timer = setTimeout(function () { window.dismissTeraFlash(card); }, remaining);
        });
    });
});
</script>
@endonce
@endif

