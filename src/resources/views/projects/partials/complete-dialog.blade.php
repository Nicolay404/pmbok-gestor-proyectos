{{-- Completar un entregable con evidencia (FR-010). Variables: $project, $item. --}}
@php
    $dialogId = 'dlg-complete-'.$item['id'];
    $mandatory = ($item['mandatory'] ?? false) === true;
    $field = 'mt-1.5 block min-h-12 w-full rounded-xl border border-texto-secundario bg-superficie px-3.5 py-2 text-base text-texto';
    $own = old('_dialog') === $dialogId;
@endphp

<x-dialog :id="$dialogId" :title="'Completar: '.$item['name']">
    <form method="POST" action="{{ route('deliverables.complete', [$project, $item['id']]) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
        @csrf
        <input type="hidden" name="_dialog" value="{{ $dialogId }}">

        <fieldset>
            <legend class="text-sm font-semibold">
                Evidencia {{ $mandatory ? '(obligatoria)' : '(opcional)' }}
            </legend>
            <div class="mt-2 flex flex-wrap gap-4">
                <label class="inline-flex min-h-11 items-center gap-2">
                    <input type="radio" name="evidence_type" value="link" autofocus @checked(! $own || old('evidence_type', 'link') === 'link')>
                    <span>Enlace al documento</span>
                </label>
                <label class="inline-flex min-h-11 items-center gap-2">
                    <input type="radio" name="evidence_type" value="file" @checked($own && old('evidence_type') === 'file')>
                    <span>Archivo</span>
                </label>
                @unless($mandatory)
                    <label class="inline-flex min-h-11 items-center gap-2">
                        <input type="radio" name="evidence_type" value="">
                        <span>Sin evidencia</span>
                    </label>
                @endunless
            </div>
        </fieldset>

        <div>
            <label for="{{ $dialogId }}-url" class="block text-sm font-semibold">Enlace</label>
            <input id="{{ $dialogId }}-url" name="evidence_url" type="url" inputmode="url" placeholder="https://"
                   value="{{ $own ? old('evidence_url') : '' }}" class="{{ $field }}">
        </div>

        <div>
            <label for="{{ $dialogId }}-file" class="block text-sm font-semibold">Archivo</label>
            <input id="{{ $dialogId }}-file" name="evidence_file" type="file" accept=".pdf,.png,.jpg,.jpeg,.docx,.xlsx"
                   aria-describedby="{{ $dialogId }}-file-ayuda" class="{{ $field }}">
            <p id="{{ $dialogId }}-file-ayuda" class="mt-1 text-xs text-texto-secundario">PDF, PNG, JPG, DOCX o XLSX de hasta 10 MB.</p>
        </div>

        <div>
            <label for="{{ $dialogId }}-comment" class="block text-sm font-semibold">Comentario (opcional)</label>
            <textarea id="{{ $dialogId }}-comment" name="comment" rows="2" maxlength="1000" class="{{ $field }}">{{ $own ? old('comment') : '' }}</textarea>
        </div>

        <div class="flex flex-wrap justify-end gap-3 pt-2">
            <button type="button" data-close-dialog="{{ $dialogId }}"
                    class="inline-flex min-h-11 items-center rounded-full border border-texto-secundario bg-superficie px-5 text-sm font-medium text-texto hover:bg-fondo">
                Cancelar
            </button>
            <button type="submit" class="inline-flex min-h-11 items-center rounded-full bg-primario px-5 text-sm font-semibold text-white hover:bg-primario-hover">
                Guardar como completo
            </button>
        </div>
    </form>
</x-dialog>
