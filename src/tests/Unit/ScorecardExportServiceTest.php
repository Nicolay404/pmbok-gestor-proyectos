<?php

use App\Enums\Phase;
use App\Models\AuditLog;
use App\Models\KpiSnapshot;
use App\Models\Project;
use App\Models\ProjectCharter;
use App\Models\User;
use App\Services\DashboardLayoutService;
use App\Services\ScorecardExportService;
use Illuminate\Support\Carbon;
use OpenSpout\Reader\XLSX\Reader;
use Tests\Concerns\CleansMongoCollections;

uses(CleansMongoCollections::class);

beforeEach(function (): void {
    $this->cleanSpec010Collections();
});

it('genera PDF y libro Excel multi-hoja del CMI de proyecto fiel a filtros y bloques visibles', function (): void {
    $manager = User::factory()->manager()->create(['name' => 'Elena Gerente']);
    $project = Project::factory()->managedBy($manager)->create([
        'name' => 'App Móvil Clientes',
        'current_phase' => Phase::MonitoringControl->value,
    ]);
    KpiSnapshot::factory()->forProject($project, $manager)->create([
        'cut_off_date' => Carbon::today()->subDays(7),
    ]);

    // Ocultar perspectiva de aprendizaje para comprobar fidelidad de bloques visibles
    app(DashboardLayoutService::class)->saveUserLayout($manager, 'project', [
        ['id' => 'bsc_financial', 'visible' => true, 'span' => 2, 'order' => 1],
        ['id' => 'bsc_learning_growth', 'visible' => false, 'span' => 2, 'order' => 2],
    ]);

    $service = app(ScorecardExportService::class);
    $pdfResponse = $service->projectPdf($project, [], $manager->fresh());

    expect($pdfResponse->getStatusCode())->toBe(200)
        ->and($pdfResponse->headers->get('content-type'))->toContain('application/pdf')
        ->and(str_starts_with((string) $pdfResponse->getContent(), '%PDF-'))->toBeTrue();

    $excelPath = $service->buildProjectExcelFile($project, [], $manager->fresh());
    expect(is_file($excelPath))->toBeTrue();

    $reader = new Reader;
    $reader->open($excelPath);
    $sheetNames = [];
    $firstSheetText = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        $sheetNames[] = $sheet->getName();
        if (count($sheetNames) === 1) {
            foreach ($sheet->getRowIterator() as $row) {
                $firstSheetText[] = implode(' | ', array_map(static fn ($c): string => (string) $c, $row->toArray()));
            }
        }
    }
    $reader->close();
    @unlink($excelPath);

    $joined = implode("\n", $firstSheetText);
    expect($sheetNames)->toBe(['Resumen y KPIs', 'Tendencias históricas'])
        ->and($joined)->toContain('App Móvil Clientes')
        ->and($joined)->toContain('Índice de desempeño de costo (CPI)')
        ->and($joined)->not->toContain('Rotación del equipo')
        ->and(AuditLog::query()->where('action', 'scorecard.exported')->count())->toBe(2);
});

it('genera PDF y libro Excel de portafolio respetando filtros activos', function (): void {
    $superadmin = User::factory()->superadmin()->create();
    $manager = User::factory()->manager()->create();

    $included = Project::factory()->managedBy($manager)->create([
        'name' => 'Proyecto En Ejecución',
        'current_phase' => Phase::Execution->value,
    ]);
    ProjectCharter::query()->create([
        'project_id' => $included->getProjectId(),
        'status' => 'approved',
        'preliminary_budget_cents' => 300_000,
    ]);

    Project::factory()->managedBy($manager)->create([
        'name' => 'Proyecto En Inicio',
        'current_phase' => Phase::Initiation->value,
    ]);

    $service = app(ScorecardExportService::class);
    $filters = ['fase' => Phase::Execution->value];

    $pdf = $service->portfolioPdf($filters, $superadmin);
    expect($pdf->getStatusCode())->toBe(200)
        ->and(str_starts_with((string) $pdf->getContent(), '%PDF-'))->toBeTrue();

    $excelPath = $service->buildPortfolioExcelFile($filters, $superadmin);
    $reader = new Reader;
    $reader->open($excelPath);
    $sheetNames = [];
    $rankingRows = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        $sheetNames[] = $sheet->getName();
        if ($sheet->getName() === 'Ranking de salud') {
            foreach ($sheet->getRowIterator() as $row) {
                $rankingRows[] = implode(' | ', array_map(static fn ($c): string => (string) $c, $row->toArray()));
            }
        }
    }
    $reader->close();
    @unlink($excelPath);

    $rankingText = implode("\n", $rankingRows);
    expect($sheetNames)->toBe(['Resumen y perspectivas', 'Ranking de salud', 'Presupuesto por proyecto'])
        ->and($rankingText)->toContain('Proyecto En Ejecución')
        ->and($rankingText)->not->toContain('Proyecto En Inicio');
});
