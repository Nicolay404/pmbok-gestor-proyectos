<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use MongoDB\Laravel\Connection;

trait CleansMongoCollections
{
    /**
     * Limpia las colecciones de pruebas de la spec 002 antes de cada caso.
     */
    protected function cleanSpec002Collections(): void
    {
        /** @var Connection $connection */
        $connection = DB::connection('mongodb');
        $database = $connection->getDatabase();

        foreach (['users', 'password_reset_tokens', 'audit_logs'] as $collection) {
            $database->selectCollection($collection)->deleteMany([]);
        }

        RateLimiter::clear('login');
    }

    /**
     * Limpia las colecciones de la spec 002 y de la spec 003 y simula el disco de evidencias.
     */
    protected function cleanSpec003Collections(): void
    {
        $this->cleanSpec002Collections();

        /** @var Connection $connection */
        $connection = DB::connection('mongodb');
        $database = $connection->getDatabase();

        foreach (['projects', 'deliverable_templates', 'project_statuses'] as $collection) {
            $database->selectCollection($collection)->deleteMany([]);
        }

        Storage::fake('local');
    }

    /**
     * Limpia las colecciones de las specs 002 a 004 (interesados y actas) y simula el disco de evidencias.
     */
    protected function cleanSpec004Collections(): void
    {
        $this->cleanSpec003Collections();

        /** @var Connection $connection */
        $connection = DB::connection('mongodb');
        $database = $connection->getDatabase();

        foreach (['stakeholders', 'project_charters'] as $collection) {
            $database->selectCollection($collection)->deleteMany([]);
        }
    }

    /**
     * Limpia las colecciones de las specs 002 a 006 (planificación, líneas base y registros) y simula el disco de evidencias.
     */
    protected function cleanSpec006Collections(): void
    {
        $this->cleanSpec004Collections();

        /** @var Connection $connection */
        $connection = DB::connection('mongodb');
        $database = $connection->getDatabase();

        foreach ([
            'project_plans', 'plan_baselines', 'team_members', 'raci_assignments',
            'risks', 'risk_categories', 'communications', 'quality_criteria',
        ] as $collection) {
            $database->selectCollection($collection)->deleteMany([]);
        }
    }

    /**
     * Limpia las colecciones de las specs 002 a 007 (tareas, registros de trabajo, incidentes y entregas).
     */
    protected function cleanSpec007Collections(): void
    {
        $this->cleanSpec006Collections();

        /** @var Connection $connection */
        $connection = DB::connection('mongodb');
        $database = $connection->getDatabase();

        foreach (['tasks', 'work_logs', 'incidents', 'incident_declarations', 'delivery_items'] as $collection) {
            $database->selectCollection($collection)->deleteMany([]);
        }
    }

    /**
     * Limpia las colecciones de las specs 002 a 008 (cortes EVM, solicitudes de cambio, declaraciones y lecciones).
     */
    protected function cleanSpec008Collections(): void
    {
        $this->cleanSpec007Collections();

        /** @var Connection $connection */
        $connection = DB::connection('mongodb');
        $database = $connection->getDatabase();

        foreach (['evm_snapshots', 'change_requests', 'change_declarations', 'lessons_learned'] as $collection) {
            $database->selectCollection($collection)->deleteMany([]);
        }
    }

    /**
     * Limpia las colecciones de las specs 002 a 009 (informes finales y consolidaciones de lecciones).
     */
    protected function cleanSpec009Collections(): void
    {
        $this->cleanSpec008Collections();

        /** @var Connection $connection */
        $connection = DB::connection('mongodb');
        $database = $connection->getDatabase();

        foreach (['closing_reports', 'lesson_consolidations'] as $collection) {
            $database->selectCollection($collection)->deleteMany([]);
        }
    }

    /**
     * Limpia las colecciones de las specs 002 a 010 (configuración de KPIs, diseños por rol, satisfacción, capacitación y cortes CMI).
     */
    protected function cleanSpec010Collections(): void
    {
        $this->cleanSpec009Collections();

        /** @var Connection $connection */
        $connection = DB::connection('mongodb');
        $database = $connection->getDatabase();

        foreach ([
            'kpi_settings',
            'dashboard_defaults',
            'sponsor_satisfactions',
            'training_records',
            'kpi_snapshots',
        ] as $collection) {
            $database->selectCollection($collection)->deleteMany([]);
        }
    }
}
