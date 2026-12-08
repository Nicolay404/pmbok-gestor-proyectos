<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Enums\TaskStatus;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Tarea del proyecto en Ejecución (spec 007, data-model.md). Se vincula de forma opcional a una actividad del cronograma
 * o a un elemento de backlog de la planificación por su id estable.
 *
 * @property string $id
 * @property string $name
 * @property string|null $description
 * @property TaskStatus $status
 * @property int $progress
 * @property array{type: string, id: string, name: string} $assignee
 * @property Carbon $planned_start
 * @property Carbon $planned_end
 * @property Carbon|null $actual_start
 * @property Carbon|null $actual_end
 * @property string|null $activity_id
 * @property string|null $backlog_item_id
 * @property string|null $created_by
 * @property string|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Task extends Model implements ProjectScoped
{
    use BelongsToProject;

    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'tasks';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id', 'name', 'description', 'status', 'progress', 'assignee',
        'planned_start', 'planned_end', 'actual_start', 'actual_end',
        'activity_id', 'backlog_item_id', 'created_by', 'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'progress' => 'integer',
            'planned_start' => 'date',
            'planned_end' => 'date',
            'actual_start' => 'date',
            'actual_end' => 'date',
        ];
    }
}
