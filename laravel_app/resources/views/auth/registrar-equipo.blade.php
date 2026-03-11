@extends('layouts.auth')

@section('content')
@php
    $branchOptions = collect($branches ?? []);
    $defaultBranch = old('sucursal_id', $defaultBranchId ?? '');
    $hasBranches = $branchOptions->isNotEmpty();
@endphp
<div class="device-registration-screen">
    <div class="device-registration-modal" role="dialog" aria-modal="true" aria-labelledby="device-registration-title">
        <div class="device-registration-head">
            <h5 class="mb-0" id="device-registration-title">
                <i class="bi bi-shield-lock me-2"></i>Registro de equipo requerido
            </h5>
        </div>
        <div class="device-registration-body">
            <p class="text-muted mb-4">
                Este equipo aun no esta registrado. Debes completar el registro para desbloquear el sistema.
            </p>

            @if (!$hasBranches)
                <div class="alert alert-danger mb-4" role="alert">
                    No hay sucursales activas para registrar este equipo. Crea o activa una sucursal desde configuracion.
                </div>
            </div>
            @endif

            <form method="POST" action="{{ route('device.register.store') }}">
                @csrf
                <input type="hidden" name="_registration_key" value="{{ $registrationPasskey ?? '' }}">

                <div class="mb-3">
                    <label for="sucursal_id" class="form-label fw-bold">Sucursal</label>
                    <select
                        class="form-select @error('sucursal_id') is-invalid @enderror"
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
                        class="form-control @error('nombre_equipo') is-invalid @enderror"
                        id="nombre_equipo"
                        name="nombre_equipo"
                        value="{{ old('nombre_equipo') }}"
                        required
                        autofocus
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
                        class="form-select @error('pos_equipo_modo') is-invalid @enderror"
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
                    <div class="form-text text-muted">No se puede continuar hasta completar el registro.</div>
                </div>

                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-primary" {{ $hasBranches ? '' : 'disabled' }}>
                        Registrar equipo y continuar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
