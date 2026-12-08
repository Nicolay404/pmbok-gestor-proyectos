{{-- Alta o gestión de un incidente: datos, cambio de estado con resolución y eliminación (FR-011). Variables: $project, $mode, $incident, $dialogId, $open, $members, $tasks. --}}
@php
    use App\Enums\IncidentPriority;
    use App\Enums\IncidentStatus;

    $own = old('_dialog') === $dialogId;
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $cancel = 'inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo';
    $action = $mode === 'edit' ? route('incidents.update', [$project, $incident]) : route('incidents.store', $project);
    $title = $own ? old('title') : ($incident?->title ?? '');
    $description = $own ? old('description') : ($incident?->description ?? '');
    $priority = $own ? old('priority') : ($incident?->priority->value ?? IncidentPriority::Medium->value);
    $assigneeId = $own ? old('assignee_id') : ($incident?->assignee['id'] ?? '');
    $reportedOn = $own ? old('reported_on') : ($incident?->reported_on->toDateString() ?? now()->toDateString());
    $taskId = $own ? old('task_id') : ($incident?->task_id ?? '');
    $knownAssignee = $members->contains(fn ($member) => (string) $member->getKey() === (string) $assigneeId);
    $ownStatus = old('_dialog') === $dialogId.'_status';
@endphp

<x-dialog :id="$dialogId" :title="$mode === 'edit' ? 'Gestionar «'.$incident->title.'»' : 'Nuevo incidente'" :open="$open">
    <form method="POST" action="{{ $action }}" class="mt-4 space-y-4">
        @csrf
        @if($mode === 'edit') @method('PUT') @endif
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">

        <div>
            <label for="{{ $dialogId }}_title" class="block text-sm font-semibold">Título</label>
            <input id="{{ $dialogId }}_title" name="title" type="text" required maxlength="160" value="{{ $title }}" class="{{ $field }}"
                   @if($own && $errors->has('title')) aria-invalid="true" aria-describedby="{{ $dialogId }}_title_error" @endif>
            @if($own) @error('title') <p id="{{ $dialogId }}_title_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>
        <div>
            <label for="{{ $dialogId }}_description" class="block text-sm font-semibold">Descripción (opcional)</label>
            <textarea id="{{ $dialogId }}_description" name="description" rows="3" maxlength="2000" class="{{ $field }}"
                      @if($own && $errors->has('description')) aria-invalid="true" aria-describedby="{{ $dialogId }}_description_error" @endif>{{ $description }}</textarea>
            @if($own) @error('description') <p id="{{ $dialogId }}_description_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="{{ $dialogId }}_priority" class="block text-sm font-semibold">Prioridad</label>
                <select id="{{ $dialogId }}_priority" name="priority" required class="{{ $field }}"
                        @if($own && $errors->has('priority')) aria-invalid="true" aria-describedby="{{ $dialogId }}_priority_error" @endif>
                    @foreach (IncidentPriority::cases() as $case)
                        <option value="{{ $case->value }}" @selected($priority === $case->value)>{{ $case->label() }}</option>
                    @endforeach
                </select>
                @if($own) @error('priority') <p id="{{ $dialogId }}_priority_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
            <div>
                <label for="{{ $dialogId }}_reported" class="block text-sm font-semibold">Fecha de reporte</label>
                <input id="{{ $dialogId }}_reported" name="reported_on" type="date" required max="{{ now()->toDateString() }}" value="{{ $reportedOn }}" class="{{ $field }}"
                       @if($own && $errors->has('reported_on')) aria-invalid="true" aria-describedby="{{ $dialogId }}_reported_error" @endif>
                @if($own) @error('reported_on') <p id="{{ $dialogId }}_reported_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="{{ $dialogId }}_assignee" class="block text-sm font-semibold">Responsable</label>
                <select id="{{ $dialogId }}_assignee" name="assignee_id" required class="{{ $field }}"
                        @if($own && $errors->has('assignee_id')) aria-invalid="true" aria-describedby="{{ $dialogId }}_assignee_error" @endif>
                    <option value="">Elige un miembro del equipo</option>
                    @if($incident !== null && ! $knownAssignee && ! $own)
                        <option value="{{ $incident->assignee['id'] ?? '' }}" selected>{{ $incident->assignee['name'] ?? '' }} (sin responsable activo)</option>
                    @endif
                    @foreach ($members as $member)
                        <option value="{{ $member->getKey() }}" @selected((string) $member->getKey() === (string) $assigneeId)>{{ $member->name }}, {{ $member->role }}</option>
                    @endforeach
                </select>
                @if($own) @error('assignee_id') <p id="{{ $dialogId }}_assignee_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
            <div>
                <label for="{{ $dialogId }}_task" class="block text-sm font-semibold">Tarea afectada (opcional)</label>
                <select id="{{ $dialogId }}_task" name="task_id" class="{{ $field }}"
                        @if($own && $errors->has('task_id')) aria-invalid="true" aria-describedby="{{ $dialogId }}_task_error" @endif>
                    <option value="">Ninguna</option>
                    @foreach ($tasks as $task)
                        <option value="{{ $task->getKey() }}" @selected((string) $task->getKey() === (string) $taskId)>{{ $task->name }}</option>
                    @endforeach
                </select>
                @if($own) @error('task_id') <p id="{{ $dialogId }}_task_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
        </div>

        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $dialogId }}" class="{{ $cancel }}">Cancelar</button>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">{{ $mode === 'edit' ? 'Guardar cambios' : 'Registrar incidente' }}</button>
        </div>
    </form>

    @if($mode === 'edit')
        <form method="POST" action="{{ route('incidents.status', [$project, $incident]) }}" class="mt-6 space-y-4 border-t border-borde pt-4">
            @csrf
            @method('PATCH')
            <input type="hidden" name="_dialog" value="{{ $dialogId }}_status">
            <p class="text-sm font-semibold text-texto">Estado: {{ $incident->status->label() }}</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="{{ $dialogId }}_status" class="block text-sm font-semibold">Nuevo estado</label>
                    <select id="{{ $dialogId }}_status" name="status" class="{{ $field }}"
                            @if($ownStatus && $errors->has('status')) aria-invalid="true" aria-describedby="{{ $dialogId }}_status_error" @endif>
                        @foreach (IncidentStatus::cases() as $case)
                            <option value="{{ $case->value }}" @selected(($ownStatus ? old('status') : $incident->status->value) === $case->value)>{{ $case->label() }}</option>
                        @endforeach
                    </select>
                    @if($ownStatus) @error('status') <p id="{{ $dialogId }}_status_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
                </div>
            </div>
            <div>
                <label for="{{ $dialogId }}_resolution" class="block text-sm font-semibold">Resolución (obligatoria para marcarlo como resuelto)</label>
                <textarea id="{{ $dialogId }}_resolution" name="resolution" rows="2" maxlength="2000" class="{{ $field }}"
                          @if($ownStatus && $errors->has('resolution')) aria-invalid="true" aria-describedby="{{ $dialogId }}_resolution_error" @endif>{{ $ownStatus ? old('resolution') : ($incident->resolution ?? '') }}</textarea>
                @if($ownStatus) @error('resolution') <p id="{{ $dialogId }}_resolution_error" class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
            </div>
            <div class="flex justify-end">
                <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">Cambiar estado</button>
            </div>
        </form>

        <form method="POST" action="{{ route('incidents.destroy', [$project, $incident]) }}" class="mt-6 space-y-3 border-t border-borde pt-4">
            @csrf
            @method('DELETE')
            <p class="text-sm font-semibold text-texto">Eliminar el incidente</p>
            <div class="flex justify-end">
                <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-salud-rojo px-5 text-sm font-semibold text-white hover:opacity-90">Eliminar definitivamente</button>
            </div>
        </form>
    @endif
</x-dialog>
