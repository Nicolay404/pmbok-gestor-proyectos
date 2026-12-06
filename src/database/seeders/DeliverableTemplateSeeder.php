<?php

namespace Database\Seeders;

use App\Models\DeliverableTemplate;
use Illuminate\Database\Seeder;

/**
 * Plantilla inicial de entregables (FR-009, research R4). Inserta solo las claves que faltan.
 */
class DeliverableTemplateSeeder extends Seeder
{
    /**
     * @var list<array{0: string, 1: string, 2: string, 3: string, 4: list<string>}>
     */
    private const TEMPLATES = [
        ['initiation', 'project_charter', 'Acta de constitución', 'Objetivo, justificación, alcance de alto nivel, presupuesto y fechas preliminares y sponsor.', ['development_approach']],
        ['initiation', 'stakeholder_register', 'Registro de interesados', 'Interesados del proyecto con su poder e interés.', ['stakeholders']],
        ['initiation', 'sponsor_approval', 'Aprobación del sponsor', 'Evidencia de la aprobación del sponsor para iniciar el proyecto.', ['stakeholders']],
        ['planning', 'development_approach', 'Enfoque de desarrollo', 'Elección del enfoque: predictivo, ágil o híbrido.', ['development_approach']],
        ['planning', 'scope_wbs', 'Alcance y EDT o backlog', 'Alcance del proyecto descompuesto en una EDT o en un backlog.', ['planning']],
        ['planning', 'schedule', 'Cronograma con hitos', 'Cronograma del proyecto con sus hitos.', ['planning']],
        ['planning', 'cost_baseline', 'Presupuesto y línea base de costos', 'Presupuesto aprobado y su línea base de costos.', ['planning']],
        ['planning', 'raci_matrix', 'Matriz RACI', 'Matriz de roles y responsabilidades.', ['team']],
        ['planning', 'risk_register', 'Registro de riesgos', 'Riesgos con probabilidad, impacto, respuesta y responsable.', ['uncertainty']],
        ['planning', 'communications_plan', 'Plan de comunicaciones', 'Qué se comunica, a quién, cuándo y por qué medio.', ['stakeholders']],
        ['planning', 'quality_criteria', 'Criterios de calidad y de aceptación', 'Criterios con los que se aceptarán los entregables.', ['delivery']],
        ['execution', 'task_board', 'Tareas con responsable y avance', 'Tareas del proyecto con su responsable, estado y avance.', ['project_work']],
        ['execution', 'actuals_log', 'Registro de horas y costos reales', 'Horas y costos reales registrados durante la ejecución.', ['measurement']],
        ['execution', 'issue_log', 'Registro de incidentes', 'Incidentes del proyecto y su resolución.', ['project_work']],
        ['execution', 'client_acceptance', 'Entregables con aceptación del cliente', 'Entregables aceptados por el cliente.', ['delivery']],
        ['monitoring_control', 'earned_value_report', 'Informe de valor ganado', 'PV, EV, AC, CPI, SPI y EAC frente a la línea base.', ['measurement']],
        ['monitoring_control', 'change_log', 'Registro de solicitudes de cambio', 'Solicitudes de cambio con su decisión.', ['planning']],
        ['monitoring_control', 'risk_followup', 'Seguimiento de riesgos y lecciones', 'Seguimiento de riesgos y lecciones aprendidas en curso.', ['uncertainty']],
        ['closing', 'formal_acceptance', 'Aceptación formal de los entregables', 'Aceptación formal de los entregables del proyecto.', ['delivery']],
        ['closing', 'final_report', 'Informe final', 'Alcance, plazo, costo y calidad frente a la línea base.', ['measurement']],
        ['closing', 'lessons_learned', 'Lecciones aprendidas', 'Lecciones aprendidas del proyecto.', ['team']],
    ];

    public function run(): void
    {
        $order = [];

        foreach (self::TEMPLATES as [$phase, $key, $name, $description, $domains]) {
            $order[$phase] = ($order[$phase] ?? 0) + 1;

            if (DeliverableTemplate::query()->where('key', $key)->exists()) {
                continue;
            }

            DeliverableTemplate::query()->create([
                'key' => $key,
                'phase' => $phase,
                'name' => $name,
                'description' => $description,
                'domains' => $domains,
                'mandatory' => true,
                'active' => true,
                'order' => $order[$phase],
            ]);
        }
    }
}
