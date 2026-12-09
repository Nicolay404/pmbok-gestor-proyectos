<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Índices de la fase de Cierre de la spec 009 (specs/009-fase-cierre/data-model.md): una versión de informe final
 * por número y proyecto, y una sola consolidación de lecciones por proyecto.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    /**
     * Colección => [nombre del índice => [campos, único]].
     *
     * @var array<string, array<string, array{0: array<string, int>, 1: bool}>>
     */
    private const array INDEXES = [
        'closing_reports' => [
            'closing_reports_project_version_uidx' => [['project_id' => 1, 'version' => 1], true],
        ],
        'lesson_consolidations' => [
            'lesson_consolidations_project_uidx' => [['project_id' => 1], true],
        ],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $collectionName => $indexes) {
            Schema::connection('mongodb')->table($collectionName, function (Blueprint $collection) use ($indexes): void {
                foreach ($indexes as $name => [$fields, $unique]) {
                    if ($collection->hasIndex($name)) {
                        continue;
                    }

                    $unique ? $collection->unique($fields, $name) : $collection->index($fields, $name);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $collectionName => $indexes) {
            Schema::connection('mongodb')->table($collectionName, function (Blueprint $collection) use ($indexes): void {
                foreach (array_keys($indexes) as $name) {
                    if ($collection->hasIndex($name)) {
                        $collection->dropIndex($name);
                    }
                }
            });
        }
    }
};
