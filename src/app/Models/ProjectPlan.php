<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Enums\DevelopmentApproach;
use App\Enums\PlanStatus;
use App\Models\Concerns\AppliesAtomicUpdates;
use Database\Factories\ProjectPlanFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Plan del proyecto: enfoque, alcance, cronograma y presupuesto en un solo documento (research R1, ADR-006).
 * Las tres listas embebidas se validan y se escriben juntas con una actualización condicional por versión.
 *
 * @property string $id
 * @property string $project_id
 * @property DevelopmentApproach|null $approach
 * @property string|null $approach_rationale
 * @property array{included: string|null, excluded: string|null} $scope_statement
 * @property list<array<string, mixed>> $scope_items
 * @property list<array<string, mixed>> $activities
 * @property list<array<string, mixed>> $budget_lines
 * @property PlanStatus $status
 * @property int $version
 * @property int $baseline_version
 * @property Carbon|null $freezing_at
 * @property Carbon|null $frozen_at
 * @property string|null $frozen_by_transition_id
 * @property string|null $created_by
 * @property string|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Project|null $project
 */
class ProjectPlan extends Model implements ProjectScoped
{
    use AppliesAtomicUpdates;

    /** @use HasFactory<ProjectPlanFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'project_plans';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'approach',
        'approach_rationale',
        'scope_statement',
        'scope_items',
        'activities',
        'budget_lines',
        'status',
        'version',
        'baseline_version',
        'freezing_at',
        'frozen_at',
        'frozen_by_transition_id',
        'created_by',
        'updated_by',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'approach' => null,
        'approach_rationale' => null,
        'scope_statement' => ['included' => null, 'excluded' => null],
        'scope_items' => [],
        'activities' => [],
        'budget_lines' => [],
        'status' => 'open',
        'version' => 1,
        'baseline_version' => 0,
        'freezing_at' => null,
        'frozen_at' => null,
        'frozen_by_transition_id' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'approach' => DevelopmentApproach::class,
            'status' => PlanStatus::class,
            'version' => 'integer',
            'baseline_version' => 'integer',
            'freezing_at' => 'datetime',
            'frozen_at' => 'datetime',
        ];
    }

    public function getProjectId(): string
    {
        return (string) $this->project_id;
    }

    public function getProjectManagerId(): ?string
    {
        return $this->project?->getProjectManagerId();
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function isOpen(): bool
    {
        return $this->status === PlanStatus::Open;
    }

    public function isFrozen(): bool
    {
        return $this->status === PlanStatus::Frozen;
    }

    /**
     * Actividades con las fechas ya como Carbon, para las reglas del cronograma y el Gantt.
     *
     * @return list<array<string, mixed>>
     */
    public function activityRows(): array
    {
        return array_map(static function (array $row): array {
            $row['start'] = Project::toCarbon($row['start'] ?? null);
            $row['end'] = Project::toCarbon($row['end'] ?? null);
            $row['predecessor_ids'] = array_values($row['predecessor_ids'] ?? []);

            return $row;
        }, $this->activities ?? []);
    }

    /**
     * Convierte las actividades de vuelta al formato guardado (fechas como UTCDateTime).
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    public static function storeActivities(array $rows): array
    {
        return array_map(static function (array $row): array {
            foreach (['start', 'end'] as $key) {
                if ($row[$key] instanceof DateTimeInterface) {
                    $row[$key] = new UTCDateTime(Carbon::instance($row[$key])->startOfDay());
                }
            }

            return $row;
        }, $rows);
    }
}
