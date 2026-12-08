<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\EvmSnapshotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Corte formal guardado de valor ganado (EVM) a una fecha de corte (spec 008, data-model.md).
 *
 * @property string $id
 * @property string $project_id
 * @property Carbon $cut_off_date
 * @property string|null $note
 * @property int $bac_cents
 * @property int $pv_cents
 * @property int $ev_cents
 * @property int $ac_cents
 * @property int $cv_cents
 * @property int $sv_cents
 * @property float|null $cpi
 * @property float|null $spi
 * @property int|null $eac_cents
 * @property int|null $etc_cents
 * @property int|null $vac_cents
 * @property string|null $cpi_status
 * @property string|null $spi_status
 * @property string|null $overall_status
 * @property array<string, int|null> $baseline_versions
 * @property list<array<string, mixed>> $activities
 * @property int $unlinked_actual_cost_cents
 * @property string $recorded_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class EvmSnapshot extends Model implements ProjectScoped
{
    use BelongsToProject;

    /** @use HasFactory<EvmSnapshotFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'evm_snapshots';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'cut_off_date',
        'note',
        'bac_cents',
        'pv_cents',
        'ev_cents',
        'ac_cents',
        'cv_cents',
        'sv_cents',
        'cpi',
        'spi',
        'eac_cents',
        'etc_cents',
        'vac_cents',
        'cpi_status',
        'spi_status',
        'overall_status',
        'baseline_versions',
        'activities',
        'unlinked_actual_cost_cents',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cut_off_date' => 'date',
            'bac_cents' => 'integer',
            'pv_cents' => 'integer',
            'ev_cents' => 'integer',
            'ac_cents' => 'integer',
            'cv_cents' => 'integer',
            'sv_cents' => 'integer',
            'unlinked_actual_cost_cents' => 'integer',
        ];
    }
}
