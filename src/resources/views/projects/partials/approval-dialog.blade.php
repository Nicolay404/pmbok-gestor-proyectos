{{-- Registrar la aprobación del paso de fase (FR-011, ADR-002 D1). La persona que aprueba es un interesado activo (spec 004, FR-017). Variables: $project, $activeStakeholders. --}}
@php
    $dialogId = 'dlg-approval';
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $own = old('_dialog') === $dialogId;
    $next = $project->current_phase->next();
@endphp

<x-dialog :id="$dialogId" :title="'Registrar aprobación de '.$project->current_phase->label()">
    <p class="mt-2 text-sm text-texto-secundario">
        Registra la decisión de la persona que aprueba (sponsor u otro interesado).
        @if($next)
            Si es favorable, el proyecto pasa a <strong class="text-texto">{{ $next->label() }}</strong>.
        @else
            Si es favorable, el proyecto queda <strong class="text-texto">Cerrado</strong> y en solo lectura.
        @endif
    </p>

    <form method="POST" action="{{ route('phases.approve', $project) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
        @csrf
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">
        <input type="hidden" name="version" value="{{ $project->version }}">

        <fieldset>
            <legend class="text-sm font-semibold">Decisión</legend>
            <div class="mt-2 flex flex-wrap gap-4">
                <label class="inline-flex min-h-11 items-center gap-2">
                    <input type="radio" name="decision" value="approved" required autofocus @checked(! $own || old('decision', 'approved') === 'approved')>
                    <span>Aprobada</span>
                </label>
                <label class="inline-flex min-h-11 items-center gap-2">
                    <input type="radio" name="decision" value="rejected" @checked($own && old('decision') === 'rejected')>
                    <span>Rechazada</span>
                </label>
            </div>
        </fieldset>

        <div>
            <label for="stakeholder_id" class="block text-sm font-semibold">Persona que aprueba</label>
            @if($activeStakeholders->isEmpty())
                <p class="mt-1.5 rounded-tarjeta border border-salud-ambar bg-salud-ambar-fondo p-3 text-sm text-salud-ambar">
                    No hay interesados activos en el proyecto.
                    <a href="{{ route('stakeholders.index', $project) }}" class="font-semibold underline">Registra al sponsor</a> para poder elegirlo.
                </p>
            @else
                <select id="stakeholder_id" name="stakeholder_id" required aria-describedby="stakeholder_id-ayuda" class="{{ $field }}">
                    <option value="">Elige un interesado</option>
                    @foreach ($activeStakeholders as $stakeholder)
                        <option value="{{ $stakeholder->getKey() }}" @selected($own && old('stakeholder_id') === (string) $stakeholder->getKey())>{{ $stakeholder->name }} ({{ $stakeholder->role }})</option>
                    @endforeach
                </select>
                <p id="stakeholder_id-ayuda" class="mt-1 text-xs text-texto-secundario">Se guarda su nombre y rol de hoy, aunque luego se editen en el registro.</p>
            @endif
        </div>

        <div>
            <label for="approved_on" class="block text-sm font-semibold">Fecha de la decisión</label>
            <input id="approved_on" name="approved_on" type="date" required max="{{ now()->toDateString() }}"
                   value="{{ $own ? old('approved_on') : now()->toDateString() }}" class="{{ $field }}">
        </div>

        <div>
            <label for="approval_comment" class="block text-sm font-semibold">Comentario</label>
            <textarea id="approval_comment" name="comment" rows="3" required maxlength="2000" class="{{ $field }}">{{ $own ? old('comment') : '' }}</textarea>
        </div>

        <div>
            <label for="attachment" class="block text-sm font-semibold">Adjunto (opcional)</label>
            <input id="attachment" name="attachment" type="file" accept=".pdf,.png,.jpg,.jpeg,.docx,.xlsx"
                   aria-describedby="attachment-ayuda" class="{{ $field }}">
            <p id="attachment-ayuda" class="mt-1 text-xs text-texto-secundario">Acta firmada o correo. PDF, PNG, JPG, DOCX o XLSX de hasta 5 MB.</p>
        </div>

        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $dialogId }}"
                    class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo">
                Cancelar
            </button>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">
                Guardar decisión
            </button>
        </div>
    </form>
</x-dialog>
