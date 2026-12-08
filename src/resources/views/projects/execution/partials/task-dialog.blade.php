{{-- Alta o edición de una tarea; la edición incluye el estado, el avance y la eliminación (FR-001). Variables: $project, $mode, $task, $dialogId, $open, $members, $activityOptions, $backlogOptions, $prefill, $columnLabels. --}}
@php
    $own = old('_dialog') === $dialogId;
    $prefilled = $mode === 'new' && ! $own ? ($prefill ?? []) : [];
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $value = fn (string $name, $fallback = '') => $own ? old($name) : ($prefilled[$name] ?? $task?->{$name} ?? $fallback);
    $date = fn (string $name) => $own ? old($name) : ($prefilled[$name] ?? $task?->{$name}?->toDateString() ?? now()->toDateString());
    $action = $mode === 'edit' ? route('tasks.update', [$project, $task]) : route('tasks.store', $project);
    $cancel = 'inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo';
    $currentAssignee = $own ? old('assignee_id') : ($task?->assignee['id'] ?? '');
    $knownAssignee = $members->contains(fn ($member) => (string) $member->getKey() === (string) $currentAssignee);
@endphp

<x-dialog :id="$dialogId" :title="$mode === 'edit' ? 'Editar «'.$task->name.'»' : 'Nueva tarea'" :open="$open">
    <form method="POST" action="{{ $action }}" class="mt-4 space-y-4">
        @csrf
        @if($mode === 'edit') @method('PUT') @endif
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">

        <div>
            <label for="{{ $dialogId }}_name" class="block text-sm font-semibold">Nombre</label>
            <input id="{{ $dialogId }}_name" name="name" type="text" required maxlength="120" value="{{ $value('name') }}" class="{{ $field }}"
                   @if($own && $errors->has('name')) aria-invalid="true" aria-describedby="{{ $dialogId }}_name_error" @endif>
            @if($own) @error('name') <p id="{{ $dialogId }}_name_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>
        <div>
            <label for="{{ $dialogId }}_description" class="block text-sm font-semibold">Descripción (opcional)</label>
            <textarea id="{{ $dialogId }}_description" name="description" rows="2" maxlength="1000" class="{{ $field }}"
                      @if($own && $errors->has('description')) aria-invalid="true" aria-describedby="{{ $dialogId }}_description_error" @endif>{{ $value('description') }}</textarea>
            @if($own) @error('description') <p id="{{ $dialogId }}_description_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>
        <div>
            <label for="{{ $dialogId }}_assignee" class="block text-sm font-semibold">Responsable</label>
            <select id="{{ $dialogId }}_assignee" name="assignee_id" required class="{{ $field }}"
                    @if($own && $errors->has('assignee_id')) aria-invalid="true" aria-describedby="{{ $dialogId }}_assignee_error" @endif>
                <option value="">Elige un miembro del equipo</option>
                @if($task !== null && ! $knownAssignee && ! $own)
                    <option value="{{ $task->assignee['id'] ?? '' }}" selected>{{ $task->assignee['name'] ?? '' }} (sin responsable activo)</option>
                @endif
                @foreach ($members as $member)
                    <option value="{{ $member->getKey() }}" @selected((string) $member->getKey() === (string) $currentAssignee)>{{ $member->name }}, {{ $member->role }}</option>
                @endforeach
            </select>
            @if($own) @error('assignee_id') <p id="{{ $dialogId }}_assignee_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            @if($members->isEmpty())
                <p class="mt-1 text-sm text-texto-secundario">No hay miembros activos: regístralos en Planificación, Equipo.</p>
            @endif
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="{{ $dialogId }}_start" class="block text-sm font-semibold">Inicio previsto</label>
                <input id="{{ $dialogId }}_start" name="planned_start" type="date" required value="{{ $date('planned_start') }}" class="{{ $field }}"
                       @if($own && $errors->has('planned_start')) aria-invalid="true" aria-describedby="{{ $dialogId }}_start_error" @endif>
                @if($own) @error('planned_start') <p id="{{ $dialogId }}_start_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
            <div>
                <label for="{{ $dialogId }}_end" class="block text-sm font-semibold">Fin previsto</label>
                <input id="{{ $dialogId }}_end" name="planned_end" type="date" required value="{{ $date('planned_end') }}" class="{{ $field }}"
                       @if($own && $errors->has('planned_end')) aria-invalid="true" aria-describedby="{{ $dialogId }}_end_error" @endif>
                @if($own) @error('planned_end') <p id="{{ $dialogId }}_end_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="{{ $dialogId }}_activity" class="block text-sm font-semibold">Actividad del cronograma (opcional)</label>
                <select id="{{ $dialogId }}_activity" name="activity_id" class="{{ $field }}"
                        @if($own && $errors->has('activity_id')) aria-invalid="true" aria-describedby="{{ $dialogId }}_activity_error" @endif>
                    <option value="">Sin actividad</option>
                    @foreach ($activityOptions as $option)
                        <option value="{{ $option['id'] }}" @selected((string) $value('activity_id') === (string) $option['id'])>{{ $option['name'] }}</option>
                    @endforeach
                </select>
                @if($own) @error('activity_id') <p id="{{ $dialogId }}_activity_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
            <div>
                <label for="{{ $dialogId }}_backlog" class="block text-sm font-semibold">Elemento del backlog (opcional)</label>
                <select id="{{ $dialogId }}_backlog" name="backlog_item_id" class="{{ $field }}"
                        @if($own && $errors->has('backlog_item_id')) aria-invalid="true" aria-describedby="{{ $dialogId }}_backlog_error" @endif>
                    <option value="">Sin elemento del backlog</option>
                    @foreach ($backlogOptions as $option)
                        <option value="{{ $option['id'] }}" @selected((string) $value('backlog_item_id') === (string) $option['id'])>{{ $option['name'] }}</option>
                    @endforeach
                </select>
                @if($own) @error('backlog_item_id') <p id="{{ $dialogId }}_backlog_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
        </div>

        @if($mode === 'edit')
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="{{ $dialogId }}_status" class="block text-sm font-semibold">Estado</label>
                    <select id="{{ $dialogId }}_status" name="status" class="{{ $field }}">
                        @foreach ($columnLabels as $statusValue => $label)
                            <option value="{{ $statusValue }}" @selected((string) ($own ? old('status') : $task->status->value) === $statusValue)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="{{ $dialogId }}_progress" class="block text-sm font-semibold">Avance (%)</label>
                    <input id="{{ $dialogId }}_progress" name="progress" type="number" min="0" max="100" value="{{ $own ? old('progress') : $task->progress }}" class="{{ $field }}"
                           @if($own && $errors->has('progress')) aria-invalid="true" aria-describedby="{{ $dialogId }}_progress_error" @endif>
                    @if($own) @error('progress') <p id="{{ $dialogId }}_progress_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
                </div>
            </div>
        @endif

        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $dialogId }}" class="{{ $cancel }}">Cancelar</button>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">{{ $mode === 'edit' ? 'Guardar cambios' : 'Crear tarea' }}</button>
        </div>
    </form>

    @if($mode === 'edit')
        <form method="POST" action="{{ route('tasks.destroy', [$project, $task]) }}" class="mt-6 space-y-3 border-t border-borde pt-4">
            @csrf
            @method('DELETE')
            <p class="text-sm font-semibold text-texto">Eliminar la tarea</p>
            <p class="text-sm text-texto-secundario">Solo es posible si no tiene horas ni costos registrados; si los tiene, corrígelos antes.</p>
            <div class="flex justify-end">
                <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-salud-rojo px-5 text-sm font-semibold text-white hover:opacity-90">Eliminar definitivamente</button>
            </div>
        </form>
    @endif
</x-dialog>
