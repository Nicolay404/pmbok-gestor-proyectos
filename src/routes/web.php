<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\BaselineController;
use App\Http\Controllers\BaselineHistoryController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\ChangeRequestController;
use App\Http\Controllers\CharterAttachmentController;
use App\Http\Controllers\ClosingController;
use App\Http\Controllers\ClosingLessonsController;
use App\Http\Controllers\ClosingReportController;
use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardDefaultController;
use App\Http\Controllers\DashboardPreferenceController;
use App\Http\Controllers\DeliverableController;
use App\Http\Controllers\DeliverableTemplateController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\EarnedValueController;
use App\Http\Controllers\EvidenceDownloadController;
use App\Http\Controllers\ExecutionController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\KpiSettingsController;
use App\Http\Controllers\KpiSnapshotController;
use App\Http\Controllers\LessonLearnedController;
use App\Http\Controllers\LessonLibraryController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\PhaseApprovalController;
use App\Http\Controllers\PhaseRetreatController;
use App\Http\Controllers\PlanningController;
use App\Http\Controllers\PortfolioScorecardController;
use App\Http\Controllers\PortfolioScorecardExportController;
use App\Http\Controllers\ProjectCharterController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectPhaseController;
use App\Http\Controllers\ProjectScorecardController;
use App\Http\Controllers\ProjectScorecardExportController;
use App\Http\Controllers\ProjectStatusController;
use App\Http\Controllers\ProjectStatusSettingController;
use App\Http\Controllers\QualityController;
use App\Http\Controllers\RaciController;
use App\Http\Controllers\RiskCategoryController;
use App\Http\Controllers\RiskController;
use App\Http\Controllers\RiskTrackingController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\ScopeController;
use App\Http\Controllers\ScorecardController;
use App\Http\Controllers\SponsorSatisfactionController;
use App\Http\Controllers\StakeholderController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamTrainingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkLogController;
use App\Models\ChangeRequest;
use App\Models\Communication;
use App\Models\Incident;
use App\Models\LessonLearned;
use App\Models\Project;
use App\Models\QualityCriterion;
use App\Models\Risk;
use App\Models\RiskCategory;
use App\Models\SponsorSatisfaction;
use App\Models\Stakeholder;
use App\Models\Task;
use App\Models\TeamMember;
use App\Models\TrainingRecord;
use App\Models\WorkLog;
use App\Services\DeliveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function (): RedirectResponse {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/estado', StatusController::class)->name('estado');

Route::middleware('guest')->group(function (): void {
    Route::get('/iniciar-sesion', [LoginController::class, 'create'])->name('login');
    Route::post('/iniciar-sesion', [LoginController::class, 'store'])->name('login.store');

    Route::get('/recuperar-contrasena', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/recuperar-contrasena', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/restablecer-contrasena/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/restablecer-contrasena', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/cerrar-sesion', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/inicio', DashboardController::class)->name('dashboard');

    Route::get('/usuarios', [UserController::class, 'index'])->name('users.index');
    Route::get('/usuarios/crear', [UserController::class, 'create'])->name('users.create');
    Route::post('/usuarios', [UserController::class, 'store'])->name('users.store');
    Route::get('/usuarios/{user}/editar', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/usuarios/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/usuarios/{user}/desactivar', [UserController::class, 'deactivate'])->name('users.deactivate');
    Route::patch('/usuarios/{user}/reactivar', [UserController::class, 'reactivate'])->name('users.reactivate');

    Route::get('/auditoria', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('/auditoria/{auditLog}', [AuditLogController::class, 'show'])->name('audit-logs.show');
});

// Spec 003: portafolio de proyectos y motor de fases (contracts/rutas.md).
Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/proyectos', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/proyectos/crear', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/proyectos', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/proyectos/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/proyectos/{project}/fases/{phase}', [ProjectPhaseController::class, 'show'])->name('projects.phase');
    Route::get('/proyectos/{project}/editar', [ProjectController::class, 'edit'])->name('projects.edit');
    Route::put('/proyectos/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::post('/proyectos/{project}/estado', [ProjectStatusController::class, 'store'])->name('projects.status');

    Route::post('/proyectos/{project}/entregables', [DeliverableController::class, 'store'])->name('deliverables.store');
    Route::post('/proyectos/{project}/entregables/{deliverable}/completar', [DeliverableController::class, 'complete'])->name('deliverables.complete');
    Route::post('/proyectos/{project}/entregables/{deliverable}/reabrir', [DeliverableController::class, 'reopen'])->name('deliverables.reopen');
    Route::delete('/proyectos/{project}/entregables/{deliverable}', [DeliverableController::class, 'destroy'])->name('deliverables.destroy');
    Route::get('/proyectos/{project}/entregables/{deliverable}/evidencia', [EvidenceDownloadController::class, 'deliverable'])->name('deliverables.evidence');

    Route::post('/proyectos/{project}/aprobaciones', [PhaseApprovalController::class, 'store'])->name('phases.approve');
    Route::post('/proyectos/{project}/retroceso', [PhaseRetreatController::class, 'store'])->name('phases.retreat');
    Route::get('/proyectos/{project}/pasos/{transition}/adjunto', [EvidenceDownloadController::class, 'transition'])->name('phases.attachment');

    Route::get('/configuracion/plantilla', [DeliverableTemplateController::class, 'index'])->name('templates.index');
    Route::get('/configuracion/plantilla/crear', [DeliverableTemplateController::class, 'create'])->name('templates.create');
    Route::post('/configuracion/plantilla', [DeliverableTemplateController::class, 'store'])->name('templates.store');
    Route::get('/configuracion/plantilla/{template}/editar', [DeliverableTemplateController::class, 'edit'])->name('templates.edit');
    Route::put('/configuracion/plantilla/{template}', [DeliverableTemplateController::class, 'update'])->name('templates.update');

    Route::get('/configuracion/estados', [ProjectStatusSettingController::class, 'index'])->name('statuses.index');
    Route::put('/configuracion/estados/{status}', [ProjectStatusSettingController::class, 'update'])->name('statuses.update');
});

// Spec 004: fase de Inicio, interesados y acta de constitución (contracts/rutas.md).
// Un interesado de otro proyecto en la URL responde 404.
// Spec 006 (parte P2): los recursos hijo se limitan a su proyecto; uno de otro proyecto responde 404.
foreach (['member' => TeamMember::class, 'risk' => Risk::class, 'communication' => Communication::class, 'criterion' => QualityCriterion::class] as $parameter => $model) {
    Route::bind($parameter, static function (string $value, RouteDefinition $route) use ($model): object {
        $project = $route->parameter('project');
        $projectId = $project instanceof Project ? $project->getProjectId() : (string) $project;

        return $model::query()->where('project_id', $projectId)->findOrFail($value);
    });
}
Route::bind('category', static fn (string $value): RiskCategory => RiskCategory::query()->findOrFail($value));

// Spec 007: los recursos hijo de la ejecución se limitan a su proyecto; uno de otro proyecto responde 404.
foreach (['task' => Task::class, 'log' => WorkLog::class, 'incident' => Incident::class, 'changeRequest' => ChangeRequest::class, 'lesson' => LessonLearned::class, 'sponsorSatisfaction' => SponsorSatisfaction::class, 'trainingRecord' => TrainingRecord::class] as $parameter => $model) {
    Route::bind($parameter, static function (string $value, RouteDefinition $route) use ($model): object {
        $project = $route->parameter('project');
        $projectId = $project instanceof Project ? $project->getProjectId() : (string) $project;

        return $model::query()->where('project_id', $projectId)->findOrFail($value);
    });
}

// Spec 007: `{delivery}` es el id de un paquete de trabajo o de un elemento de backlog con tareas; si no, 404.
Route::bind('delivery', static function (string $value, RouteDefinition $route): string {
    $project = $route->parameter('project');
    $project = $project instanceof Project ? $project : Project::query()->findOrFail((string) $project);

    return app(DeliveryService::class)->find($project, $value) ?? abort(404);
});

Route::bind('stakeholder', static function (string $value, RouteDefinition $route): Stakeholder {
    $project = $route->parameter('project');
    $projectId = $project instanceof Project ? $project->getProjectId() : (string) $project;

    return Stakeholder::query()->where('project_id', $projectId)->findOrFail($value);
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/proyectos/{project}/interesados', [StakeholderController::class, 'index'])->name('stakeholders.index');
    Route::post('/proyectos/{project}/interesados', [StakeholderController::class, 'store'])->name('stakeholders.store');
    Route::put('/proyectos/{project}/interesados/{stakeholder}', [StakeholderController::class, 'update'])->name('stakeholders.update');
    Route::patch('/proyectos/{project}/interesados/{stakeholder}/desactivar', [StakeholderController::class, 'deactivate'])->name('stakeholders.deactivate');
    Route::patch('/proyectos/{project}/interesados/{stakeholder}/reactivar', [StakeholderController::class, 'reactivate'])->name('stakeholders.reactivate');
    Route::delete('/proyectos/{project}/interesados/{stakeholder}', [StakeholderController::class, 'destroy'])->name('stakeholders.destroy');

    Route::get('/proyectos/{project}/acta', [ProjectCharterController::class, 'show'])->name('charter.show');
    Route::put('/proyectos/{project}/acta', [ProjectCharterController::class, 'update'])->name('charter.update');
    Route::post('/proyectos/{project}/acta/decision', [ProjectCharterController::class, 'decide'])->name('charter.decide');
    Route::post('/proyectos/{project}/acta/reabrir', [ProjectCharterController::class, 'reopen'])->name('charter.reopen');
    Route::get('/proyectos/{project}/acta/eventos/{event}/adjunto', CharterAttachmentController::class)->name('charter.attachment');
});

// Spec 005: CMI básico de proyecto y de portafolio (contracts/rutas-y-politicas.md).
Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/cmi', [ScorecardController::class, 'index'])->name('scorecards.index');
    Route::get('/cmi/portafolio', [PortfolioScorecardController::class, 'show'])->name('scorecards.portfolio');
    Route::get('/proyectos/{project}/cmi', [ProjectScorecardController::class, 'show'])->name('projects.scorecard');
});

// Spec 006: planificación y líneas base (contracts/rutas.md).
Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/proyectos/{project}/planificacion', [PlanningController::class, 'show'])->name('planning.show');
    Route::put('/proyectos/{project}/planificacion/enfoque', [PlanningController::class, 'approach'])->name('planning.approach');

    Route::get('/proyectos/{project}/planificacion/alcance', [ScopeController::class, 'index'])->name('scope.index');
    Route::put('/proyectos/{project}/planificacion/alcance/declaracion', [ScopeController::class, 'statement'])->name('scope.statement');
    Route::post('/proyectos/{project}/planificacion/alcance/elementos', [ScopeController::class, 'store'])->name('scope.items.store');
    Route::put('/proyectos/{project}/planificacion/alcance/elementos/{item}', [ScopeController::class, 'update'])->name('scope.items.update');
    Route::post('/proyectos/{project}/planificacion/alcance/elementos/{item}/mover', [ScopeController::class, 'move'])->name('scope.items.move');
    Route::delete('/proyectos/{project}/planificacion/alcance/elementos/{item}', [ScopeController::class, 'destroy'])->name('scope.items.destroy');

    Route::get('/proyectos/{project}/planificacion/cronograma', [ScheduleController::class, 'index'])->name('schedule.index');
    Route::post('/proyectos/{project}/planificacion/cronograma/actividades', [ScheduleController::class, 'store'])->name('schedule.activities.store');
    Route::put('/proyectos/{project}/planificacion/cronograma/actividades/{activity}', [ScheduleController::class, 'update'])->name('schedule.activities.update');
    Route::delete('/proyectos/{project}/planificacion/cronograma/actividades/{activity}', [ScheduleController::class, 'destroy'])->name('schedule.activities.destroy');

    Route::get('/proyectos/{project}/planificacion/presupuesto', [BudgetController::class, 'index'])->name('budget.index');
    Route::post('/proyectos/{project}/planificacion/presupuesto/partidas', [BudgetController::class, 'store'])->name('budget.lines.store');
    Route::put('/proyectos/{project}/planificacion/presupuesto/partidas/{line}', [BudgetController::class, 'update'])->name('budget.lines.update');
    Route::delete('/proyectos/{project}/planificacion/presupuesto/partidas/{line}', [BudgetController::class, 'destroy'])->name('budget.lines.destroy');

    Route::get('/proyectos/{project}/planificacion/lineas-base', [BaselineController::class, 'index'])->name('baselines.index');

    // Parte P2: equipo, RACI, riesgos, comunicaciones y calidad (en cualquier fase con el proyecto Activo).
    Route::get('/proyectos/{project}/planificacion/equipo', [TeamController::class, 'index'])->name('team.index');
    Route::post('/proyectos/{project}/planificacion/equipo', [TeamController::class, 'store'])->name('team.store');
    Route::put('/proyectos/{project}/planificacion/equipo/{member}', [TeamController::class, 'update'])->name('team.update');
    Route::patch('/proyectos/{project}/planificacion/equipo/{member}/baja', [TeamController::class, 'leave'])->name('team.leave');
    Route::delete('/proyectos/{project}/planificacion/equipo/{member}', [TeamController::class, 'destroy'])->name('team.destroy');

    Route::get('/proyectos/{project}/planificacion/raci', [RaciController::class, 'index'])->name('raci.index');
    Route::put('/proyectos/{project}/planificacion/raci', [RaciController::class, 'update'])->name('raci.update');

    Route::get('/proyectos/{project}/planificacion/riesgos', [RiskController::class, 'index'])->name('risks.index');
    Route::post('/proyectos/{project}/planificacion/riesgos', [RiskController::class, 'store'])->name('risks.store');
    Route::put('/proyectos/{project}/planificacion/riesgos/{risk}', [RiskController::class, 'update'])->name('risks.update');
    Route::delete('/proyectos/{project}/planificacion/riesgos/{risk}', [RiskController::class, 'destroy'])->name('risks.destroy');

    Route::get('/proyectos/{project}/planificacion/comunicaciones', [CommunicationController::class, 'index'])->name('communications.index');
    Route::post('/proyectos/{project}/planificacion/comunicaciones', [CommunicationController::class, 'store'])->name('communications.store');
    Route::put('/proyectos/{project}/planificacion/comunicaciones/{communication}', [CommunicationController::class, 'update'])->name('communications.update');
    Route::delete('/proyectos/{project}/planificacion/comunicaciones/{communication}', [CommunicationController::class, 'destroy'])->name('communications.destroy');

    Route::get('/proyectos/{project}/planificacion/calidad', [QualityController::class, 'index'])->name('quality.index');
    Route::post('/proyectos/{project}/planificacion/calidad', [QualityController::class, 'store'])->name('quality.store');
    Route::put('/proyectos/{project}/planificacion/calidad/{criterion}', [QualityController::class, 'update'])->name('quality.update');
    Route::delete('/proyectos/{project}/planificacion/calidad/{criterion}', [QualityController::class, 'destroy'])->name('quality.destroy');

    Route::get('/configuracion/categorias-riesgo', [RiskCategoryController::class, 'index'])->name('risk-categories.index');
    Route::post('/configuracion/categorias-riesgo', [RiskCategoryController::class, 'store'])->name('risk-categories.store');
    Route::put('/configuracion/categorias-riesgo/{category}', [RiskCategoryController::class, 'update'])->name('risk-categories.update');
    Route::patch('/configuracion/categorias-riesgo/{category}/desactivar', [RiskCategoryController::class, 'deactivate'])->name('risk-categories.deactivate');
    Route::patch('/configuracion/categorias-riesgo/{category}/reactivar', [RiskCategoryController::class, 'reactivate'])->name('risk-categories.reactivate');
});

// Spec 007: fase de Ejecución (contracts/rutas.md).
Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/proyectos/{project}/ejecucion', [ExecutionController::class, 'show'])->name('execution.show');

    Route::get('/proyectos/{project}/ejecucion/tablero', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('/proyectos/{project}/ejecucion/tareas', [TaskController::class, 'store'])->name('tasks.store');
    Route::put('/proyectos/{project}/ejecucion/tareas/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::patch('/proyectos/{project}/ejecucion/tareas/{task}/estado', [TaskController::class, 'move'])->name('tasks.move');
    Route::delete('/proyectos/{project}/ejecucion/tareas/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    Route::get('/proyectos/{project}/ejecucion/registros', [WorkLogController::class, 'index'])->name('worklogs.index');
    Route::post('/proyectos/{project}/ejecucion/tareas/{task}/registros', [WorkLogController::class, 'store'])->name('worklogs.store');
    Route::put('/proyectos/{project}/ejecucion/registros/{log}', [WorkLogController::class, 'update'])->name('worklogs.update');
    Route::delete('/proyectos/{project}/ejecucion/registros/{log}', [WorkLogController::class, 'destroy'])->name('worklogs.destroy');

    Route::get('/proyectos/{project}/ejecucion/incidentes', [IncidentController::class, 'index'])->name('incidents.index');
    Route::post('/proyectos/{project}/ejecucion/incidentes', [IncidentController::class, 'store'])->name('incidents.store');
    Route::post('/proyectos/{project}/ejecucion/incidentes/sin-incidentes', [IncidentController::class, 'none'])->name('incidents.none');
    Route::put('/proyectos/{project}/ejecucion/incidentes/{incident}', [IncidentController::class, 'update'])->name('incidents.update');
    Route::patch('/proyectos/{project}/ejecucion/incidentes/{incident}/estado', [IncidentController::class, 'status'])->name('incidents.status');
    Route::delete('/proyectos/{project}/ejecucion/incidentes/{incident}', [IncidentController::class, 'destroy'])->name('incidents.destroy');

    Route::get('/proyectos/{project}/ejecucion/entregas', [DeliveryController::class, 'index'])->name('deliveries.index');
    Route::post('/proyectos/{project}/ejecucion/entregas/{delivery}/presentar', [DeliveryController::class, 'present'])->name('deliveries.present');
    Route::post('/proyectos/{project}/ejecucion/entregas/{delivery}/decision', [DeliveryController::class, 'decide'])->name('deliveries.decide');
});

// Spec 008: fase de Seguimiento, control y cambios (contracts/rutas.md).
Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/proyectos/{project}/seguimiento', [MonitoringController::class, 'show'])->name('monitoring.show');

    Route::get('/proyectos/{project}/seguimiento/valor-ganado', [EarnedValueController::class, 'index'])->name('evm.index');
    Route::post('/proyectos/{project}/seguimiento/valor-ganado', [EarnedValueController::class, 'store'])->name('evm.store');

    Route::get('/proyectos/{project}/seguimiento/cambios', [ChangeRequestController::class, 'index'])->name('changes.index');
    Route::post('/proyectos/{project}/seguimiento/cambios', [ChangeRequestController::class, 'store'])->name('changes.store');
    Route::post('/proyectos/{project}/seguimiento/cambios/sin-cambios', [ChangeRequestController::class, 'declareNone'])->name('changes.none');
    Route::post('/proyectos/{project}/seguimiento/cambios/{changeRequest}/decision', [ChangeRequestController::class, 'decide'])->name('changes.decide');
    Route::get('/proyectos/{project}/seguimiento/cambios/{changeRequest}/adjunto', [ChangeRequestController::class, 'attachment'])->name('changes.attachment');

    Route::get('/proyectos/{project}/seguimiento/versiones', [BaselineHistoryController::class, 'index'])->name('monitoring.baselines');

    Route::get('/proyectos/{project}/seguimiento/riesgos', [RiskTrackingController::class, 'index'])->name('risk-tracking.index');
    Route::post('/proyectos/{project}/seguimiento/riesgos/{risk}/seguimiento', [RiskTrackingController::class, 'store'])->name('risk-tracking.store');

    Route::get('/proyectos/{project}/seguimiento/lecciones', [LessonLearnedController::class, 'index'])->name('lessons.index');
    Route::post('/proyectos/{project}/seguimiento/lecciones', [LessonLearnedController::class, 'store'])->name('lessons.store');
    Route::put('/proyectos/{project}/seguimiento/lecciones/{lesson}', [LessonLearnedController::class, 'update'])->name('lessons.update');
    Route::delete('/proyectos/{project}/seguimiento/lecciones/{lesson}', [LessonLearnedController::class, 'destroy'])->name('lessons.destroy');

    // Spec 009: fase de Cierre (contracts/rutas.md).
    Route::get('/lecciones', [LessonLibraryController::class, 'index'])->name('lessons.library');
    Route::get('/proyectos/{project}/cierre', [ClosingController::class, 'index'])->name('closing.index');
    Route::get('/proyectos/{project}/cierre/informe', [ClosingReportController::class, 'index'])->name('closing.report');
    Route::post('/proyectos/{project}/cierre/informe', [ClosingReportController::class, 'store'])->name('closing.report.store');
    Route::get('/proyectos/{project}/cierre/informe/{version}', [ClosingReportController::class, 'show'])->whereNumber('version')->name('closing.report.show');
    Route::get('/proyectos/{project}/cierre/lecciones', [ClosingLessonsController::class, 'index'])->name('closing.lessons');
    Route::post('/proyectos/{project}/cierre/lecciones', [ClosingLessonsController::class, 'store'])->name('closing.lessons.store');
    Route::post('/proyectos/{project}/cierre/lecciones/consolidacion', [ClosingLessonsController::class, 'confirm'])->name('closing.lessons.confirm');

    // Spec 010: CMI completo (exportaciones, capturas, cortes históricos, preferencias y configuración, contracts/rutas.md).
    Route::get('/proyectos/{project}/cmi/exportar/pdf', [ProjectScorecardExportController::class, 'pdf'])->name('projects.scorecard.export.pdf');
    Route::get('/proyectos/{project}/cmi/exportar/excel', [ProjectScorecardExportController::class, 'excel'])->name('projects.scorecard.export.excel');
    Route::get('/cmi/portafolio/exportar/pdf', [PortfolioScorecardExportController::class, 'pdf'])->name('scorecards.portfolio.export.pdf');
    Route::get('/cmi/portafolio/exportar/excel', [PortfolioScorecardExportController::class, 'excel'])->name('scorecards.portfolio.export.excel');

    Route::post('/proyectos/{project}/cmi/satisfaccion', [SponsorSatisfactionController::class, 'store'])->name('projects.scorecard.satisfaction.store');
    Route::delete('/proyectos/{project}/cmi/satisfaccion/{sponsorSatisfaction}', [SponsorSatisfactionController::class, 'destroy'])->name('projects.scorecard.satisfaction.destroy');
    Route::post('/proyectos/{project}/cmi/capacitacion', [TeamTrainingController::class, 'store'])->name('projects.scorecard.training.store');
    Route::delete('/proyectos/{project}/cmi/capacitacion/{trainingRecord}', [TeamTrainingController::class, 'destroy'])->name('projects.scorecard.training.destroy');
    Route::post('/proyectos/{project}/cmi/cortes', [KpiSnapshotController::class, 'store'])->name('projects.scorecard.snapshots.store');

    Route::get('/configuracion/cmi/indicadores', [KpiSettingsController::class, 'index'])->name('cmi-settings.index');
    Route::put('/configuracion/cmi/indicadores', [KpiSettingsController::class, 'update'])->name('cmi-settings.update');
    Route::post('/configuracion/cmi/indicadores/restablecer', [KpiSettingsController::class, 'reset'])->name('cmi-settings.reset');

    Route::get('/configuracion/cmi/disenos', [DashboardDefaultController::class, 'index'])->name('cmi-defaults.index');
    Route::put('/configuracion/cmi/disenos/{scope}/{role}', [DashboardDefaultController::class, 'update'])
        ->whereIn('scope', ['project', 'portfolio'])
        ->name('cmi-defaults.update');

    Route::put('/cmi/preferencias/{scope}', [DashboardPreferenceController::class, 'update'])
        ->whereIn('scope', ['project', 'portfolio'])
        ->name('scorecards.preferences.update');
    Route::post('/cmi/preferencias/{scope}/restablecer', [DashboardPreferenceController::class, 'reset'])
        ->whereIn('scope', ['project', 'portfolio'])
        ->name('scorecards.preferences.reset');
    Route::post('/cmi/preferencias/{scope}/vistas', [DashboardPreferenceController::class, 'storeView'])
        ->whereIn('scope', ['project', 'portfolio'])
        ->name('scorecards.views.store');
    Route::delete('/cmi/preferencias/{scope}/vistas/{viewId}', [DashboardPreferenceController::class, 'destroyView'])
        ->whereIn('scope', ['project', 'portfolio'])
        ->name('scorecards.views.destroy');
});
