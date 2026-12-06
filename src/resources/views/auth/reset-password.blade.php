@extends('layouts.guest')

@section('titulo', 'Restablecer contraseña')

@section('contenido')
    <h1 class="text-2xl font-bold text-texto">Restablecer contraseña</h1>
    <p class="mt-1 text-sm text-texto-secundario">
        Define una nueva contraseña segura de al menos 8 caracteres para recuperar el acceso.
    </p>

    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="block text-sm font-semibold text-texto">
                Correo electrónico <span aria-hidden="true" class="text-salud-rojo">*</span>
            </label>
            <input id="email"
                   name="email"
                   type="email"
                   value="{{ old('email', $email) }}"
                   autocomplete="username"
                   spellcheck="false"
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
                    Nueva contraseña <span aria-hidden="true" class="text-salud-rojo">*</span>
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
                   autocomplete="new-password"
                   minlength="8"
                   required
                   aria-describedby="password-help @error('password') password-error @enderror"
                   @error('password') aria-invalid="true" @enderror
                   class="mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2.5 text-base text-texto">
            <p id="password-help" class="mt-1 text-xs text-texto-secundario">Mínimo 8 caracteres.</p>
            @error('password')
                <p id="password-error" role="alert" class="mt-1.5 flex items-center gap-1.5 text-sm font-medium text-salud-rojo">
                    <span aria-hidden="true">⛔</span>
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-semibold text-texto">
                Confirmar nueva contraseña <span aria-hidden="true" class="text-salud-rojo">*</span>
            </label>
            <input id="password_confirmation"
                   name="password_confirmation"
                   type="password"
                   autocomplete="new-password"
                   minlength="8"
                   required
                   class="mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2.5 text-base text-texto">
        </div>

        <button type="submit"
                class="inline-flex min-h-12 w-full items-center justify-center rounded-full bg-primario px-6 py-2.5 text-base font-semibold text-white hover:bg-primario-hover">
            Guardar nueva contraseña
        </button>
    </form>
@endsection
