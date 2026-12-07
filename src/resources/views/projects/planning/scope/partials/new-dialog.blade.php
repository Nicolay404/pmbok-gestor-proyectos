{{-- Alta de un elemento de la EDT o del backlog. Variables: $project, $version, $kind ('wbs' o 'backlog'), $outline. --}}
@php
    $dialogId = 'dlg-scope-new-'.$kind;
    $own = old('_dialog') === $dialogId;
@endphp

<x-dialog :id="$dialogId" :title="$kind === 'wbs' ? 'Añadir elemento a la EDT' : 'Añadir elemento al backlog'">
    <form method="POST" action="{{ route('scope.items.store', $project) }}" class="mt-4 space-y-4">
        @csrf
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">
        <input type="hidden" name="version" value="{{ $version }}">
        <input type="hidden" name="kind" value="{{ $kind }}">

        @include('projects.planning.scope.partials.fields', ['prefix' => 'new_'.$kind, 'own' => $own, 'kind' => $kind, 'item' => null, 'parents' => $kind === 'wbs' ? $outline : null])

        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $dialogId }}" class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo">Cancelar</button>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">Añadir</button>
        </div>
    </form>
</x-dialog>
