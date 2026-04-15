@extends('layouts.auth')

@section('content')
@php
    $appBasePath = rtrim(request()->getBaseUrl(), '/');
    $deviceRegisterAction = ($appBasePath === '' ? '' : $appBasePath) . '/registro-equipo';
    $branchOptions = collect($branches ?? []);
    $branchLabels = $branchOptions
        ->mapWithKeys(static fn (array $branch): array => [(int) ($branch['id'] ?? 0) => (string) ($branch['label'] ?? '')]);
    $defaultBranch = old('sucursal_id', $defaultBranchId ?? '');
    $hasBranches = $branchOptions->isNotEmpty();
    $recoveryDevices = collect($recoveryDevices ?? []);
    $canRecover = $recoveryDevices->isNotEmpty();
    $requestedAction = (string) old('device_action', request()->query('device_action', $canRecover ? 'recover' : 'register'));
    $currentAction = in_array($requestedAction, ['recover', 'register'], true)
        ? $requestedAction
        : ($canRecover ? 'recover' : 'register');

    if (!$canRecover && $currentAction === 'recover') {
        $currentAction = 'register';
    }
@endphp
<div class="device-registration-screen">
    <div class="device-registration-modal" role="dialog" aria-modal="true" aria-labelledby="device-registration-title">
        <div class="device-registration-head">
            <span class="device-registration-kicker">Acceso protegido</span>
            <h5 class="mb-2" id="device-registration-title">
                <i class="bi bi-phone me-2"></i>Autoriza este equipo para continuar
            </h5>
            <p class="mb-0">
                Elige una sola accion: recuperar un equipo ya registrado o crear uno nuevo con autorizacion del administrador.
            </p>
        </div>
        <div class="device-registration-body">
            <div class="device-registration-flow">
                @if ($canRecover)
                    <nav class="device-registration-switch" aria-label="Selecciona la accion de autorizacion">
                        <a
                            href="{{ route('device.register', ['device_action' => 'recover']) }}"
                            class="device-registration-option {{ $currentAction === 'recover' ? 'is-active' : '' }}"
                        >
                            <span class="device-registration-option-icon">
                                <i class="bi bi-arrow-clockwise"></i>
                            </span>
                            <span class="device-registration-option-copy">
                                <strong>Recuperar equipo</strong>
                                <span>Usa esta opcion si este movil o navegador ya estaba autorizado antes.</span>
                            </span>
                        </a>
                        <a
                            href="{{ route('device.register', ['device_action' => 'register']) }}"
                            class="device-registration-option {{ $currentAction === 'register' ? 'is-active' : '' }}"
                        >
                            <span class="device-registration-option-icon">
                                <i class="bi bi-plus-circle"></i>
                            </span>
                            <span class="device-registration-option-copy">
                                <strong>Registrar equipo nuevo</strong>
                                <span>Crea un nuevo acceso si este dispositivo realmente no existe todavia.</span>
                            </span>
                        </a>
                    </nav>
                @endif

                @if ($currentAction === 'recover')
                    <section class="device-registration-panel" aria-labelledby="device-registration-recover-title">
                        <div class="device-registration-panel-head">
                            <div>
                                <span class="device-registration-panel-kicker">Recuperacion guiada</span>
                                <h6 class="mb-1" id="device-registration-recover-title">Vuelve a enlazar este acceso</h6>
                                <p class="mb-0">
                                    Selecciona el equipo correcto y confirma con la clave del administrador para entrar sin crear duplicados.
                                </p>
                            </div>
                            <span class="device-registration-chip">{{ $recoveryDevices->count() }} disponibles</span>
                        </div>

                        <form method="POST" action="{{ $deviceRegisterAction }}" class="device-registration-form">
                            @csrf
                            <input type="hidden" name="_registration_key" value="{{ $registrationPasskey ?? '' }}">
                            <input type="hidden" name="device_action" value="recover">

                            <div class="mb-3">
                                <label class="form-label fw-bold d-block" id="recovery_equipo_id_label">Equipo registrado</label>
                                <div class="device-registration-device-list" role="radiogroup" aria-labelledby="recovery_equipo_id_label">
                                    @foreach ($recoveryDevices as $device)
                                        @php
                                            $deviceId = (int) ($device['id'] ?? 0);
                                            $branchId = (int) ($device['sucursal_id'] ?? 0);
                                            $branchLabel = $branchLabels->get($branchId, $branchId > 0 ? 'Sucursal #' . $branchId : 'Sin sucursal');
                                            $lastSeen = trim((string) ($device['ultimo_acceso_at'] ?? ''));
                                            $ownerLabel = (int) ($device['owner_user_id'] ?? 0) > 0 ? 'Usuario #' . (int) $device['owner_user_id'] : 'Sin usuario fijo';
                                            $isSelected = (string) old('recovery_equipo_id') === (string) $deviceId;
                                        @endphp
                                        <label class="device-registration-device-item">
                                            <input
                                                type="radio"
                                                class="device-registration-device-radio"
                                                name="recovery_equipo_id"
                                                value="{{ $deviceId }}"
                                                {{ $isSelected ? 'checked' : '' }}
                                            >
                                            <span class="device-registration-device-card">
                                                <span class="device-registration-device-row">
                                                    <strong>{{ $device['nombre'] ?? ('Equipo #' . $deviceId) }}</strong>
                                                    <span class="device-registration-device-badge">{{ $branchLabel }}</span>
                                                </span>
                                                <span class="device-registration-device-meta">{{ $ownerLabel }}</span>
                                                @if ($lastSeen !== '')
                                                    <span class="device-registration-device-meta">Ultimo acceso: {{ $lastSeen }}</span>
                                                @endif
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('recovery_equipo_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="recovery_admin_password" class="form-label fw-bold">Clave de administrador</label>
                                <div class="auth-password-group">
                                    <input
                                        type="password"
                                        class="form-control auth-input js-password-field @error('admin_password') is-invalid @enderror"
                                        id="recovery_admin_password"
                                        name="admin_password"
                                        placeholder="Ingresa la clave admin para recuperar el equipo"
                                        required
                                        autocomplete="off"
                                    >
                                    <button
                                        type="button"
                                        class="btn auth-password-toggle js-password-toggle"
                                        data-target="recovery_admin_password"
                                        data-show-label="Mostrar contrasena"
                                        data-hide-label="Ocultar contrasena"
                                        title="Mostrar contrasena"
                                        aria-label="Mostrar contrasena"
                                        aria-pressed="false"
                                    >
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                @error('admin_password')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                <div class="form-text text-muted">
                                    Esta autorizacion reabre el acceso del equipo en este mismo dispositivo.
                                </div>
                            </div>

                            <div class="device-registration-action-bar">
                                <button type="submit" class="btn btn-primary">
                                    Recuperar y continuar
                                </button>
                            </div>
                        </form>
                    </section>
                @else
                    <section class="device-registration-panel" aria-labelledby="device-registration-register-title">
                        <div class="device-registration-panel-head">
                            <div>
                                <span class="device-registration-panel-kicker">Alta nueva</span>
                                <h6 class="mb-1" id="device-registration-register-title">Registra este equipo desde cero</h6>
                                <p class="mb-0">
                                    Asigna una sucursal, define el nombre visible y confirma la autorizacion del administrador antes de entrar.
                                </p>
                            </div>
                            <span class="device-registration-chip">Paso unico</span>
                        </div>

                        @if (!$hasBranches)
                            <div class="alert alert-danger mb-3" role="alert">
                                No hay sucursales activas para registrar este equipo. Crea o activa una sucursal desde configuracion.
                            </div>
                        @elseif ($canRecover)
                            <div class="alert alert-warning mb-3" role="alert">
                                Si este movil ya existia en el sistema, usa la opcion de recuperar para evitar dejar equipos duplicados.
                            </div>
                        @endif

                        @include('auth.partials.device-register-form', [
                            'registrationPasskey' => $registrationPasskey ?? '',
                            'branchOptions' => $branchOptions,
                            'defaultBranch' => $defaultBranch,
                            'hasBranches' => $hasBranches,
                        ])
                    </section>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
