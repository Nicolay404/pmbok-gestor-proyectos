{{-- Decisión del cliente sobre un entregable presentado (FR-015 y FR-016). Variables: $project, $delivery, $dialogId, $open, $stakeholders. --}}
@php
    $own = old('_dialog') === $dialogId;
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $cancel = 'inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo';
    $decision = $own ? old('decision') : 'accepted';
    $stakeholderId = $own ? old('stakeholder_id') : '';
    $decidedOn = $own ? old('decided_on') : now()->toDateString();
@endphp

<x-dialog :id="$dialogId" :title="'Decisión del cliente sobre «'.$delivery['label'].'»'" :open="$open">
    <form method="POST" action="{{ route('deliveries.decide', [$project, $delivery['id']]) }}" class="mt-4 space-y-4">
        @csrf
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">

        <div>
            <label for="{{ $dialogId }}_decision" class="block text-sm font-semibold">Decisión</label>
            <select id="{{ $dialogId }}_decision" name="decision" required class="{{ $field }}"
                    @if($own && $errors->has('decision')) aria-invalid="true" aria-describedby="{{ $dialogId }}_decision_error" @endif>
                <option value="accepted" @selected($decision === 'accepted')>Aceptar el entregable</option>
                <option value="rejected" @selected($decision === 'rejected')>Rechazar el entregable</option>
            </select>
            @if($own) @error('decision') <p id="{{ $dialogId }}_decision_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="{{ $dialogId }}_stakeholder" class="block text-sm font-semibold">Interesado que decide</label>
                <select id="{{ $dialogId }}_stakeholder" name="stakeholder_id" required class="{{ $field }}"
                        @if($own && $errors->has('stakeholder_id')) aria-invalid="true" aria-describedby="{{ $dialogId }}_stakeholder_error" @endif>
                    <option value="">Elige un interesado</option>
                    @foreach ($stakeholders as $stakeholder)
                        <option value="{{ $stakeholder->getKey() }}" @selected((string) $stakeholder->getKey() === (string) $stakeholderId)>{{ $stakeholder->name }}, {{ $stakeholder->role }}</option>
                    @endforeach
                </select>
                @if($own) @error('stakeholder_id') <p id="{{ $dialogId }}_stakeholder_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
            <div>
                <label for="{{ $dialogId }}_date" class="block text-sm font-semibold">Fecha de la decisión</label>
                <input id="{{ $dialogId }}_date" name="decided_on" type="date" required max="{{ now()->toDateString() }}" value="{{ $decidedOn }}" class="{{ $field }}"
                       @if($own && $errors->has('decided_on')) aria-invalid="true" aria-describedby="{{ $dialogId }}_date_error" @endif>
                @if($own) @error('decided_on') <p id="{{ $dialogId }}_date_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
        </div>
        <div>
            <label for="{{ $dialogId }}_reason" class="block text-sm font-semibold">Motivo (obligatorio al rechazar)</label>
            <textarea id="{{ $dialogId }}_reason" name="reason" rows="3" maxlength="1000" class="{{ $field }}"
                      @if($own && $errors->has('reason')) aria-invalid="true" aria-describedby="{{ $dialogId }}_reason_error" @endif>{{ $own ? old('reason') : '' }}</textarea>
            @if($own) @error('reason') <p id="{{ $dialogId }}_reason_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            @if($stakeholders->isEmpty())
                <p class="mt-1 text-sm text-texto-secundario">No hay interesados activos: regístralos en Inicio, Interesados.</p>
            @endif
        </div>
        <p class="text-sm text-texto-secundario">Al rechazar, las tareas hechas pasan a «En curso» con 99 % de avance y conservan sus horas y costos.</p>

        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $dialogId }}" class="{{ $cancel }}">Cancelar</button>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">Registrar decisión</button>
        </div>
    </form>
</x-dialog>
