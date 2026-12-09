@extends('layouts.app')

@section('titulo', 'Gestión de usuarios')
@section('migas', 'Inicio / Usuarios')
@section('encabezado', 'Gestión de usuarios')

@section('acciones')
    <a href="{{ route('users.create') }}"
       class="inline-flex min-h-11 items-center justify-center rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white hover:bg-primario-hover">
        Nuevo usuario
    </a>
@endsection

@section('contenido')
    <search aria-label="Filtrar usuarios">
        <form method="GET" action="{{ route('users.index') }}" class="rounded-tarjeta border border-borde bg-superficie p-5">
            <div class="grid gap-4 md:grid-cols-4">
                <div class="md:col-span-2">
                    <label for="search" class="block text-sm font-semibold text-texto">Buscar por nombre o correo</label>
                    <input id="search"
                           name="search"
                           type="search"
                           value="{{ $filters['search'] ?? '' }}"
                           spellcheck="false"
                           enterkeyhint="search"
                           placeholder="Ej. Ana o gerente1@pmbok.local"
                           class="mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto">
                </div>

                <div>
                    <label for="role" class="block text-sm font-semibold text-texto">Rol</label>
                    <select id="role"
                            name="role"
                            class="mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto">
                        <option value="">Todos los roles</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected(($filters['role'] ?? '') === $role->value)>
                                {{ $role->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="block text-sm font-semibold text-texto">Estado</label>
                    <select id="status"
                            name="status"
                            class="mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto">
                        <option value="">Todos</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Activos</option>
                        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactivos</option>
                    </select>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-3">
                <button type="submit"
                        class="inline-flex min-h-11 items-center justify-center rounded-full bg-primario px-5 py-2 text-sm font-semibold text-white hover:bg-primario-hover">
                    Aplicar filtros
                </button>
                <a href="{{ route('users.index') }}"
                   class="inline-flex min-h-11 items-center justify-center rounded-full border border-texto-secundario bg-superficie px-5 py-2 text-sm font-medium text-texto hover:bg-fondo">
                    Limpiar filtros
                </a>
            </div>
        </form>
    </search>

    <section aria-labelledby="titulo-tabla-usuarios" class="mt-6 rounded-tarjeta border border-borde bg-superficie">
        <div class="flex items-center justify-between border-b border-borde px-5 py-4">
            <h2 id="titulo-tabla-usuarios" class="text-base font-bold text-texto">
                Cuentas registradas (<span class="font-mono">{{ $users->total() }}</span>)
            </h2>
        </div>

        @if ($users->isEmpty())
            <div class="p-8 text-center">
                <p class="text-base font-semibold text-texto">No se encontraron usuarios con los criterios aplicados.</p>
                <p class="mt-1 text-sm text-texto-secundario">Ajusta los filtros o crea una nueva cuenta desde el botón superior.</p>
                <a href="{{ route('users.index') }}"
                   class="mt-4 inline-flex min-h-11 items-center justify-center rounded-full border border-texto-secundario px-5 py-2 text-sm font-medium text-texto hover:bg-fondo">
                    Ver todos los usuarios
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <caption class="sr-only">Usuarios del sistema con su rol y estado</caption>
                    <thead class="border-b border-borde bg-fondo text-texto-secundario">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">Nombre</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Correo</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Rol</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Estado</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-borde">
                        @foreach ($users as $item)
                            @php
                                $esPropio = (string) auth()->id() === (string) $item->getKey();
                                $dialogId = 'confirmar-desactivar-'.$item->getKey();
                            @endphp
                            <tr>
                                <td class="px-5 py-3.5 font-medium text-texto">
                                    {{ $item->name }}
                                    @if ($esPropio)
                                        <span class="ml-1 rounded-full bg-primario-suave px-2 py-0.5 text-xs font-semibold text-primario">Tú</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 font-mono text-xs text-texto-secundario">{{ $item->email }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center rounded-full bg-primario-suave px-3 py-0.5 text-xs font-semibold text-primario">
                                        {{ $item->role->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($item->isActive())
                                        <span class="inline-flex items-center gap-1 rounded-full bg-salud-verde-fondo px-3 py-0.5 text-xs font-semibold text-salud-verde">
                                            <x-icon name="check" size="size-3.5" />
                                            <span>Activo</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-salud-rojo-fondo px-3 py-0.5 text-xs font-semibold text-salud-rojo">
                                            <x-icon name="x-circle" />
                                            <span>Inactivo</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('users.edit', $item) }}"
                                           class="inline-flex min-h-10 items-center rounded-full border border-texto-secundario bg-superficie px-3.5 py-1.5 text-xs font-semibold text-texto hover:bg-fondo">
                                            Editar
                                        </a>

                                        @if ($item->isActive() && ! $esPropio)
                                            <button type="button"
                                                    data-open-dialog="{{ $dialogId }}"
                                                    class="inline-flex min-h-10 items-center rounded-full border border-salud-rojo bg-salud-rojo-fondo px-3.5 py-1.5 text-xs font-semibold text-salud-rojo hover:opacity-90">
                                                Desactivar
                                            </button>

                                            <dialog id="{{ $dialogId }}"
                                                    aria-labelledby="{{ $dialogId }}-titulo"
                                                    class="w-full max-w-md rounded-contenedor border border-borde bg-superficie p-6 text-texto">
                                                <h1 id="{{ $dialogId }}-titulo" class="text-lg font-bold text-texto">
                                                    Confirmar desactivación de usuario
                                                </h1>
                                                <p class="mt-2 text-sm text-texto-secundario">
                                                    ¿Deseas desactivar a <strong>{{ $item->name }}</strong> ({{ $item->email }})? No podrá iniciar sesión y su sesión activa se cerrará inmediatamente. Su historial permanecerá intacto.
                                                </p>
                                                <div class="mt-6 flex flex-wrap justify-end gap-3">
                                                    <button type="button"
                                                            data-close-dialog="{{ $dialogId }}"
                                                            autofocus
                                                            class="inline-flex min-h-11 items-center justify-center rounded-full border border-texto-secundario bg-superficie px-5 py-2 text-sm font-medium text-texto hover:bg-fondo">
                                                        Cancelar
                                                    </button>
                                                    <form method="POST" action="{{ route('users.deactivate', $item) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit"
                                                                class="inline-flex min-h-11 items-center justify-center rounded-full bg-salud-rojo px-5 py-2 text-sm font-semibold text-white">
                                                            Sí, desactivar
                                                        </button>
                                                    </form>
                                                </div>
                                            </dialog>
                                        @elseif (! $item->isActive())
                                            <form method="POST" action="{{ route('users.reactivate', $item) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        class="inline-flex min-h-10 items-center rounded-full border border-salud-verde bg-salud-verde-fondo px-3.5 py-1.5 text-xs font-semibold text-salud-verde hover:opacity-90">
                                                    Reactivar
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="border-t border-borde px-5 py-4">
                    {{ $users->links() }}
                </div>
            @endif
        @endif
    </section>
@endsection
