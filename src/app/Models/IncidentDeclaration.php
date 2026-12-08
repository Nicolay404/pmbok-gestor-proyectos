<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Models\Concerns\BelongsToProject;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Declaración "Sin incidentes por ahora" (spec 007, research R8): una vigente por proyecto, con quién y cuándo. Se elimina
 * al registrar un incidente.
 *
 * @property string $id
 * @property string $declared_by
 * @property Carbon $declared_at
 */
class IncidentDeclaration extends Model implements ProjectScoped
{
    use BelongsToProject;

    protected $connection = 'mongodb';

    protected $table = 'incident_declarations';

    public $timestamps = false;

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
