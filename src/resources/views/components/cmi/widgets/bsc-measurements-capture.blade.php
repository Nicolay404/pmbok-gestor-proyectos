@props([
    'widget',
    'bsc',
    'activeStakeholders',
    'teamMembers',
    'canRecordMeasurements' => false,
])

<section aria-labelledby="widget-{{ $widget->id }}"
         class="{{ $widget->gridSpanClasses() }} rounded-tarjeta border border-borde bg-superficie p-5">
    <div class="border-b border-borde/80 pb-3">
        <h2 id="widget-{{ $widget->id }}" class="text-base font-bold text-texto">
            {{ $widget->title }}
        </h2>
        <p class="mt-1 text-xs text-texto-secundario">
            Registros de apoyo del CMI (ADR-002 D2): evaluaciones de satisfacción del sponsor (1 a 5) y horas de capacitación del equipo.
        </p>
    </div>

    <div class="mt-4 grid gap-6 lg:grid-cols-2">
        {{-- Bloque de satisfacción del sponsor --}}
        <div class="space-y-4">
            <h3 class="text-sm font-bold text-texto">Satisfacción del sponsor</h3>

            @if ($canRecordMeasurements)
                @if ($activeStakeholders->isEmpty())
                    <div class="rounded-xl bg-fondo p-3 text-xs text-texto-secundario">
                        <p>Registra al menos un interesado activo en la fase de Inicio para capturar evaluaciones de satisfacción.</p>
                        @if (Route::has('projects.stakeholders.index'))
                            <a href="{{ route('projects.stakeholders.index', $bsc->base->project) }}"
                               class="mt-2 inline-flex min-h-11 items-center rounded-full border border-borde bg-superficie px-3.5 text-xs font-semibold text-primario no-underline hover:bg-primario-suave">
                                Ir a interesados
                            </a>
                        @endif
                    </div>
                @else
                    <form method="POST"
                          action="{{ route('projects.scorecard.satisfaction.store', $bsc->base->project) }}"
                          class="space-y-3 rounded-xl border border-borde/80 bg-fondo/50 p-4">
                        @csrf
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="sat-stakeholder" class="block text-xs font-medium text-texto">Interesado / Sponsor</label>
                                <select id="sat-stakeholder"
                                        name="stakeholder_id"
                                        required
                                        @error('stakeholder_id') aria-invalid="true" aria-describedby="sat-stakeholder-error" @enderror
                                        class="mt-1 min-h-11 w-full rounded-xl border border-borde bg-superficie px-3 py-2 text-sm text-texto">
                                    <option value="">Selecciona un interesado</option>
                                    @foreach ($activeStakeholders as $stakeholder)
                                        <option value="{{ $stakeholder->getKey() }}" @selected(old('stakeholder_id') === (string) $stakeholder->getKey())>
                                            {{ $stakeholder->name }} ({{ $stakeholder->role }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('stakeholder_id')
                                    <p id="sat-stakeholder-error" role="alert" class="mt-1 text-xs text-salud-rojo">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label for="sat-score" class="block text-xs font-medium text-texto">Nota (1 a 5)</label>
                                    <select id="sat-score"
                                            name="score"
                                            required
                                            @error('score') aria-invalid="true" aria-describedby="sat-score-error" @enderror
                                            class="mt-1 min-h-11 w-full rounded-xl border border-borde bg-superficie px-3 py-2 font-mono text-sm text-texto">
                                        @for ($s = 5; $s >= 1; $s--)
                                            <option value="{{ $s }}" @selected((int) old('score', 5) === $s)>{{ $s }}</option>
                                        @endfor
                                    </select>
                                    @error('score')
                                        <p id="sat-score-error" role="alert" class="mt-1 text-xs text-salud-rojo">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="sat-date" class="block text-xs font-medium text-texto">Fecha</label>
                                    <input id="sat-date"
                                           name="evaluated_on"
                                           type="date"
                                           max="{{ now()->toDateString() }}"
                                           value="{{ old('evaluated_on', now()->toDateString()) }}"
                                           required
                                           @error('evaluated_on') aria-invalid="true" aria-describedby="sat-date-error" @enderror
                                           class="mt-1 min-h-11 w-full rounded-xl border border-borde bg-superficie px-3 py-2 text-sm text-texto">
                                    @error('evaluated_on')
                                        <p id="sat-date-error" role="alert" class="mt-1 text-xs text-salud-rojo">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="sat-context" class="block text-xs font-medium text-texto">Hito o entregable evaluado</label>
                            <input id="sat-context"
                                   name="context"
                                   type="text"
                                   maxlength="160"
                                   required
                                   value="{{ old('context') }}"
                                   placeholder="Ej. Aprobación de entregable módulo reportes"
                                   @error('context') aria-invalid="true" aria-describedby="sat-context-error" @enderror
                                   class="mt-1 min-h-11 w-full rounded-xl border border-borde bg-superficie px-3 py-2 text-sm text-texto">
                            @error('context')
                                <p id="sat-context-error" role="alert" class="mt-1 text-xs text-salud-rojo">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="sat-comment" class="block text-xs font-medium text-texto">Comentario (opcional)</label>
                            <textarea id="sat-comment"
                                      name="comment"
                                      rows="2"
                                      maxlength="1000"
                                      @error('comment') aria-invalid="true" aria-describedby="sat-comment-error" @enderror
                                      class="mt-1 w-full rounded-xl border border-borde bg-superficie px-3 py-2 text-sm text-texto">{{ old('comment') }}</textarea>
                            @error('comment')
                                <p id="sat-comment-error" role="alert" class="mt-1 text-xs text-salud-rojo">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-4 py-2 text-sm font-semibold text-white transition hover:bg-primario-hover">
                            <x-icon name="plus" size="size-4" />
                            <span>Registrar evaluación</span>
                        </button>
                    </form>
                @endif
            @endif

            @if ($bsc->satisfactionRecords->isEmpty())
                <p class="text-xs text-texto-secundario">Sin evaluaciones de satisfacción registradas en el período.</p>
            @else
                <ul class="space-y-2">
                    @foreach ($bsc->satisfactionRecords as $record)
                        <li class="flex items-start justify-between gap-3 rounded-xl border border-borde/70 bg-fondo/40 px-3.5 py-2.5 text-xs">
                            <div>
                                <p class="font-semibold text-texto">
                                    {{ $record->stakeholder_name }}
                                    <span class="ml-1.5 rounded-full bg-primario-suave px-2 py-0.5 font-mono text-primario">{{ $record->score }}/5</span>
                                </p>
                                <p class="mt-0.5 text-texto-secundario">{{ $record->context }} · {{ $record->evaluated_on->format('d/m/Y') }}</p>
                                @if ($record->comment)
                                    <p class="mt-1 text-texto">{{ $record->comment }}</p>
                                @endif
                            </div>
                            @if ($canRecordMeasurements)
                                <form method="POST"
                                      action="{{ route('projects.scorecard.satisfaction.destroy', [$bsc->base->project, $record]) }}"
                                      data-cmi-confirm="¿Eliminar la evaluación de satisfacción de {{ $record->stakeholder_name }} ({{ $record->score }}/5)?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            aria-label="Eliminar evaluación de {{ $record->stakeholder_name }}"
                                            class="inline-flex min-h-11 items-center rounded-full border border-borde px-3 text-xs font-medium text-salud-rojo transition hover:bg-salud-rojo-fondo">
                                        Eliminar
                                    </button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Bloque de capacitación del equipo --}}
        <div class="space-y-4">
            <h3 class="text-sm font-bold text-texto">Capacitación del equipo</h3>

            @if ($canRecordMeasurements)
                @if ($teamMembers->isEmpty())
                    <div class="rounded-xl bg-fondo p-3 text-xs text-texto-secundario">
                        <p>Registra miembros en el equipo del proyecto (Planificación) para registrar horas de capacitación.</p>
                        @if (Route::has('projects.planning.team.index'))
                            <a href="{{ route('projects.planning.team.index', $bsc->base->project) }}"
                               class="mt-2 inline-flex min-h-11 items-center rounded-full border border-borde bg-superficie px-3.5 text-xs font-semibold text-primario no-underline hover:bg-primario-suave">
                                Ir a equipo del proyecto
                            </a>
                        @endif
                    </div>
                @else
                    <form method="POST"
                          action="{{ route('projects.scorecard.training.store', $bsc->base->project) }}"
                          class="space-y-3 rounded-xl border border-borde/80 bg-fondo/50 p-4">
                        @csrf
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="tr-member" class="block text-xs font-medium text-texto">Miembro del equipo</label>
                                <select id="tr-member"
                                        name="team_member_id"
                                        required
                                        @error('team_member_id') aria-invalid="true" aria-describedby="tr-member-error" @enderror
                                        class="mt-1 min-h-11 w-full rounded-xl border border-borde bg-superficie px-3 py-2 text-sm text-texto">
                                    <option value="">Selecciona un miembro</option>
                                    @foreach ($teamMembers as $member)
                                        <option value="{{ $member->getKey() }}" @selected(old('team_member_id') === (string) $member->getKey())>
                                            {{ $member->name }} ({{ $member->role }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('team_member_id')
                                    <p id="tr-member-error" role="alert" class="mt-1 text-xs text-salud-rojo">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label for="tr-hours" class="block text-xs font-medium text-texto">Horas</label>
                                    <input id="tr-hours"
                                           name="hours"
                                           type="number"
                                           step="0.5"
                                           min="0.5"
                                           max="200"
                                           required
                                           value="{{ old('hours', 4) }}"
                                           @error('hours') aria-invalid="true" aria-describedby="tr-hours-error" @enderror
                                           class="mt-1 min-h-11 w-full rounded-xl border border-borde bg-superficie px-3 py-2 font-mono text-sm text-texto">
                                    @error('hours')
                                        <p id="tr-hours-error" role="alert" class="mt-1 text-xs text-salud-rojo">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="tr-date" class="block text-xs font-medium text-texto">Fecha</label>
                                    <input id="tr-date"
                                           name="trained_on"
                                           type="date"
                                           max="{{ now()->toDateString() }}"
                                           value="{{ old('trained_on', now()->toDateString()) }}"
                                           required
                                           @error('trained_on') aria-invalid="true" aria-describedby="tr-date-error" @enderror
                                           class="mt-1 min-h-11 w-full rounded-xl border border-borde bg-superficie px-3 py-2 text-sm text-texto">
                                    @error('trained_on')
                                        <p id="tr-date-error" role="alert" class="mt-1 text-xs text-salud-rojo">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="tr-topic" class="block text-xs font-medium text-texto">Tema de capacitación</label>
                            <input id="tr-topic"
                                   name="topic"
                                   type="text"
                                   maxlength="180"
                                   required
                                   value="{{ old('topic') }}"
                                   placeholder="Ej. Pruebas automatizadas y accesibilidad WCAG 2.2"
                                   @error('topic') aria-invalid="true" aria-describedby="tr-topic-error" @enderror
                                   class="mt-1 min-h-11 w-full rounded-xl border border-borde bg-superficie px-3 py-2 text-sm text-texto">
                            @error('topic')
                                <p id="tr-topic-error" role="alert" class="mt-1 text-xs text-salud-rojo">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="tr-notes" class="block text-xs font-medium text-texto">Notas (opcional)</label>
                            <input id="tr-notes"
                                   name="notes"
                                   type="text"
                                   maxlength="600"
                                   value="{{ old('notes') }}"
                                   @error('notes') aria-invalid="true" aria-describedby="tr-notes-error" @enderror
                                   class="mt-1 min-h-11 w-full rounded-xl border border-borde bg-superficie px-3 py-2 text-sm text-texto">
                            @error('notes')
                                <p id="tr-notes-error" role="alert" class="mt-1 text-xs text-salud-rojo">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-primario px-4 py-2 text-sm font-semibold text-white transition hover:bg-primario-hover">
                            <x-icon name="plus" size="size-4" />
                            <span>Registrar capacitación</span>
                        </button>
                    </form>
                @endif
            @endif

            @if ($bsc->trainingRecords->isEmpty())
                <p class="text-xs text-texto-secundario">Sin registros de capacitación en el período.</p>
            @else
                <ul class="space-y-2">
                    @foreach ($bsc->trainingRecords as $record)
                        <li class="flex items-start justify-between gap-3 rounded-xl border border-borde/70 bg-fondo/40 px-3.5 py-2.5 text-xs">
                            <div>
                                <p class="font-semibold text-texto">
                                    {{ $record->team_member_name }}
                                    <span class="ml-1.5 rounded-full bg-primario-suave px-2 py-0.5 font-mono text-primario">{{ number_format($record->hours, 1, '.', '') }} h</span>
                                </p>
                                <p class="mt-0.5 text-texto-secundario">{{ $record->topic }} · {{ $record->trained_on->format('d/m/Y') }}</p>
                                @if ($record->notes)
                                    <p class="mt-1 text-texto">{{ $record->notes }}</p>
                                @endif
                            </div>
                            @if ($canRecordMeasurements)
                                <form method="POST"
                                      action="{{ route('projects.scorecard.training.destroy', [$bsc->base->project, $record]) }}"
                                      data-cmi-confirm="¿Eliminar el registro de capacitación de {{ $record->team_member_name }} ({{ number_format($record->hours, 1, '.', '') }} h)?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            aria-label="Eliminar capacitación de {{ $record->team_member_name }}"
                                            class="inline-flex min-h-11 items-center rounded-full border border-borde px-3 text-xs font-medium text-salud-rojo transition hover:bg-salud-rojo-fondo">
                                        Eliminar
                                    </button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</section>
