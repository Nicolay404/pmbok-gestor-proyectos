@extends('layouts.guest')

@section('titulo', 'Iniciar sesión')

@section('contenido')
    <div>
        <h1 class="text-balance text-3xl font-extrabold tracking-tight text-texto sm:text-4xl">Bienvenido de nuevo</h1>
        <p class="mt-2 text-base text-texto-secundario">
            Inicia sesión para continuar gestionando tu portafolio.
        </p>
    </div>

    @if (session('status'))
        <div role="status" class="anim-banner-enter mt-5 flex items-center gap-2 rounded-tarjeta border border-salud-verde bg-salud-verde-fondo px-4 py-3 text-sm font-medium text-salud-verde">
            <x-icon name="check-circle" size="size-5" />
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5" aria-labelledby="titulo-acceso">
        @csrf
        <span id="titulo-acceso" class="sr-only">Formulario de inicio de sesión</span>

        <div>
            <label for="email" class="mb-1.5 block text-sm font-semibold text-texto">Correo electrónico</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-texto-secundario" aria-hidden="true">
                    <x-icon name="mail" size="size-4" />
                </span>
                <input id="email"
                       name="email"
                       type="email"
                       value="{{ old('email') }}"
                       placeholder="ej. pmo@pmbok.local"
                       autocomplete="username"
                       spellcheck="false"
                       enterkeyhint="next"
                       required
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                       class="block min-h-12 w-full rounded-2xl border border-texto-secundario/65 bg-superficie py-3 pr-4 pl-11 text-base text-texto transition placeholder:text-texto-secundario focus:border-primario">
            </div>
            @error('email')
                <p id="email-error" role="alert" class="mt-1.5 flex items-center gap-1.5 text-sm font-medium text-salud-rojo">
                    <x-icon name="x-circle" size="size-4" />
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-sm font-semibold text-texto">Contraseña</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-texto-secundario" aria-hidden="true">
                    <x-icon name="lock" size="size-4" />
                </span>
                <input id="password"
                       name="password"
                       type="password"
                       placeholder="Tu contraseña"
                       autocomplete="current-password"
                       enterkeyhint="done"
                       required
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                       class="block min-h-12 w-full rounded-2xl border border-texto-secundario/65 bg-superficie py-3 pr-12 pl-11 text-base text-texto transition placeholder:text-texto-secundario focus:border-primario">
                <button type="button"
                        data-toggle-password="password"
                        aria-pressed="false"
                        aria-controls="password"
                        class="absolute inset-y-0 right-0 inline-flex min-w-11 items-center justify-center rounded-r-2xl px-3.5 text-texto-secundario transition hover:text-primario">
                    <span data-icon-show><x-icon name="eye" size="size-4" /></span>
                    <span data-icon-hide class="hidden"><x-icon name="eye-off" size="size-4" /></span>
                    <span data-toggle-label class="sr-only">Mostrar contraseña</span>
                </button>
            </div>
            @error('password')
                <p id="password-error" role="alert" class="mt-1.5 flex items-center gap-1.5 text-sm font-medium text-salud-rojo">
                    <x-icon name="x-circle" size="size-4" />
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5 text-sm">
            <div class="flex min-h-11 items-center gap-2.5">
                <input id="remember"
                       name="remember"
                       type="checkbox"
                       value="1"
                       @checked(old('remember'))
                       class="size-5 rounded border-texto-secundario">
                <label for="remember" class="text-texto-secundario">Recordar sesión</label>
            </div>

            <a href="{{ route('password.request') }}" class="inline-flex min-h-11 items-center font-semibold text-primario underline-offset-4 transition hover:text-primario-hover hover:underline">
                ¿Olvidaste tu contraseña?
            </a>
        </div>

        <button type="submit"
                class="mt-1 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-full bg-gradient-to-r from-sidebar-profundo via-primario to-sidebar-borde px-6 py-3 text-base font-bold text-white shadow-lg shadow-primario/30 transition duration-200 hover:brightness-110 active:scale-[0.985]">
            <span>Iniciar sesión</span>
            <x-icon name="chevron-right" size="size-4" />
        </button>

        <p class="flex items-start gap-2 rounded-tarjeta bg-primario-suave px-4 py-3 text-sm text-texto">
            <x-icon name="shield" size="size-4" class="mt-0.5 shrink-0 text-primario" />
            <span>El acceso lo gestiona la PMO. ¿No tienes cuenta? Solicita tu alta al Superadmin del portafolio.</span>
        </p>
    </form>
@endsection
