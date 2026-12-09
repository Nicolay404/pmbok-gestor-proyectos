<?php

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\ChangeRequest;
use App\Models\Communication;
use App\Models\LessonLearned;
use App\Models\QualityCriterion;
use App\Models\Risk;
use App\Models\SponsorSatisfaction;
use App\Models\TrainingRecord;
use App\Models\User;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec010Collections();
    seedProjectCatalogs();

    $this->manager = User::factory()->manager()->create();
    $this->superadmin = User::factory()->superadmin()->create();
    $this->project = closingProject($this->manager, status: ProjectStatus::Closed);
    $this->plan = executionPlanFor($this->project);
    $task = createTaskFor($this->project, ['activity_id' => $this->plan->activities[0]['id'], 'status' => 'done', 'progress' => 100]);
    $member = createMemberFor($this->project);
    $stakeholder = createStakeholderFor($this->project, ['name' => 'María Torres']);

    $this->parameters = [
        'project' => $this->project,
        'task' => $task,
        'log' => createWorkLogFor($task),
        'incident' => createIncidentFor($this->project),
        'changeRequest' => ChangeRequest::factory()->forProject($this->project)->create(),
        'lesson' => LessonLearned::factory()->forProject($this->project)->create(),
        'member' => $member,
        'risk' => Risk::factory()->forProject($this->project)->create(),
        'communication' => Communication::factory()->forProject($this->project)->create(),
        'criterion' => QualityCriterion::factory()->forProject($this->project)->create(),
        'stakeholder' => $stakeholder,
        'sponsorSatisfaction' => SponsorSatisfaction::factory()->forProject($this->project, $stakeholder, $this->manager)->create(),
        'trainingRecord' => TrainingRecord::factory()->forProject($this->project, $member, $this->manager)->create(),
        'delivery' => $this->plan->scope_items[0]['id'],
        'item' => $this->plan->scope_items[0]['id'],
        'activity' => $this->plan->activities[0]['id'],
        'line' => $this->plan->budget_lines[0]['id'],
        'deliverable' => $this->project->fresh()->deliverablesFor(Phase::Closing)[0]['id'],
    ];
});

/**
 * Rutas de escritura de un proyecto (cualquier método distinto de GET) con los parámetros que necesitan.
 *
 * @return list<RouteDefinition>
 */
function closedWriteRoutes(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn (RouteDefinition $route): bool => in_array('{project}', explode('/', $route->uri()), true)
            || str_contains($route->uri(), '{project}'))
        ->filter(fn (RouteDefinition $route): bool => array_diff($route->methods(), ['GET', 'HEAD']) !== [])
        ->filter(fn (RouteDefinition $route): bool => $route->getName() !== null)
        ->values()
        ->all();
}

it('rechaza toda escritura sobre un proyecto Cerrado, sea gerente asignado o Superadmin', function (): void {
    $offenders = [];

    foreach (closedWriteRoutes() as $route) {
        $values = [];
        foreach ($route->parameterNames() as $name) {
            if (! array_key_exists($name, $this->parameters)) {
                $offenders[] = "Falta un valor de prueba para {{$name}} en {$route->getName()}";

                continue 2;
            }

            $values[$name] = $this->parameters[$name];
        }

        $method = array_values(array_diff($route->methods(), ['HEAD']))[0];

        foreach ([$this->manager, $this->superadmin] as $user) {
            $response = $this->actingAs($user)->call($method, route($route->getName(), $values));

            if (! $response->getStatusCode() === 403) {
                $offenders[] = $method.' '.$route->getName().' como '.$user->role->value.' -> '.$response->getStatusCode();
            }
        }
    }

    expect($offenders)->toBe([]);
});

it('mantiene disponibles todas las pantallas de consulta del proyecto Cerrado', function (): void {
    foreach ([
        route('projects.phase', [$this->project, 'closing']),
        route('closing.index', $this->project),
        route('closing.report', $this->project),
        route('closing.lessons', $this->project),
        route('stakeholders.index', $this->project),
        route('charter.show', $this->project),
        route('planning.show', $this->project),
        route('scope.index', $this->project),
        route('schedule.index', $this->project),
        route('budget.index', $this->project),
        route('raci.index', $this->project),
        route('risks.index', $this->project),
        route('quality.index', $this->project),
        route('communications.index', $this->project),
        route('execution.show', $this->project),
        route('tasks.index', $this->project),
        route('worklogs.index', $this->project),
        route('incidents.index', $this->project),
        route('deliveries.index', $this->project),
        route('monitoring.show', $this->project),
        route('evm.index', $this->project),
        route('changes.index', $this->project),
        route('monitoring.baselines', $this->project),
        route('risk-tracking.index', $this->project),
        route('lessons.index', $this->project),
        route('projects.scorecard', $this->project),
    ] as $url) {
        $this->actingAs($this->manager)->get($url)->assertOk();
    }
});
