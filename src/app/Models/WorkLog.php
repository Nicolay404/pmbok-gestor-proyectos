<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\WorkLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Registro de trabajo de una tarea: horas y monto en centavos (spec 007, data-model.md, research R4).
 * La suma de los montos de una tarea es su costo real.
 *
 * @property string $id
 * @property string $task_id
 * @property Carbon $worked_on
 * @property array{id: string, name: string} $member
 * @property float $hours
 * @property int $amount_cents
 * @property string|null $note
 * @property string|null $created_by
 * @property string|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class WorkLog extends Model implements ProjectScoped
{
    use BelongsToProject;

    /** @use HasFactory<WorkLogFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'work_logs';

    /**
     * @var list<string>
     */
    protected $fillable = ['project_id', 'task_id', 'worked_on', 'member', 'hours', 'amount_cents', 'note', 'created_by', 'updated_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['worked_on' => 'date', 'hours' => 'float', 'amount_cents' => 'integer'];
    }
}
