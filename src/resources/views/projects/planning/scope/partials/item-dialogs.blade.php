{{-- Edición, movimiento y eliminación de un elemento de alcance. Variables: $project, $version, $item, $code, $outline. --}}
@php
    $id = $item['id'];
    $kind = $item['kind'];
    $editId = 'dlg-scope-edit-'.$id;
    $deleteId = 'dlg-scope-delete-'.$id;
    $own = old('_dialog') === $editId;
    $excluded = array_merge([$id], \App\Services\Planning\ScopeTree::descendantIds($plan->scope_items, $id));
    $targets = array_values(array_filter($outline, fn (array $row): bool => ! in_array($row['id'], $excluded, true)));
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $button = 'inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover';
    $cancel = 'inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo';
@endphp

<x-dialog :id="$editId" :title="'Editar '.($code ? $code.' ' : '').$item['name']">
    <form method="POST" action="{{ route('scope.items.update', [$project, $id]) }}" class="mt-4 space-y-4">
        @csrf
        @method('PUT')
        <input type="hidden" name="_dialog" value="{{ $editId }}">
        <input type="hidden" name="version" value="{{ $version }}">

        @include('projects.planning.scope.partials.fields', ['prefix' => 'edit_'.$id, 'own' => $own, 'kind' => $kind, 'item' => $item, 'parents' => null])

        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $editId }}" class="{{ $cancel }}">Cancelar</button>
            <button type="submit" class="{{ $button }}">Guardar cambios</button>
        </div>
    </form>

    @if($kind === 'wbs')
        <form method="POST" action="{{ route('scope.items.move', [$project, $id]) }}" class="mt-6 space-y-3 border-t border-borde pt-4">
            @csrf
            <input type="hidden" name="version" value="{{ $version }}">
            <label for="move_{{ $id }}" class="block text-sm font-semibold">Mover a</label>
            <select id="move_{{ $id }}" name="parent_id" class="{{ $field }}">
                <option value="root" @selected(($item['parent_id'] ?? null) === null)>Raíz de la EDT</option>
                @foreach ($targets as $target)
                    <option value="{{ $target['id'] }}" @selected(($item['parent_id'] ?? null) === $target['id'])>{{ $target['code'] }} {{ $target['item']['name'] }}</option>
                @endforeach
            </select>
            <div class="flex justify-end">
                <button type="submit" class="{{ $cancel }}">Mover</button>
            </div>
        </form>
    @endif
</x-dialog>

<x-dialog :id="$deleteId" :title="'¿Eliminar '.$item['name'].'?'">
    <p class="mt-2 text-sm text-texto-secundario">
        Se quita del alcance. No se puede eliminar un elemento con hijos ni uno que usen actividades del cronograma.
    </p>
    <form method="POST" action="{{ route('scope.items.destroy', [$project, $id]) }}" class="mt-4 flex flex-wrap justify-end gap-3">
        @csrf
        @method('DELETE')
        <input type="hidden" name="version" value="{{ $version }}">
        <button type="button" data-close-dialog="{{ $deleteId }}" class="{{ $cancel }}">Cancelar</button>
        <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-salud-rojo px-5 text-sm font-semibold text-white hover:opacity-90">Eliminar</button>
    </form>
</x-dialog>
