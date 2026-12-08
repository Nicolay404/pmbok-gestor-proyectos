{{-- Alta o corrección de un registro de trabajo; la corrección incluye la eliminación (FR-008). Variables: $project, $mode, $log, $task, $dialogId, $open, $members. --}}
@php
    use App\Data\CharterData;

    $own = old('_dialog') === $dialogId;
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $cancel = 'inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo';
    $action = $mode === 'edit' ? route('worklogs.update', [$project, $log]) : route('worklogs.store', [$project, $task]);
    $workedOn = $own ? old('worked_on') : ($log?->worked_on->toDateString() ?? now()->toDateString());
    $memberId = $own ? old('member_id') : ($log?->member['id'] ?? '');
    $hoursValue = $own ? old('hours') : ($log !== null ? rtrim(rtrim(number_format($log->hours, 2, ',', ''), '0'), ',') : '');
    $amountValue = $own ? old('amount') : ($log !== null ? CharterData::budgetInput($log->amount_cents) : '');
    $noteValue = $own ? old('note') : ($log?->note ?? '');
@endphp

<x-dialog :id="$dialogId" :title="$mode === 'edit' ? 'Corregir registro de «'.($task?->name ?? 'tarea eliminada').'»' : 'Registrar trabajo en «'.$task->name.'»'" :open="$open">
    <form method="POST" action="{{ $action }}" class="mt-4 space-y-4">
        @csrf
        @if($mode === 'edit') @method('PUT') @endif
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="{{ $dialogId }}_date" class="block text-sm font-semibold">Fecha del trabajo</label>
                <input id="{{ $dialogId }}_date" name="worked_on" type="date" required max="{{ now()->toDateString() }}" value="{{ $workedOn }}" class="{{ $field }}"
                       @if($own && $errors->has('worked_on')) aria-invalid="true" aria-describedby="{{ $dialogId }}_date_error" @endif>
                @if($own) @error('worked_on') <p id="{{ $dialogId }}_date_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
            <div>
                <label for="{{ $dialogId }}_member" class="block text-sm font-semibold">Miembro</label>
                <select id="{{ $dialogId }}_member" name="member_id" required class="{{ $field }}"
                        @if($own && $errors->has('member_id')) aria-invalid="true" aria-describedby="{{ $dialogId }}_member_error" @endif>
                    <option value="">Elige un miembro del equipo</option>
                    @foreach ($members as $member)
                        <option value="{{ $member->getKey() }}" @selected((string) $member->getKey() === (string) $memberId)>{{ $member->name }}@if($member->hasLeft()) (dado de baja)@endif</option>
                    @endforeach
                </select>
                @if($own) @error('member_id') <p id="{{ $dialogId }}_member_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="{{ $dialogId }}_hours" class="block text-sm font-semibold">Horas (0 a {{ config('execution.max_hours') }}, de 0,25 en 0,25)</label>
                <input id="{{ $dialogId }}_hours" name="hours" type="text" inputmode="decimal" value="{{ $hoursValue }}" class="{{ $field }}"
                       @if($own && $errors->has('hours')) aria-invalid="true" aria-describedby="{{ $dialogId }}_hours_error" @endif>
                @if($own) @error('hours') <p id="{{ $dialogId }}_hours_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
            <div>
                <label for="{{ $dialogId }}_amount" class="block text-sm font-semibold">Monto en US$ (hasta 2 decimales)</label>
                <input id="{{ $dialogId }}_amount" name="amount" type="text" inputmode="decimal" value="{{ $amountValue }}" class="{{ $field }}"
                       @if($own && $errors->has('amount')) aria-invalid="true" aria-describedby="{{ $dialogId }}_amount_error" @endif>
                @if($own) @error('amount') <p id="{{ $dialogId }}_amount_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
        </div>
        <div>
            <label for="{{ $dialogId }}_note" class="block text-sm font-semibold">Nota (opcional)</label>
            <textarea id="{{ $dialogId }}_note" name="note" rows="2" maxlength="500" class="{{ $field }}"
                      @if($own && $errors->has('note')) aria-invalid="true" aria-describedby="{{ $dialogId }}_note_error" @endif>{{ $noteValue }}</textarea>
            @if($own) @error('note') <p id="{{ $dialogId }}_note_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>

        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $dialogId }}" class="{{ $cancel }}">Cancelar</button>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">{{ $mode === 'edit' ? 'Guardar cambios' : 'Guardar registro' }}</button>
        </div>
    </form>

    @if($mode === 'edit')
        <form method="POST" action="{{ route('worklogs.destroy', [$project, $log]) }}" class="mt-6 space-y-3 border-t border-borde pt-4">
            @csrf
            @method('DELETE')
            <p class="text-sm font-semibold text-texto">Eliminar el registro</p>
            <p class="text-sm text-texto-secundario">Las horas y el costo real de la tarea se recalculan sin este registro.</p>
            <div class="flex justify-end">
                <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-salud-rojo px-5 text-sm font-semibold text-white hover:opacity-90">Eliminar definitivamente</button>
            </div>
        </form>
    @endif
</x-dialog>
