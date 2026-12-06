{{-- Diálogo modal accesible. Se reabre solo si su formulario volvió con errores (campo oculto _dialog). --}}
@props(['id', 'title'])

<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-titulo"
        @if(old('_dialog') === $id && $errors->any()) data-open-on-load @endif
        class="w-[min(36rem,calc(100vw-2rem))] rounded-contenedor border border-borde bg-superficie p-0 text-texto shadow-lg">
    <div class="p-6">
        <h2 id="{{ $id }}-titulo" class="text-lg font-bold">{{ $title }}</h2>

        @if(old('_dialog') === $id && $errors->any())
            <div role="alert" class="mt-3 rounded-tarjeta border border-salud-rojo bg-salud-rojo-fondo px-4 py-3 text-sm text-salud-rojo">
                <p class="font-semibold">Revisa los datos:</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{ $slot }}
    </div>
</dialog>
