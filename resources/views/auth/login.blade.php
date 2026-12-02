@extends('layouts.auth-materio')

@section('title', 'Iniciar sesión')

@section('content')
    <a href="{{ route('home') }}" class="webnu-auth-back">
        <i class="icon-base ri ri-arrow-left-s-line"></i> Volver al inicio
    </a>

    <div class="card webnu-auth-card">
        <div class="card-body">
            <h1 class="webnu-auth-heading">Iniciar sesión</h1>
            <p class="webnu-auth-subheading">Accede a tu panel de carta digital</p>

            @php
                $googleOAuthReady = \App\PlatformSetting::hasGoogleOAuth();
            @endphp
            @if (! $googleOAuthReady && ((auth()->check() && auth()->user()->isSuperAdmin()) || config('app.debug')))
                <div class="webnu-auth-oauth-hint" role="status">
                    <i class="icon-base ri ri-information-line webnu-auth-oauth-hint__icon" aria-hidden="true"></i>
                    <span>Para mostrar «Continuar con Google», configura el Client ID y el secreto en
                        <a href="{{ route('admin.platform.settings') }}">ajustes de plataforma</a>.</span>
                </div>
            @endif

            @if ($googleOAuthReady)
                <a href="{{ route('auth.google.redirect') }}" class="webnu-auth-google mb-0">
                    <svg class="webnu-auth-google__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.1z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                    </svg>
                    Continuar con Google
                </a>
                <div class="webnu-auth-divider" role="presentation"><span>o</span></div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="webnu-auth-form">
                @csrf

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <div class="input-group input-group-merge @error('email') has-validation @enderror">
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control @error('email') is-invalid @enderror"
                            value="{{ old('email') }}"
                            placeholder="tu@restaurante.com"
                            required
                            autocomplete="email"
                            autofocus
                        >
                        <span class="input-group-text"><i class="icon-base ri ri-mail-line"></i></span>
                        @error('email')
                            <div class="invalid-feedback d-block" role="alert">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Contraseña</label>
                    <div class="input-group input-group-merge @error('password') has-validation @enderror">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="············"
                            required
                            autocomplete="current-password"
                        >
                        <span class="input-group-text"><i class="icon-base ri ri-lock-line"></i></span>
                        @error('password')
                            <div class="invalid-feedback d-block" role="alert">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mb-4">
                    <div class="form-check">
                        <input
                            type="checkbox"
                            class="form-check-input"
                            id="remember"
                            name="remember"
                            {{ old('remember') ? 'checked' : '' }}
                        >
                        <label class="form-check-label" for="remember">Recordar contraseña</label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary d-grid w-100 waves-effect waves-light">
                    Entrar
                </button>
            </form>

            @if (Route::has('password.request'))
                <div class="webnu-auth-footer-links">
                    <a href="{{ route('password.request') }}">¿Olvidaste la contraseña?</a>
                </div>
            @endif

            @if (Route::has('register'))
                <div class="webnu-auth-footer-links">
                    ¿No tienes cuenta? <a href="{{ route('register') }}" data-testid="login-register-link">Crea tu carta gratis</a>
                </div>
            @endif
        </div>
    </div>

    @php
        $twoFactorGate = app(\App\Services\Auth\TwoFactorLoginGate::class);
        $twoFactorPending = $twoFactorGate->pending(request());
    @endphp
    @if ($twoFactorPending)
        {{-- Paso del código 2FA: la contraseña (o Google) ya es correcta, pero no hay sesión hasta dar el código. --}}
        <div class="webnu-2fa-backdrop" role="dialog" aria-modal="true" aria-labelledby="webnu-2fa-title">
            <div class="webnu-2fa-modal card">
                <div class="card-body">
                    <div class="webnu-2fa-icon" aria-hidden="true"><i class="icon-base ri ri-shield-keyhole-line"></i></div>
                    <h2 id="webnu-2fa-title" class="webnu-auth-heading">Verificación en dos pasos</h2>
                    <p class="webnu-auth-subheading">Escribe el código de 6 dígitos de tu app de autenticación o un código de recuperación.</p>

                    <form method="POST" action="{{ route('login.two-factor') }}" class="webnu-auth-form">
                        @csrf
                        <input
                            type="text"
                            name="code"
                            class="form-control webnu-2fa-code @error('two_factor_code') is-invalid @enderror @error('code') is-invalid @enderror"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            placeholder="123 456"
                            maxlength="64"
                            required
                            autofocus
                            aria-label="Código de verificación"
                        >
                        @error('two_factor_code')
                            <div class="invalid-feedback d-block" role="alert">{{ $message }}</div>
                        @enderror
                        @error('code')
                            <div class="invalid-feedback d-block" role="alert">{{ $message }}</div>
                        @enderror
                        <button type="submit" class="btn btn-primary d-grid w-100 mt-4">Verificar y entrar</button>
                    </form>

                    <form method="POST" action="{{ route('login.two-factor.cancel') }}" class="mt-3 text-center">
                        @csrf
                        <button type="submit" class="btn btn-link p-0">Cancelar</button>
                    </form>
                </div>
            </div>
        </div>
        <style>
            .webnu-2fa-backdrop { position: fixed; inset: 0; z-index: 2000; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(15, 23, 42, .55); backdrop-filter: blur(3px); }
            .webnu-2fa-modal { width: 100%; max-width: 420px; margin: 0; box-shadow: 0 20px 50px rgba(0, 0, 0, .25); }
            .webnu-2fa-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; background: rgba(37, 99, 235, .1); color: #2563eb; font-size: 24px; margin-bottom: 12px; }
            .webnu-2fa-modal .btn { text-transform: none; }
            .webnu-2fa-code { font-size: 1.4rem; letter-spacing: .3em; text-align: center; padding: .75rem; }
        </style>
    @endif
@endsection
