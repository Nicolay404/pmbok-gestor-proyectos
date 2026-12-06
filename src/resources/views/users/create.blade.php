@extends('layouts.app')

@section('titulo', 'Crear usuario')
@section('migas', 'Inicio / Usuarios / Crear usuario')
@section('encabezado', 'Crear usuario')

@section('acciones')
    <a href="{{ route('users.index') }}"
       class="inline-flex min-h-11 items-center justify-center rounded-full border border-texto-secundario bg-superficie px-5 py-2 text-sm font-medium text-texto hover:bg-fondo">
        Volver al listado
    </a>
@endsection

@section('contenido')
    <section aria-labelledby="titulo-form-crear" class="max-w-2xl rounded-tarjeta border border-borde bg-superficie p-6 sm:p-8">
        <h2 id="titulo-form-crear" class="text-lg font-bold text-texto">Datos de la nueva cuenta</h2>
        <p class="mt-1 text-sm text-texto-secundario">
            La cuenta se creará activa y quedará registrada en la bitácora de auditoría.
        </p>

        <form method="POST" action="{{ route('users.store') }}" class="mt-6 space-y-5">
            @csrf

            <div>
                <label for="name" class="block text-sm font-semibold text-texto">
                    Nombre completo <span aria-hidden="true" class="text-salud-rojo">*</span>
                </label>
                <input id="name"
                       name="name"
                       type="text"
                       value="{{ old('name') }}"
                       autocomplete="name"
                       minlength="2"
                       maxlength="120"
                       required
                       @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                       class="mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2.5 text-base text-texto">
                @error('name')
                    <p id="name-error" role="alert" class="mt-1.5 flex items-center gap-1.5 text-sm font-medium text-salud-rojo">
                        <span aria-hidden="true">⛔</span>
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-sm font-semibold text-texto">
                    Correo electrónico <span aria-hidden="true" class="text-salud-rojo">*</span>
                </label>
                <input id="email"
                       name="email"
                       type="email"
                       value="{{ old('email') }}"
                       autocomplete="email"
                       spellcheck="false"
                       maxlength="180"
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

            <fieldset class="space-y-2.5">
                <legend class="text-sm font-semibold text-texto">
                    Rol asignado <span aria-hidden="true" class="text-salud-rojo">*</span>
                </legend>
                @foreach ($roles as $role)
                    <label for="role-{{ $role->value }}"
                           class="flex cursor-pointer items-start gap-3 rounded-xl border border-borde bg-fondo p-3.5">
                        <input id="role-{{ $role->value }}"
                               name="role"
                               type="radio"
                               value="{{ $role->value }}"
                               @checked(old('role', 'manager') === $role->value)
                               class="mt-1 h-5 w-5 shrink-0">
                        <span>
                            <span class="block text-sm font-semibold text-texto">{{ $role->label() }}</span>
                            <span class="block text-xs text-texto-secundario">{{ $role->description() }}</span>
                        </span>
                    </label>
                @endforeach
                @error('role')
                    <p role="alert" class="mt-1 flex items-center gap-1.5 text-sm font-medium text-salud-rojo">
                        <span aria-hidden="true">⛔</span>
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </fieldset>

            <div>
                <div class="flex items-center justify-between gap-2">
                    <label for="password" class="block text-sm font-semibold text-texto">
                        Contraseña inicial <span aria-hidden="true" class="text-salud-rojo">*</span>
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
                <p id="password-help" class="mt-1 text-xs text-texto-secundario">Debe tener al menos 8 caracteres.</p>
                @error('password')
                    <p id="password-error" role="alert" class="mt-1.5 flex items-center gap-1.5 text-sm font-medium text-salud-rojo">
                        <span aria-hidden="true">⛔</span>
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-texto">
                    Confirmar contraseña inicial <span aria-hidden="true" class="text-salud-rojo">*</span>
                </label>
                <input id="password_confirmation"
                       name="password_confirmation"
                       type="password"
                       autocomplete="new-password"
                       minlength="8"
                       required
                       class="mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2.5 text-base text-texto">
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button type="submit"
                        class="inline-flex min-h-12 items-center justify-center rounded-full bg-primario px-6 py-2.5 text-sm font-semibold text-white hover:bg-primario-hover">
                    Crear usuario
                </button>
                <a href="{{ route('users.index') }}"
                   class="inline-flex min-h-12 items-center justify-center rounded-full border border-texto-secundario bg-superficie px-6 py-2.5 text-sm font-medium text-texto hover:bg-fondo">
                    Cancelar
                </a>
            </div>
        </form>
    </section>
@endsection
