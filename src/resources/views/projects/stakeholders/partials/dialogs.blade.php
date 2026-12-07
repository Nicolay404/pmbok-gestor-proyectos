{{-- Diálogos del registro de interesados: alta, edición, desactivación y confirmación de eliminación. Variables: $project, $stakeholders. --}}
@php
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $cancel = 'inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo';
    $submit = 'inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover';
    $danger = 'inline-flex min-h-11 items-center rounded-full bg-salud-rojo px-5 text-sm font-semibold text-white hover:opacity-90';
@endphp

@can('create', [\App\Models\Stakeholder::class, $project])
    <x-dialog id="dlg-stakeholder-new" title="Registrar interesado">
        <form method="POST" action="{{ route('stakeholders.store', $project) }}" class="mt-4 space-y-4">
            @csrf
            <input type="hidden" name="_dialog" value="dlg-stakeholder-new">
            @include('projects.stakeholders.partials.fields', ['prefix' => 'new', 'own' => old('_dialog') === 'dlg-stakeholder-new', 'stakeholder' => null])
            <div class="flex flex-wrap justify-end gap-3 pt-2">
                <button type="button" data-close-dialog="dlg-stakeholder-new" class="{{ $cancel }}">Cancelar</button>
                <button type="submit" class="{{ $submit }}">Registrar interesado</button>
            </div>
        </form>
    </x-dialog>
@endcan

@foreach ($stakeholders as $stakeholder)
    @can('update', $stakeholder)
        @php
            $key = (string) $stakeholder->getKey();
            $editId = 'dlg-stakeholder-edit-'.$key;
            $deactivateId = 'dlg-stakeholder-deactivate-'.$key;
            $deleteId = 'dlg-stakeholder-delete-'.$key;
        @endphp

        <x-dialog :id="$editId" :title="'Editar a '.$stakeholder->name">
            <form method="POST" action="{{ route('stakeholders.update', [$project, $stakeholder]) }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_dialog" value="{{ $editId }}">
                @include('projects.stakeholders.partials.fields', ['prefix' => 'edit_'.$key, 'own' => old('_dialog') === $editId, 'stakeholder' => $stakeholder])
                <div class="flex flex-wrap justify-end gap-3 pt-2">
                    <button type="button" data-close-dialog="{{ $editId }}" class="{{ $cancel }}">Cancelar</button>
                    <button type="submit" class="{{ $submit }}">Guardar cambios</button>
                </div>
            </form>
        </x-dialog>

        @if($stakeholder->isActive())
            @php($ownDeactivate = old('_dialog') === $deactivateId)
            <x-dialog :id="$deactivateId" :title="'Desactivar a '.$stakeholder->name">
                <p class="mt-2 text-sm text-texto-secundario">Deja de aparecer en la matriz y en los selectores, pero se conserva en el historial del proyecto.</p>
                <form method="POST" action="{{ route('stakeholders.deactivate', [$project, $stakeholder]) }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="_dialog" value="{{ $deactivateId }}">
                    <div>
                        <label for="deactivated_on_{{ $key }}" class="block text-sm font-semibold">Desde</label>
                        <input id="deactivated_on_{{ $key }}" name="deactivated_on" type="date" required max="{{ now()->toDateString() }}"
                               value="{{ $ownDeactivate ? old('deactivated_on') : now()->toDateString() }}" class="{{ $field }}">
                        @if($ownDeactivate) @error('deactivated_on') <p class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
                    </div>
                    <div>
                        <label for="deactivation_reason_{{ $key }}" class="block text-sm font-semibold">Motivo</label>
                        <textarea id="deactivation_reason_{{ $key }}" name="deactivation_reason" rows="2" required maxlength="500"
                                  class="{{ $field }}">{{ $ownDeactivate ? old('deactivation_reason') : '' }}</textarea>
                        @if($ownDeactivate) @error('deactivation_reason') <p class="mt-1 text-sm text-salud-rojo">{{ $message }}</p> @enderror @endif
                    </div>
                    <div class="flex flex-wrap justify-end gap-3 pt-2">
                        <button type="button" data-close-dialog="{{ $deactivateId }}" class="{{ $cancel }}">Cancelar</button>
                        <button type="submit" class="{{ $submit }}">Desactivar</button>
                    </div>
                </form>
            </x-dialog>
        @endif

        @unless($stakeholder->used)
            <x-dialog :id="$deleteId" :title="'¿Eliminar a '.$stakeholder->name.'?'">
                <p class="mt-2 text-sm text-texto-secundario">Se borra del registro de forma definitiva. Solo es posible porque todavía no participó en ninguna decisión.</p>
                <form method="POST" action="{{ route('stakeholders.destroy', [$project, $stakeholder]) }}" class="mt-4 flex flex-wrap justify-end gap-3">
                    @csrf
                    @method('DELETE')
                    <button type="button" data-close-dialog="{{ $deleteId }}" class="{{ $cancel }}">Cancelar</button>
                    <button type="submit" class="{{ $danger }}">Eliminar</button>
                </form>
            </x-dialog>
        @endunless
    @endcan
@endforeach
