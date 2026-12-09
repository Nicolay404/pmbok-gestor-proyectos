<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Configuración global de metas y umbrales de KPIs del CMI completo (spec 010, data-model.md §2.1).
 *
 * @property string $id
 * @property string $code
 * @property string $perspective
 * @property string $direction
 * @property float $target
 * @property float $green_threshold
 * @property float $amber_threshold
 * @property string|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class KpiSetting extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'kpi_settings';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'perspective',
        'direction',
        'target',
        'green_threshold',
        'amber_threshold',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target' => 'float',
            'green_threshold' => 'float',
            'amber_threshold' => 'float',
        ];
    }
}
