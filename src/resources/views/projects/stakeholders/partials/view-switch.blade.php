{{-- Cambio entre Tabla y Matriz; conserva el filtro de inactivos (historia 3). --}}
@php
    $views = ['tabla' => ['Tabla', 'clipboard'], 'matriz' => ['Matriz', 'sliders']];
@endphp
<nav aria-label="Forma de ver los interesados" class="inline-flex rounded-full border border-borde bg-superficie p-1">
    @foreach ($views as $key => [$label, $icon])
        @php($isActive = $view === $key)
        <a href="{{ route('stakeholders.index', [$project, ...array_filter(['vista' => $key === 'matriz' ? 'matriz' : null, 'inactivos' => $showInactive ? 1 : null])]) }}"
           @if($isActive) aria-current="page" @endif
           class="inline-flex min-h-9 items-center gap-1.5 rounded-full px-3.5 text-sm no-underline transition {{ $isActive ? 'bg-primario-suave font-semibold text-primario' : 'font-medium text-texto-secundario hover:text-texto' }}">
            <x-icon :name="$icon" size="size-4" />
            <span>{{ $label }}</span>
        </a>
    @endforeach
</nav>
