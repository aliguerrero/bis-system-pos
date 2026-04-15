@php
    $appBasePath = rtrim(request()->getBaseUrl(), '/');
    $deviceRegisterAction = ($appBasePath === '' ? '' : $appBasePath) . '/registro-equipo';
@endphp
<form method="POST" action="{{ $deviceRegisterAction }}" class="device-registration-form">
    @csrf
    <input type="hidden" name="_registration_key" value="{{ $registrationPasskey }}">
    <input type="hidden" name="device_action" value="register">

    <div class="mb-3">
        <label for="sucursal_id" class="form-label fw-bold">Sucursal</label>
        <select
            class="form-select auth-input @error('sucursal_id') is-invalid @enderror"
            id="sucursal_id"
            name="sucursal_id"
            required
            {{ $hasBranches ? '' : 'disabled' }}
        >
            <option value="">Selecciona sucursal</option>
            @foreach ($branchOptions as $branch)
                <option value="{{ $branch['id'] }}" {{ (string) $defaultBranch === (string) $branch['id'] ? 'selected' : '' }}>
                    {{ $branch['label'] }}
                </option>
            @endforeach
        </select>
        @error('sucursal_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="nombre_equipo" class="form-label fw-bold">Nombre del equipo (ej: Caja principal)</label>
        <input
            type="text"
            class="form-control auth-input @error('nombre_equipo') is-invalid @enderror"
            id="nombre_equipo"
            name="nombre_equipo"
            value="{{ old('nombre_equipo') }}"
            placeholder="Ej: Caja principal"
            required
            autocomplete="off"
            {{ $hasBranches ? '' : 'disabled' }}
        >
        @error('nombre_equipo')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-4">
        <label for="pos_equipo_modo" class="form-label fw-bold">Modo de registro</label>
        <select
            class="form-select auth-input @error('pos_equipo_modo') is-invalid @enderror"
            id="pos_equipo_modo"
            name="pos_equipo_modo"
            {{ $hasBranches ? '' : 'disabled' }}
        >
            <option value="permanente" {{ old('pos_equipo_modo', 'permanente') === 'permanente' ? 'selected' : '' }}>
                Permanente (Recomendado)
            </option>
            <option value="invitado" {{ old('pos_equipo_modo') === 'invitado' ? 'selected' : '' }}>
                Invitado (Se elimina al cerrar sesion)
            </option>
        </select>
        <div class="form-text text-muted">El modo invitado se libera al cerrar sesion. El permanente queda asociado al dispositivo.</div>
    </div>

    <div class="mb-3">
        <label for="register_admin_password" class="form-label fw-bold">Clave de administrador</label>
        <div class="auth-password-group">
            <input
                type="password"
                class="form-control auth-input js-password-field @error('admin_password') is-invalid @enderror"
                id="register_admin_password"
                name="admin_password"
                placeholder="Ingresa la clave admin para autorizar el registro"
                required
                autocomplete="off"
                {{ $hasBranches ? '' : 'disabled' }}
            >
            <button
                type="button"
                class="btn auth-password-toggle js-password-toggle"
                data-target="register_admin_password"
                data-show-label="Mostrar contrasena"
                data-hide-label="Ocultar contrasena"
                title="Mostrar contrasena"
                aria-label="Mostrar contrasena"
                aria-pressed="false"
                {{ $hasBranches ? '' : 'disabled' }}
            >
                <i class="bi bi-eye"></i>
            </button>
        </div>
        @error('admin_password')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
        <div class="form-text text-muted">La autorizacion del administrador es obligatoria para registrar equipos nuevos.</div>
    </div>

    <div class="device-registration-action-bar mt-4">
        <button type="submit" class="btn btn-primary" {{ $hasBranches ? '' : 'disabled' }}>
            Registrar equipo y continuar
        </button>
    </div>
</form>
