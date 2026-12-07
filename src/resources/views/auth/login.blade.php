@extends('layouts.guest')

@section('titulo', 'Iniciar sesión')

@section('contenido')
    <div class="text-center">
        <h1 class="text-2xl font-bold tracking-tight text-texto sm:text-3xl">Iniciar sesión</h1>
        <p class="mt-1.5 text-sm text-texto-secundario">
            Accede con las credenciales asignadas por la PMO.
        </p>
    </div>

    @if (session('status'))
        <div role="status" class="mt-5 flex items-center gap-2 rounded-tarjeta border border-salud-verde bg-salud-verde-fondo px-4 py-3 text-sm font-medium text-salud-verde">
            <x-icon name="check-circle" size="size-5" />
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="mt-7 space-y-5" aria-labelledby="titulo-acceso">
        @csrf
        <span id="titulo-acceso" class="sr-only">Formulario de inicio de sesión</span>

        <div>
            <label for="email" class="block text-sm font-semibold text-texto">
                Correo electrónico <span aria-hidden="true" class="text-salud-rojo">*</span>
            </label>
            <div class="relative mt-1.5">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-texto-secundario" aria-hidden="true">
                    <x-icon name="mail" size="size-4" />
                </span>
                <input id="email"
                       name="email"
                       type="email"
                       value="{{ old('email') }}"
                       placeholder="nombre@pmbok.local"
                       autocomplete="username"
                       spellcheck="false"
                       enterkeyhint="next"
                       required
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                       class="block min-h-12 w-full rounded-xl border border-texto-secundario/60 bg-superficie py-2.5 pr-4 pl-10 text-base text-texto transition placeholder:text-texto-secundario/70 focus:border-primario">
            </div>
            @error('email')
                <p id="email-error" role="alert" class="mt-1.5 flex items-center gap-1.5 text-sm font-medium text-salud-rojo">
                    <x-icon name="x-circle" />
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-texto">
                Contraseña <span aria-hidden="true" class="text-salud-rojo">*</span>
            </label>
            <div class="relative mt-1.5">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-texto-secundario" aria-hidden="true">
                    <x-icon name="lock" size="size-4" />
                </span>
                <input id="password"
                       name="password"
                       type="password"
                       placeholder="Ingresa tu contraseña"
                       autocomplete="current-password"
                       enterkeyhint="done"
                       required
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                       class="block min-h-12 w-full rounded-xl border border-texto-secundario/60 bg-superficie py-2.5 pr-12 pl-10 text-base text-texto transition placeholder:text-texto-secundario/70 focus:border-primario">
                <button type="button"
                        data-toggle-password="password"
                        aria-pressed="false"
                        aria-controls="password"
                        class="absolute inset-y-0 right-0 inline-flex min-w-11 items-center justify-center rounded-r-xl px-3 text-texto-secundario transition hover:text-primario">
                    <span data-icon-show><x-icon name="eye" size="size-4" /></span>
                    <span data-icon-hide class="hidden"><x-icon name="eye-off" size="size-4" /></span>
                    <span data-toggle-label class="sr-only">Mostrar contraseña</span>
                </button>
            </div>
            @error('password')
                <p id="password-error" role="alert" class="mt-1.5 flex items-center gap-1.5 text-sm font-medium text-salud-rojo">
                    <x-icon name="x-circle" />
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-0.5">
            <div class="flex items-center gap-2">
                <input id="remember"
                       name="remember"
                       type="checkbox"
                       value="1"
                       @checked(old('remember'))
                       class="size-4.5 rounded border-texto-secundario">
                <label for="remember" class="text-sm text-texto">Mantener sesión abierta</label>
            </div>

            <a href="{{ route('password.request') }}" class="text-sm font-semibold text-primario underline hover:text-primario-hover">
                ¿Olvidaste tu contraseña?
            </a>
        </div>

        <button type="submit"
                class="inline-flex min-h-12 w-full items-center justify-center rounded-full bg-primario px-6 py-2.5 text-base font-semibold text-white shadow-sm transition hover:bg-primario-hover active:scale-[0.985]">
            Iniciar sesión
        </button>

        <div class="relative pt-2 text-center">
            <div class="absolute inset-x-0 top-1/2 border-t border-borde" aria-hidden="true"></div>
            <span class="relative bg-superficie px-3 text-xs font-medium text-texto-secundario">
                Acceso gestionado por la PMO
            </span>
        </div>

        <p class="text-center text-xs text-texto-secundario">
            ¿No tienes cuenta? Solicita tu alta al Superadmin del portafolio.
        </p>
    </form>
@endsection
