<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\KpiSnapshotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Corte histórico consolidado de los 13 KPIs del Balanced Scorecard de un proyecto (spec 010, data-model.md §2.5).
 *
 * @property string $id
 * @property string $project_id
 * @property Carbon $cut_off_date
 * @property string|null $note
 * @property array<string, float|int|null> $metrics
 * @property float $health_score
 * @property string $recorded_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class KpiSnapshot extends Model implements ProjectScoped
{
    use BelongsToProject;

    /** @use HasFactory<KpiSnapshotFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'kpi_snapshots';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'cut_off_date',
        'note',
        'metrics',
        'health_score',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cut_off_date' => 'date',
            'health_score' => 'float',
        ];
    }
}
