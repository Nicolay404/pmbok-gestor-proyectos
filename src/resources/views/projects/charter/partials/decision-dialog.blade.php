{{-- Decisión del sponsor sobre el acta (FR-011). Variables: $project, $charter, $sponsor, $missing. --}}
@php
    $dialogId = 'dlg-charter-decision';
    $own = old('_dialog') === $dialogId;
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
@endphp

<x-dialog :id="$dialogId" title="Registrar decisión del sponsor">
    @if($missing !== [])
        <p class="mt-3 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-3 text-sm text-salud-ambar">
            Completa el acta antes de registrar la decisión. Falta: {{ implode(', ', $missing) }}.
        </p>
    @else
        <p class="mt-2 text-sm text-texto-secundario">
            Sponsor: <strong class="text-texto">{{ $sponsor?->name }}</strong> ({{ $sponsor?->role }}).
            Si aprueba, se completan los entregables "Acta de constitución" y "Aprobación del sponsor".
        </p>
        <form method="POST" action="{{ route('charter.decide', $project) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            <input type="hidden" name="_dialog" value="{{ $dialogId }}">
            <input type="hidden" name="version" value="{{ $charter->version }}">

            <fieldset>
                <legend class="text-sm font-semibold">Decisión</legend>
                <div class="mt-2 flex flex-wrap gap-4">
                    <label class="inline-flex min-h-11 items-center gap-2 text-sm">
                        <input type="radio" name="decision" value="approved" required @checked(! $own || old('decision') === 'approved')>
                        <span>Aprobada</span>
                    </label>
                    <label class="inline-flex min-h-11 items-center gap-2 text-sm">
                        <input type="radio" name="decision" value="rejected" @checked($own && old('decision') === 'rejected')>
                        <span>Rechazada</span>
                    </label>
                </div>
            </fieldset>

            <div>
                <label for="charter_decided_on" class="block text-sm font-semibold">Fecha de la decisión</label>
                <input id="charter_decided_on" name="decided_on" type="date" required max="{{ now()->toDateString() }}"
                       value="{{ $own ? old('decided_on') : now()->toDateString() }}" class="{{ $field }}">
            </div>

            <div>
                <label for="charter_decision_comment" class="block text-sm font-semibold">Comentario</label>
                <textarea id="charter_decision_comment" name="comment" rows="3" required maxlength="2000" class="{{ $field }}">{{ $own ? old('comment') : '' }}</textarea>
            </div>

            <div>
                <label for="charter_attachment" class="block text-sm font-semibold">Adjunto (opcional)</label>
                <p id="charter_attachment_hint" class="text-xs text-texto-secundario">PDF, PNG, JPG, DOCX o XLSX de hasta 5 MB, por ejemplo el acta firmada.</p>
                <input id="charter_attachment" name="attachment" type="file" accept=".pdf,.png,.jpg,.jpeg,.docx,.xlsx"
                       aria-describedby="charter_attachment_hint" class="mt-1.5 block w-full text-sm">
            </div>

            <div class="flex flex-wrap justify-end gap-3 pt-2">
                <button type="button" data-close-dialog="{{ $dialogId }}"
                        class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo">
                    Cancelar
                </button>
                <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">
                    Registrar decisión
                </button>
            </div>
        </form>
    @endif
</x-dialog>
