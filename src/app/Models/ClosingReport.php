<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\ClosingReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Versión inmutable del informe final de cierre (spec 009, data-model.md). Las cifras quedan congeladas al guardar.
 *
 * @property string $id
 * @property string $project_id
 * @property int $version
 * @property string $conclusion
 * @property array<string, mixed> $figures
 * @property Carbon $report_date
 * @property string|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ClosingReport extends Model implements ProjectScoped
{
    use BelongsToProject;

    /** @use HasFactory<ClosingReportFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'closing_reports';

    /**
     * @var list<string>
     */
    protected $fillable = ['project_id', 'version', 'conclusion', 'figures', 'report_date', 'created_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['version' => 'integer', 'report_date' => 'datetime'];
    }
}
