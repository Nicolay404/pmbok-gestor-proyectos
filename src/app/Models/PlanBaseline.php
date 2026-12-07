<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Enums\BaselineKind;
use Database\Factories\PlanBaselineFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Versión congelada de una línea base (alcance, cronograma o costo). De solo anexado (research R4, ADR-006).
 *
 * @property string $id
 * @property string $project_id
 * @property BaselineKind $kind
 * @property int $version
 * @property array<string, mixed> $snapshot
 * @property array<string, mixed> $source
 * @property string|null $frozen_by
 * @property Carbon|null $frozen_at
 * @property-read Project|null $project
 */
class PlanBaseline extends Model implements ProjectScoped
{
    /** @use HasFactory<PlanBaselineFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'plan_baselines';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'kind',
        'version',
        'snapshot',
        'source',
        'frozen_by',
        'frozen_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => BaselineKind::class,
            'version' => 'integer',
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
}
