@extends('layouts.auth')

@section('content')
@php
    $appBasePath = rtrim(request()->getBaseUrl(), '/');
    $loginAction = ($appBasePath === '' ? '' : $appBasePath) . '/login';
@endphp
<div class="auth-layout">
    <section class="auth-form-panel auth-form-panel-single">
        <div class="auth-login-card">
            <div class="auth-login-logo">
                <img src="{{ asset('assets/images/logo_bis.png') }}" alt="Logo BIS">
            </div>
            <h2 class="auth-login-title">Iniciar sesion</h2>

            <form method="post" action="{{ $loginAction }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label class="form-label auth-label" for="login">Correo o usuario</label>
                    <input
                        id="login"
                        name="login"
                        type="text"
                        class="form-control auth-input @error('login') is-invalid @enderror"
                        value="{{ old('login') }}"
                        autocomplete="username"
                        required
                        maxlength="255"
                        placeholder="admin@example.com o admin"
                    >
                    @error('login')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label auth-label" for="password">Contrasena</label>
                    <div class="auth-password-group">
                        <input
                            id="password"
                            name="password"
                            type="password"
                            class="form-control auth-input js-password-field @error('password') is-invalid @enderror"
                            autocomplete="current-password"
                            required
                            minlength="8"
                            maxlength="255"
                            placeholder="********"
                        >
                        <button
                            type="button"
                            class="btn auth-password-toggle js-password-toggle"
                            data-target="password"
                            data-show-label="Mostrar contrasena"
                            data-hide-label="Ocultar contrasena"
                            title="Mostrar contrasena"
                            aria-label="Mostrar contrasena"
                            aria-pressed="false"
                        >
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    @error('password')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                        <label class="form-check-label auth-check" for="remember">
                            Mantener sesion
                        </label>
                    </div>
                </div>

                <button class="btn auth-submit-btn w-100" type="submit">Entrar al panel</button>
            </form>
        </div>
    </section>
</div>
@endsection
