<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Enums\StakeholderQuadrant;
use App\Enums\StakeholderStatus;
use App\Models\Concerns\AppliesAtomicUpdates;
use Database\Factories\StakeholderFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Interesado del proyecto (FR-001 a FR-003b). Artefacto en su propia colección (contrato del motor, regla 3).
 *
 * @property string $id
 * @property string $project_id
 * @property string $name
 * @property string $role
 * @property string|null $organization
 * @property string|null $email
 * @property int $power
 * @property int $interest
 * @property string $engagement_strategy
 * @property StakeholderStatus $status
 * @property Carbon|null $deactivated_on
 * @property string|null $deactivation_reason
 * @property bool $used
 * @property string|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read StakeholderQuadrant $quadrant
 * @property-read Project|null $project
 */
class Stakeholder extends Model implements ProjectScoped
{
    use AppliesAtomicUpdates;

    /** @use HasFactory<StakeholderFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'stakeholders';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'name',
        'role',
        'organization',
        'email',
        'power',
        'interest',
        'engagement_strategy',
        'status',
        'deactivated_on',
        'deactivation_reason',
        'used',
        'created_by',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
        'used' => false,
        'deactivated_on' => null,
        'deactivation_reason' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'power' => 'integer',
            'interest' => 'integer',
            'status' => StakeholderStatus::class,
            'deactivated_on' => 'date',
            'used' => 'boolean',
        ];
    }

    public function getProjectId(): string
    {
        return (string) $this->project_id;
    }

    public function getProjectManagerId(): ?string
    {
        return $this->project?->getProjectManagerId();
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function isActive(): bool
    {
        return $this->status === StakeholderStatus::Active;
    }

    /**
     * @return Attribute<StakeholderQuadrant, never>
     */
    protected function quadrant(): Attribute
    {
        return Attribute::get(fn (): StakeholderQuadrant => StakeholderQuadrant::fromLevels($this->power, $this->interest));
    }
}
