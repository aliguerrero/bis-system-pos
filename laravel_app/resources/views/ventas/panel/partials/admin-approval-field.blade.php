@php
    $actionKey = isset($actionKey) ? trim((string) $actionKey) : 'generic';
    $label = isset($label) ? trim((string) $label) : 'Clave admin';
    $placeholder = isset($placeholder) ? trim((string) $placeholder) : 'Ingresa clave de administrador';
    $wrapperClass = isset($wrapperClass) ? trim((string) $wrapperClass) : '';
    $inputClass = isset($inputClass) ? trim((string) $inputClass) : '';
    $requestClass = isset($requestClass) ? trim((string) $requestClass) : '';
    $statusClass = isset($statusClass) ? trim((string) $statusClass) : '';
    $scanClass = isset($scanClass) ? trim((string) $scanClass) : '';
    $labelClass = isset($labelClass) ? trim((string) $labelClass) : '';
    $inputId = isset($inputId) ? trim((string) $inputId) : ('pos_admin_approval_' . $actionKey);
    $showScan = isset($showScan) ? (bool) $showScan : false;
@endphp

<div class="ventas-pos-admin-approval js-pos-admin-approval {{ $wrapperClass }}" data-action-key="{{ $actionKey }}">
    <label for="{{ $inputId }}" class="form-label mb-1 {{ $labelClass }}">{{ $label }}</label>
    <div class="input-group ventas-pos-admin-approval-group">
        <input
            id="{{ $inputId }}"
            type="text"
            name="pos_admin_secret_{{ $actionKey }}"
            class="form-control ventas-pos-masked-secret js-pos-admin-approval-password {{ $inputClass }}"
            placeholder="{{ $placeholder }}"
            maxlength="120"
            autocomplete="off"
            autocapitalize="off"
            autocorrect="off"
            spellcheck="false"
            data-form-type="other"
            data-lpignore="true"
            data-1p-ignore="true"
        >
        <button
            type="button"
            class="btn page-btn-soft btn-icon-only js-pos-admin-approval-request {{ $requestClass }}"
            title="Solicitar aprobacion remota"
            aria-label="Solicitar aprobacion remota"
        >
            <i class="bi bi-broadcast-pin"></i>
        </button>
        @if ($showScan)
                <button
                    type="button"
                    class="btn page-btn-soft btn-icon-only d-lg-none js-pos-admin-approval-scan {{ $scanClass }}"
                    title="Escanear clave admin"
                    aria-label="Escanear clave admin"
                >
                <i class="bi bi-qr-code-scan"></i>
            </button>
        @endif
    </div>
    <div class="small text-muted mt-1 js-pos-admin-approval-status {{ $statusClass }}">Sin autorizacion activa.</div>
</div>
