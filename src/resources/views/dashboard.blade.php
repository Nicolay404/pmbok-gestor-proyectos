@extends('layouts.app')

@section('titulo', 'Inicio')
@section('migas', 'Inicio')
@section('encabezado', 'Bienvenido, '.$user->name)

@section('acciones')
    @if (Route::has('projects.index'))
        <a href="{{ route('projects.index') }}"
           class="inline-flex min-h-11 items-center gap-2 rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white no-underline transition hover:bg-primario-hover">
            <x-icon name="folder" size="size-4" />
            <span>{{ $user->isSuperadmin() ? 'Abrir portafolio' : 'Ir a mis proyectos' }}</span>
        </a>
    @endif
@endsection

@section('contenido')
    <section aria-labelledby="resumen-rol" class="rounded-tarjeta border border-borde bg-superficie p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 id="resumen-rol" class="text-lg font-bold text-texto">Perfil de acceso activo</h2>
                <p class="mt-1 text-sm text-texto-secundario">{{ $user->role->description() }}</p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-salud-verde-fondo px-3.5 py-1 text-sm font-semibold text-salud-verde">
                <x-icon name="check-circle" />
                <span>Cuenta activa ({{ $user->role->label() }})</span>
            </span>
        </div>
    </section>

    @if ($user->isSuperadmin() && $summary !== null)
        <section aria-labelledby="indicadores-pmo" class="mt-6">
            <h2 id="indicadores-pmo" class="text-base font-bold text-texto">Gobierno de acceso y trazabilidad (PMO)</h2>
            <div class="mt-3 grid gap-4 sm:grid-cols-3">
                <div class="rounded-tarjeta border border-borde bg-superficie p-5">
                    <p class="text-sm text-texto-secundario">Usuarios activos</p>
                    <p class="mt-2 font-mono text-3xl font-bold text-texto">{{ $summary['active_users'] }}</p>
                </div>
                <div class="rounded-tarjeta border border-borde bg-superficie p-5">
                    <p class="text-sm text-texto-secundario">Gerentes activos</p>
                    <p class="mt-2 font-mono text-3xl font-bold text-texto">{{ $summary['active_managers'] }}</p>
                </div>
                <div class="rounded-tarjeta border border-borde bg-superficie p-5">
                    <p class="text-sm text-texto-secundario">Eventos auditados</p>
                    <p class="mt-2 font-mono text-3xl font-bold text-texto">{{ $summary['audit_entries'] }}</p>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                @if (Route::has('projects.index'))
                    <a href="{{ route('projects.index') }}"
                       class="inline-flex min-h-11 items-center justify-center gap-2 rounded-full bg-primario px-5 py-2.5 text-sm font-semibold text-white no-underline transition hover:bg-primario-hover">
                        <x-icon name="folder" size="size-4" />
                        <span>Explorar portafolio</span>
                    </a>
                @endif
                @if (Route::has('users.index'))
                    <a href="{{ route('users.index') }}"
                       class="inline-flex min-h-11 items-center justify-center rounded-full border border-texto-secundario bg-superficie px-5 py-2.5 text-sm font-semibold text-texto no-underline transition hover:bg-fondo">
                        Administrar usuarios
                    </a>
                @endif
                @if (Route::has('audit-logs.index'))
                    <a href="{{ route('audit-logs.index') }}"
                       class="inline-flex min-h-11 items-center justify-center rounded-full border border-texto-secundario bg-superficie px-5 py-2.5 text-sm font-semibold text-texto no-underline transition hover:bg-fondo">
                        Consultar bitácora de auditoría
                    </a>
                @endif
            </div>
        </section>
    @else
        <section aria-labelledby="espacio-gerente" class="mt-6 rounded-tarjeta border border-borde bg-superficie p-6">
            <h2 id="espacio-gerente" class="text-base font-bold text-texto">Espacio de gerente de proyecto</h2>
            <p class="mt-2 max-w-prose text-sm text-texto-secundario">
                Tu cuenta trabaja con aislamiento por proyecto. Desde Mis proyectos puedes consultar tus carpetas asignadas, completar entregables obligatorios y registrar aprobaciones de fase.
            </p>
            @if (Route::has('projects.index'))
                <div class="mt-4">
                    <a href="{{ route('projects.index') }}"
                       class="inline-flex min-h-11 items-center gap-2 rounded-full bg-primario px-5 py-2.5 text-sm font-semibold text-white no-underline transition hover:bg-primario-hover">
                        <x-icon name="folder" size="size-4" />
                        <span>Ver mis proyectos</span>
                    </a>
                </div>
            @endif
        </section>
    @endif
@endsection
