@extends('layouts.guest')

@section('titulo', 'Iniciar sesión')

@section('contenido')
    <h1 class="text-2xl font-bold text-texto">Iniciar sesión</h1>
    <p class="mt-1 text-sm text-texto-secundario">
        Accede con las credenciales asignadas por la PMO.
    </p>

    @if (session('status'))
        <div role="status" class="mt-4 flex items-center gap-2 rounded-tarjeta border border-salud-verde bg-salud-verde-fondo px-4 py-3 text-sm font-medium text-salud-verde">
            <span aria-hidden="true">✔</span>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5" aria-labelledby="titulo-acceso">
        @csrf
        <span id="titulo-acceso" class="sr-only">Formulario de inicio de sesión</span>

        <div>
            <label for="email" class="block text-sm font-semibold text-texto">
                Correo electrónico <span aria-hidden="true" class="text-salud-rojo">*</span>
            </label>
            <input id="email"
                   name="email"
                   type="email"
                   value="{{ old('email') }}"
                   autocomplete="username"
                   spellcheck="false"
                   enterkeyhint="next"
                   required
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                   class="mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2.5 text-base text-texto">
            @error('email')
                <p id="email-error" role="alert" class="mt-1.5 flex items-center gap-1.5 text-sm font-medium text-salud-rojo">
                    <span aria-hidden="true">⛔</span>
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div>
            <div class="flex items-center justify-between gap-2">
                <label for="password" class="block text-sm font-semibold text-texto">
                    Contraseña <span aria-hidden="true" class="text-salud-rojo">*</span>
                </label>
                <button type="button"
                        data-toggle-password="password"
                        aria-pressed="false"
                        aria-controls="password"
                        class="text-sm font-medium text-primario underline hover:text-primario-hover">
                    Mostrar
                </button>
            </div>
            <input id="password"
                   name="password"
                   type="password"
                   autocomplete="current-password"
                   enterkeyhint="done"
                   required
                   @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                   class="mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2.5 text-base text-texto">
            @error('password')
                <p id="password-error" role="alert" class="mt-1.5 flex items-center gap-1.5 text-sm font-medium text-salud-rojo">
                    <span aria-hidden="true">⛔</span>
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <input id="remember"
                       name="remember"
                       type="checkbox"
                       value="1"
                       @checked(old('remember'))
                       class="h-5 w-5 rounded border-texto-secundario">
                <label for="remember" class="text-sm text-texto">Mantener sesión abierta</label>
            </div>

            <a href="{{ route('password.request') }}" class="text-sm font-medium text-primario underline hover:text-primario-hover">
                ¿Olvidaste tu contraseña?
            </a>
        </div>

        <button type="submit"
                class="inline-flex min-h-12 w-full items-center justify-center rounded-full bg-primario px-6 py-2.5 text-base font-semibold text-white hover:bg-primario-hover">
            Iniciar sesión
        </button>
    </form>
@endsection
