<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\TeamMemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Miembro del equipo del proyecto (FR-017). Es un dato del proyecto, no un usuario del sistema (ADR-002 D2).
 *
 * @property string $id
 * @property string $name
 * @property string $role
 * @property string|null $email
 * @property int $allocation
 * @property Carbon $joined_on
 * @property Carbon|null $left_on
 * @property string|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class TeamMember extends Model implements ProjectScoped
{
    use BelongsToProject;

    /** @use HasFactory<TeamMemberFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'team_members';

    /**
     * @var list<string>
     */
    protected $fillable = ['project_id', 'name', 'role', 'email', 'allocation', 'joined_on', 'left_on', 'created_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['allocation' => 'integer', 'joined_on' => 'date', 'left_on' => 'date'];
    }

    /**
     * Un miembro con baja no recibe asignaciones nuevas (FR-017).
     */
    public function hasLeft(): bool
    {
        return $this->left_on !== null;
    }
}
