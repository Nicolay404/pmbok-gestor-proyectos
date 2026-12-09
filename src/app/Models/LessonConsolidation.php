<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\LessonConsolidationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Confirmación de que las lecciones del proyecto fueron revisadas antes del cierre (spec 009, data-model.md).
 *
 * @property string $id
 * @property string $project_id
 * @property int $lessons_count
 * @property string $confirmed_by
 * @property Carbon $confirmed_at
 */
class LessonConsolidation extends Model implements ProjectScoped
{
    use BelongsToProject;

    /** @use HasFactory<LessonConsolidationFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'lesson_consolidations';

    /**
     * @var list<string>
     */
    protected $fillable = ['project_id', 'lessons_count', 'confirmed_by', 'confirmed_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['lessons_count' => 'integer', 'confirmed_at' => 'datetime'];
    }
}
