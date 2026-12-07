@extends('layouts.base')

@section('titulo', 'Estado del sistema')

@section('contenido')
    @php
        $operativo = $status['overall'] === 'operational';
        $nombres = ['app' => 'Aplicación', 'database' => 'Base de datos'];
    @endphp

    <h1 class="text-2xl font-bold">Estado del sistema</h1>

    <section aria-labelledby="estado-general" class="mt-6 rounded-tarjeta border border-borde bg-superficie p-6">
        <h2 id="estado-general" class="text-sm font-semibold text-texto-secundario">Estado general</h2>
        <p role="status"
           class="mt-2 inline-flex items-center gap-2 rounded-full px-4 py-2 text-lg font-semibold
                  {{ $operativo ? 'bg-salud-verde-fondo text-salud-verde' : 'bg-salud-rojo-fondo text-salud-rojo' }}">
            <x-icon :name="$operativo ? 'check-circle' : 'x-circle'" size="size-6" />
            {{ $operativo ? 'Operativo' : 'Con fallas' }}
        </p>
    </section>

    <section aria-labelledby="componentes" class="mt-6 rounded-tarjeta border border-borde bg-superficie p-6">
        <h2 id="componentes" class="text-sm font-semibold text-texto-secundario">Componentes</h2>
        <ul class="mt-3 divide-y divide-borde">
            @foreach ($status['components'] as $componente)
                @php $arriba = $componente['status'] === 'up'; @endphp
                <li class="flex items-center justify-between py-3">
                    <span>{{ $nombres[$componente['name']] ?? $componente['name'] }}</span>
                    <span class="inline-flex items-center gap-2 font-medium {{ $arriba ? 'text-salud-verde' : 'text-salud-rojo' }}">
                        <x-icon :name="$arriba ? 'check-circle' : 'x-circle'" />
                        {{ $arriba ? 'Responde' : 'No responde' }}
                    </span>
                </li>
            @endforeach
        </ul>
    </section>

    <p class="mt-6 text-sm text-texto-secundario">
        Versión <span class="font-mono">{{ $status['version'] }}</span>
    </p>
@endsection
