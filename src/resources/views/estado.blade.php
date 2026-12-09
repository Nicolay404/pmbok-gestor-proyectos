@extends('layouts.base')

@section('titulo', 'Estado del sistema')

@section('contenido')
    @php
        $operativo = $status['overall'] === 'operational';
        $nombres = ['app' => 'Aplicación', 'database' => 'Base de datos'];
        $iconos = ['app' => 'bar-chart', 'database' => 'folder'];
        $total = count($status['components']);
        $arribaTotal = collect($status['components'])->where('status', 'up')->count();
        $revision = \Illuminate\Support\Carbon::parse($status['checked_at'])->utc()->format('Y-m-d H:i:s');
    @endphp

    <div class="mx-auto max-w-2xl">
        <p class="text-sm font-semibold text-primario">Gestor PMBOK</p>
        <h1 class="mt-1 text-3xl font-bold text-texto">Estado del sistema</h1>

        <section aria-labelledby="estado-general"
                 class="mt-6 overflow-hidden rounded-tarjeta border {{ $operativo ? 'border-salud-verde/30' : 'border-salud-rojo/30' }} bg-superficie shadow-sm">
            <div class="flex flex-wrap items-center gap-5 p-6 {{ $operativo ? 'bg-salud-verde-fondo/60' : 'bg-salud-rojo-fondo/60' }}">
                <span aria-hidden="true"
                      class="inline-flex size-16 shrink-0 items-center justify-center rounded-full {{ $operativo ? 'bg-salud-verde text-superficie' : 'bg-salud-rojo text-superficie' }}">
                    <x-icon :name="$operativo ? 'check-circle' : 'x-circle'" size="size-9" />
                </span>
                <div class="min-w-0">
                    <h2 id="estado-general" class="text-sm font-semibold text-texto-secundario">Estado general</h2>
                    <p role="status" class="mt-0.5 text-3xl font-bold {{ $operativo ? 'text-salud-verde' : 'text-salud-rojo' }}">
                        {{ $operativo ? 'Operativo' : 'Con fallas' }}
                    </p>
                    <p class="mt-1 text-sm text-texto-secundario">
                        {{ $arribaTotal }} de {{ $total }} componentes responden
                    </p>
                </div>
            </div>
        </section>

        <section aria-labelledby="componentes" class="mt-6">
            <h2 id="componentes" class="text-sm font-semibold text-texto-secundario">Componentes</h2>
            <ul class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach ($status['components'] as $componente)
                    @php $arriba = $componente['status'] === 'up'; @endphp
                    <li class="flex items-center justify-between gap-3 rounded-tarjeta border border-borde bg-superficie p-5 shadow-sm">
                        <span class="flex min-w-0 items-center gap-3">
                            <span aria-hidden="true" class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-primario/10 text-primario">
                                <x-icon :name="$iconos[$componente['name']] ?? 'folder'" size="size-5" />
                            </span>
                            <span class="font-semibold text-texto">{{ $nombres[$componente['name']] ?? $componente['name'] }}</span>
                        </span>
                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1 text-sm font-semibold {{ $arriba ? 'bg-salud-verde-fondo text-salud-verde' : 'bg-salud-rojo-fondo text-salud-rojo' }}">
                            <x-icon :name="$arriba ? 'check-circle' : 'x-circle'" size="size-4" />
                            {{ $arriba ? 'Responde' : 'No responde' }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>

        <footer class="mt-6 flex flex-wrap items-center justify-between gap-3 text-sm text-texto-secundario">
            <p>
                Versión <span class="font-mono">{{ $status['version'] }}</span>
                <span aria-hidden="true">·</span>
                Revisado <time datetime="{{ $status['checked_at'] }}" class="font-mono">{{ $revision }} UTC</time>
            </p>
            <a href="{{ route('login') }}"
               class="inline-flex min-h-11 items-center gap-2 rounded-full border border-texto-secundario bg-superficie px-4 py-2 font-semibold text-texto no-underline transition hover:bg-fondo">
                Ir al inicio de sesión
            </a>
        </footer>
    </div>
@endsection
