{{-- Pausar, reactivar o cancelar el proyecto (FR-019). Variables: $project, $statuses. --}}
@php
    $dialogId = 'dlg-status';
    $own = old('_dialog') === $dialogId;
    $targets = array_filter(
        [\App\Enums\ProjectStatus::Active, \App\Enums\ProjectStatus::Paused, \App\Enums\ProjectStatus::Cancelled],
        fn ($target) => $project->status->canChangeTo($target),
    );
@endphp

<x-dialog :id="$dialogId" title="Cambiar estado del proyecto">
    <p class="mt-2 text-sm text-texto-secundario">
        En pausa bloquea el trabajo del gerente hasta que reactives el proyecto. Cancelado es definitivo.
    </p>

    <form method="POST" action="{{ route('projects.status', $project) }}" class="mt-4 space-y-4">
        @csrf
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">
        <input type="hidden" name="version" value="{{ $project->version }}">

        <fieldset>
            <legend class="text-sm font-semibold">Nuevo estado</legend>
            <div class="mt-2 flex flex-wrap gap-4">
                @foreach ($targets as $index => $target)
                    <label class="inline-flex min-h-11 items-center gap-2">
                        <input type="radio" name="status" value="{{ $target->value }}" required
                               @checked($own ? old('status') === $target->value : $loop->first)>
                        <span>{{ $statuses[$target->value]->label }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div>
            <label for="status_reason" class="block text-sm font-semibold">Motivo</label>
            <textarea id="status_reason" name="reason" autofocus rows="3" required minlength="5" maxlength="1000"
                      class="mt-1.5 block w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto">{{ $own ? old('reason') : '' }}</textarea>
        </div>

        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $dialogId }}"
                    class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo">
                Cancelar
            </button>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">
                Guardar estado
            </button>
        </div>
    </form>
</x-dialog>
