<?php

namespace App\Http\Controllers\Concerns;

use App\Exceptions\Phases\PhaseException;
use App\Exceptions\Planning\PlanItemNotFound;
use App\Exceptions\Planning\PlanningException;
use App\Models\Project;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Ejecuta una acción de la planificación y vuelve a su pantalla con el resultado, o con el error de dominio y lo escrito.
 */
trait HandlesPlanningActions
{
    /**
     * @param  Closure(User): string  $action  Devuelve el mensaje de éxito.
     * @param  array<string, mixed>  $parameters  Parámetros adicionales de la ruta de destino.
     */
    protected function attempt(Request $request, Project $project, string $route, Closure $action, array $parameters = []): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $message = $action($actor);
        } catch (PlanItemNotFound) {
            abort(404);
        } catch (PlanningException|PhaseException $exception) {
            return back()->withInput($request->except('attachment'))->with('error', $exception->getMessage());
        }

        return redirect()->route($route, [$project, ...$parameters])->with('status', $message);
    }
}
