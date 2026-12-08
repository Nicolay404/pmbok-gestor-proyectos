<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Models\Concerns\BelongsToProject;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Declaración explícita de "Sin solicitudes de cambio pendientes" (spec 008, FR-016).
 *
 * @property string $id
 * @property string $project_id
 * @property string $declared_by
 * @property Carbon $declared_at
 */
class ChangeDeclaration extends Model implements ProjectScoped
{
    use BelongsToProject;

    protected $connection = 'mongodb';

    protected $table = 'change_declarations';

    /**
     * @var list<string>
     */
    protected $fillable = ['project_id', 'declared_by', 'declared_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['declared_at' => 'datetime'];
    }
}
