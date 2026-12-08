<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\IncidentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Incidente del proyecto en Ejecución (spec 007, data-model.md). El responsable se guarda como `{type, id, name}` con el
 * nombre copiado, y la tarea afectada es opcional.
 *
 * @property string $id
 * @property string $title
 * @property string|null $description
 * @property IncidentPriority $priority
 * @property IncidentStatus $status
 * @property array{type: string, id: string, name: string} $assignee
 * @property Carbon $reported_on
 * @property string|null $resolution
 * @property Carbon|null $resolved_on
 * @property string|null $task_id
 * @property string|null $created_by
 * @property string|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Incident extends Model implements ProjectScoped
{
    use BelongsToProject;

    /** @use HasFactory<IncidentFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'incidents';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id', 'title', 'description', 'priority', 'status', 'assignee', 'reported_on',
        'resolution', 'resolved_on', 'task_id', 'created_by', 'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => IncidentPriority::class,
            'status' => IncidentStatus::class,
            'reported_on' => 'date',
            'resolved_on' => 'date',
        ];
    }
}
