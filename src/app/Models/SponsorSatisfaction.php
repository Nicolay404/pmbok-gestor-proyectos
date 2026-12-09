<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\SponsorSatisfactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Evaluación formal de satisfacción del sponsor (1 a 5) vinculada al proyecto (spec 010, data-model.md §2.3).
 *
 * @property string $id
 * @property string $project_id
 * @property string $stakeholder_id
 * @property string $stakeholder_name
 * @property string|null $stakeholder_role
 * @property int $score
 * @property Carbon $evaluated_on
 * @property string $context
 * @property string|null $comment
 * @property string $recorded_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class SponsorSatisfaction extends Model implements ProjectScoped
{
    use BelongsToProject;

    /** @use HasFactory<SponsorSatisfactionFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'sponsor_satisfactions';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'stakeholder_id',
        'stakeholder_name',
        'stakeholder_role',
        'score',
        'evaluated_on',
        'context',
        'comment',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'evaluated_on' => 'date',
        ];
    }
}
