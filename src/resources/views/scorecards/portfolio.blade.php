@extends('layouts.app')

@section('titulo', 'Cuadro de mando del portafolio')
@section('migas', 'Inicio / Cuadro de mando')
@section('encabezado', 'Cuadro de mando del portafolio')

@section('acciones')
    <a href="{{ route('projects.index') }}"
       class="inline-flex min-h-11 items-center gap-2 rounded-full border border-texto-secundario bg-superficie px-4 py-2 text-sm font-semibold text-texto no-underline transition hover:bg-fondo">
        <x-icon name="folder" size="size-4" />
        <span>Ver portafolio</span>
    </a>
@endsection

@section('contenido')
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($widgets as $widget)
            <x-dynamic-component
                :component="$widget->component"
                :widget="$widget"
                :portfolio="$portfolio"
                :phases="$phases"
                :health-options="$healthOptions"
            />
        @endforeach
    </div>
@endsection
