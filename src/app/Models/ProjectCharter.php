<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Enums\CharterStatus;
use App\Models\Concerns\AppliesAtomicUpdates;
use Database\Factories\ProjectCharterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Acta de constitución del proyecto (FR-008 a FR-014). Un documento por proyecto con su historial embebido,
 * para que cambiar el estado y registrar la decisión sean una sola escritura (research R2).
 *
 * @property string $id
 * @property string $project_id
 * @property string|null $objective
 * @property string|null $business_justification
 * @property string|null $high_level_scope
 * @property int|null $preliminary_budget_cents
 * @property Carbon|null $preliminary_start
 * @property Carbon|null $preliminary_end
 * @property string|null $sponsor_id
 * @property list<string> $assumptions
 * @property list<string> $constraints
 * @property CharterStatus $status
 * @property int $version
 * @property list<array<string, mixed>> $history
 * @property string|null $created_by
 * @property string|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Project|null $project
 * @property-read Stakeholder|null $sponsor
 */
class ProjectCharter extends Model implements ProjectScoped
{
    use AppliesAtomicUpdates;

    /** @use HasFactory<ProjectCharterFactory> */
    use HasFactory;

    /**
     * Campos obligatorios para registrar la decisión del sponsor, con su etiqueta visible (FR-011).
     */
    public const array REQUIRED_FIELDS = [
        'objective' => 'Objetivo',
        'business_justification' => 'Justificación del negocio',
        'high_level_scope' => 'Alcance de alto nivel',
        'preliminary_budget_cents' => 'Presupuesto preliminar',
        'preliminary_start' => 'Fecha de inicio preliminar',
        'preliminary_end' => 'Fecha de fin preliminar',
        'sponsor_id' => 'Sponsor',
        'assumptions' => 'Supuestos',
        'constraints' => 'Restricciones',
    ];

    protected $connection = 'mongodb';

    protected $table = 'project_charters';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'objective',
        'business_justification',
        'high_level_scope',
        'preliminary_budget_cents',
        'preliminary_start',
        'preliminary_end',
        'sponsor_id',
        'assumptions',
        'constraints',
        'status',
        'version',
        'history',
        'created_by',
        'updated_by',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'version' => 1,
        'assumptions' => [],
        'constraints' => [],
        'history' => [],
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'preliminary_budget_cents' => 'integer',
            'preliminary_start' => 'date',
            'preliminary_end' => 'date',
            'status' => CharterStatus::class,
            'version' => 'integer',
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

    /**
     * @return BelongsTo<Stakeholder, $this>
     */
    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(Stakeholder::class, 'sponsor_id');
    }

    public function isApproved(): bool
    {
        return $this->status === CharterStatus::Approved;
    }

    /**
     * Etiquetas de los campos obligatorios que faltan para registrar la decisión (FR-011).
     *
     * @return list<string>
     */
    public function missingFields(): array
    {
        $missing = [];

        foreach (self::REQUIRED_FIELDS as $field => $label) {
            $value = $this->getAttribute($field);

            if ($value === null || $value === '' || $value === []) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findEvent(string $eventId): ?array
    {
        foreach ($this->history ?? [] as $event) {
            if (($event['id'] ?? null) === $eventId) {
                return $event;
            }
        }

        return null;
    }
}
