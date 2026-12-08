<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Enums\LessonCategory;
use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\LessonLearnedFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Lección aprendida registrada durante el proyecto (spec 008, FR-019 y FR-020).
 *
 * @property string $id
 * @property string $project_id
 * @property string $title
 * @property PerformanceDomain $domain
 * @property Phase $phase
 * @property LessonCategory $category
 * @property string $situation
 * @property string $recommendation
 * @property Carbon $recorded_on
 * @property string|null $created_by
 * @property string|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class LessonLearned extends Model implements ProjectScoped
{
    use BelongsToProject;

    /** @use HasFactory<LessonLearnedFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'lessons_learned';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'title',
        'domain',
        'phase',
        'category',
        'situation',
        'recommendation',
        'recorded_on',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'domain' => PerformanceDomain::class,
            'phase' => Phase::class,
            'category' => LessonCategory::class,
            'recorded_on' => 'date',
        ];
    }
}
