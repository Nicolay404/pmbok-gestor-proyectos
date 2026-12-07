<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Enums\RiskLevel;
use App\Enums\RiskResponseStrategy;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\RiskFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Riesgo del proyecto (FR-019). La severidad es probabilidad por impacto y se guarda para poder ordenar con un índice.
 *
 * @property string $id
 * @property string $description
 * @property string $category_id
 * @property string $category_name
 * @property int $probability
 * @property int $impact
 * @property int $severity
 * @property RiskResponseStrategy $response_strategy
 * @property string $response_plan
 * @property array{type: string, id: string, name: string} $owner
 * @property string|null $created_by
 * @property string|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read RiskLevel $level
 */
class Risk extends Model implements ProjectScoped
{
    use BelongsToProject;

    /** @use HasFactory<RiskFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'risks';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id', 'description', 'category_id', 'category_name', 'probability', 'impact', 'severity',
        'response_strategy', 'response_plan', 'owner', 'created_by', 'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'probability' => 'integer',
            'impact' => 'integer',
            'severity' => 'integer',
            'response_strategy' => RiskResponseStrategy::class,
        ];
    }

    /**
     * Severidad de un par de probabilidad e impacto (de 1 a 5 cada uno).
     */
    public static function severityFor(int $probability, int $impact): int
    {
        return $probability * $impact;
    }

    /**
     * @return Attribute<RiskLevel, never>
     */
    protected function level(): Attribute
    {
        return Attribute::get(fn (): RiskLevel => RiskLevel::fromSeverity($this->severity));
    }
}
