{{-- Retroceso de fase por el Superadmin (FR-006a). Variable: $project. --}}
@php
    $dialogId = 'dlg-retreat';
    $own = old('_dialog') === $dialogId;
    $previous = $project->current_phase->previous();
@endphp

<x-dialog :id="$dialogId" :title="'Retroceder a '.$previous?->label()">
    <p class="mt-2 text-sm text-texto-secundario">
        El proyecto vuelve a <strong class="text-texto">{{ $previous?->label() }}</strong>. Las aprobaciones anteriores se conservan y el gerente podrá volver a editar los entregables de esa fase.
    </p>

    <form method="POST" action="{{ route('phases.retreat', $project) }}" class="mt-4 space-y-4">
        @csrf
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">
        <input type="hidden" name="version" value="{{ $project->version }}">

        <div>
            <label for="retreat_reason" class="block text-sm font-semibold">Motivo del retroceso</label>
            <textarea id="retreat_reason" name="reason" autofocus rows="3" required minlength="5" maxlength="2000"
                      class="mt-1.5 block w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto">{{ $own ? old('reason') : '' }}</textarea>
        </div>

        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $dialogId }}"
                    class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo">
                Cancelar
            </button>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">
                Confirmar retroceso
            </button>
        </div>
    </form>
</x-dialog>
