@extends('layouts.auth')

@section('content')
<div class="device-registration-screen">
    <div class="device-registration-modal" role="status" aria-live="polite" aria-labelledby="device-registration-complete-title">
        <div class="device-registration-head">
            <span class="device-registration-kicker">Acceso protegido</span>
            <h5 class="mb-2" id="device-registration-complete-title">{{ $redirectTitle ?? 'Procesando acceso' }}</h5>
            <p class="mb-0">{{ $redirectMessage ?? 'Estamos preparando el acceso del equipo.' }}</p>
        </div>
        <div class="device-registration-body">
            <div
                class="device-registration-complete"
                data-device-registration-redirect="{{ $redirectUrl ?? route('dashboard') }}"
                data-device-registration-delay="450"
            >
                <div class="device-registration-complete-spinner" aria-hidden="true">
                    <span class="spinner-border text-primary" role="presentation"></span>
                </div>
                <div class="device-registration-complete-copy">
                    <h6 class="mb-2">Entrando al sistema...</h6>
                    <p class="mb-0 text-muted">
                        Si tu navegador tarda un poco en aplicar el cambio, este paso hace la entrada automaticamente sin que tengas que recargar.
                    </p>
                </div>
                <div class="device-registration-action-bar">
                    <a href="{{ $redirectUrl ?? route('dashboard') }}" class="btn btn-primary">
                        Continuar ahora
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
