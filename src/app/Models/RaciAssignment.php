<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Enums\RaciRole;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\RaciAssignmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Una celda de la matriz RACI: la letra de un miembro sobre un elemento de alcance (FR-018, research R11).
 *
 * @property string $id
 * @property string $scope_item_id
 * @property string $member_id
 * @property RaciRole $role
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class RaciAssignment extends Model implements ProjectScoped
{
    use BelongsToProject;

    /** @use HasFactory<RaciAssignmentFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'raci_assignments';

    /**
     * @var list<string>
     */
    protected $fillable = ['project_id', 'scope_item_id', 'member_id', 'role'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['role' => RaciRole::class];
    }
}
