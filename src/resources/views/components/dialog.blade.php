{{-- Diálogo modal accesible con cierre ligero (closedby="any"). Se reabre solo si su formulario volvió con errores (_dialog). --}}
@props(['id', 'title', 'open' => false])

<dialog id="{{ $id }}" closedby="any" aria-labelledby="{{ $id }}-titulo"
        @if($open || (old('_dialog') === $id && $errors->any())) data-open-on-load @endif
        class="w-[min(36rem,calc(100vw-2rem))] max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-contenedor border border-borde bg-superficie p-0 text-texto shadow-xl">
    <div class="p-6">
        <div class="flex items-start justify-between gap-4">
            <h1 id="{{ $id }}-titulo" class="text-lg font-bold leading-snug text-texto">{{ $title }}</h1>
            <button type="button" data-close-dialog="{{ $id }}"
                    aria-label="Cerrar diálogo"
                    class="inline-flex size-11 shrink-0 items-center justify-center rounded-full border border-borde bg-superficie text-texto-secundario transition hover:bg-fondo hover:text-texto">
                <x-icon name="x" size="size-4" />
            </button>
        </div>

        @if(old('_dialog') === $id && $errors->any())
            <div role="alert" class="mt-4 rounded-tarjeta border border-salud-rojo bg-salud-rojo-fondo px-4 py-3 text-sm text-salud-rojo">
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
