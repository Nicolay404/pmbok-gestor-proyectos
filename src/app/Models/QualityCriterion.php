<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\QualityCriterionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Criterio de calidad y de aceptación (FR-022). Sin `scope_item_id` aplica al proyecto en general.
 *
 * @property string $id
 * @property string|null $scope_item_id
 * @property string $description
 * @property string $metric
 * @property string $verification_method
 * @property string|null $created_by
 * @property string|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class QualityCriterion extends Model implements ProjectScoped
{
    use BelongsToProject;

    /** @use HasFactory<QualityCriterionFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'quality_criteria';

    /**
     * @var list<string>
     */
    protected $fillable = ['project_id', 'scope_item_id', 'description', 'metric', 'verification_method', 'created_by', 'updated_by'];
}
