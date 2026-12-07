@extends('layouts.guest')

@section('titulo', 'Recuperar contraseña')

@section('contenido')
    <h1 class="text-2xl font-bold text-texto">Recuperar contraseña</h1>
    <p class="mt-1 text-sm text-texto-secundario">
        Ingresa tu correo registrado y te enviaremos un enlace temporal para definir una nueva contraseña.
    </p>

    @if (session('status'))
        <div role="status" class="mt-4 flex items-center gap-2 rounded-tarjeta border border-salud-verde bg-salud-verde-fondo px-4 py-3 text-sm font-medium text-salud-verde">
            <x-icon name="check-circle" class="size-5" />
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5">
        @csrf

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
                   enterkeyhint="send"
                   required
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                   class="mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2.5 text-base text-texto">
            @error('email')
                <p id="email-error" role="alert" class="mt-1.5 flex items-center gap-1.5 text-sm font-medium text-salud-rojo">
                    <x-icon name="x-circle" />
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <button type="submit"
                class="inline-flex min-h-12 w-full items-center justify-center rounded-full bg-primario px-6 py-2.5 text-base font-semibold text-white hover:bg-primario-hover">
            Enviar enlace de recuperación
        </button>

        <p class="text-center text-sm">
            <a href="{{ route('login') }}" class="font-medium text-primario underline hover:text-primario-hover">
                Volver a iniciar sesión
            </a>
        </p>
    </form>
@endsection
