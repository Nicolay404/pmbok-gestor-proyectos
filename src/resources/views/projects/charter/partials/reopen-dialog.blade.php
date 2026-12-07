{{-- Reapertura del acta aprobada con motivo y confirmación (FR-014). Variables: $project, $charter. --}}
@php
    $dialogId = 'dlg-charter-reopen';
    $own = old('_dialog') === $dialogId;
@endphp

<x-dialog :id="$dialogId" title="¿Reabrir el acta?">
    <p class="mt-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-3 text-sm text-salud-ambar">
        El acta vuelve a borrador y los entregables "Acta de constitución" y "Aprobación del sponsor" vuelven a pendiente.
        La aprobación anterior se conserva en el historial.
    </p>
    <form method="POST" action="{{ route('charter.reopen', $project) }}" class="mt-4 space-y-4">
        @csrf
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">
        <input type="hidden" name="version" value="{{ $charter->version }}">
        <div>
            <label for="charter_reopen_comment" class="block text-sm font-semibold">Motivo</label>
            <textarea id="charter_reopen_comment" name="comment" rows="3" required maxlength="2000"
                      class="mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto">{{ $own ? old('comment') : '' }}</textarea>
        </div>
        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $dialogId }}"
                    class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo">
                Cancelar
            </button>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">
                Reabrir el acta
            </button>
        </div>
    </form>
</x-dialog>
