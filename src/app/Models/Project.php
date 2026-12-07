<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Enums\Phase;
use App\Enums\ProjectStatus;
use Database\Factories\ProjectFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\UpdateResult;

/**
 * Proyecto: raíz del agregado del motor de fases (ADR-004, data-model.md).
 * Los entregables y el historial de fases se embeben para que cada paso sea una sola escritura atómica.
 *
 * @property string $id
 * @property string $name
 * @property string|null $description
 * @property Carbon $planned_start
 * @property Carbon $planned_end
 * @property string|null $manager_id
 * @property Phase $current_phase
 * @property ProjectStatus $status
 * @property string|null $status_reason
 * @property int $version
 * @property list<array<string, mixed>> $deliverables
 * @property list<array<string, mixed>> $phase_transitions
 * @property string|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $manager
 */
class Project extends Model implements ProjectScoped
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'projects';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'planned_start',
        'planned_end',
        'manager_id',
        'current_phase',
        'status',
        'status_reason',
        'version',
        'deliverables',
        'phase_transitions',
        'created_by',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'current_phase' => 'initiation',
        'status' => 'active',
        'version' => 1,
        'deliverables' => [],
        'phase_transitions' => [],
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'planned_start' => 'date',
            'planned_end' => 'date',
            'current_phase' => Phase::class,
            'status' => ProjectStatus::class,
            'version' => 'integer',
        ];
    }

    public function getProjectId(): string
    {
        return (string) $this->getKey();
    }

    public function getProjectManagerId(): ?string
    {
        return $this->manager_id !== null ? (string) $this->manager_id : null;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /**
     * Entregables de una fase, en su orden de presentación.
     *
     * @return list<array<string, mixed>>
     */
    public function deliverablesFor(Phase $phase): array
    {
        $items = array_values(array_filter(
            $this->deliverables ?? [],
            static fn (array $item): bool => ($item['phase'] ?? null) === $phase->value,
        ));

        usort($items, static fn (array $a, array $b): int => ((int) ($a['order'] ?? 0)) <=> ((int) ($b['order'] ?? 0)));

        return $items;
    }

    /**
     * Entregables obligatorios pendientes de una fase (por defecto, la actual).
     *
     * @return list<array<string, mixed>>
     */
    public function missingMandatory(?Phase $phase = null): array
    {
        return array_values(array_filter(
            $this->deliverablesFor($phase ?? $this->current_phase),
            static fn (array $item): bool => ($item['mandatory'] ?? false) === true && ($item['status'] ?? 'pending') === 'pending',
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function mandatoryFor(Phase $phase): array
    {
        return array_values(array_filter(
            $this->deliverablesFor($phase),
            static fn (array $item): bool => ($item['mandatory'] ?? false) === true,
        ));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findDeliverable(string $deliverableId): ?array
    {
        foreach ($this->deliverables ?? [] as $item) {
            if (($item['id'] ?? null) === $deliverableId) {
                return $item;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findTransition(string $transitionId): ?array
    {
        foreach ($this->phase_transitions ?? [] as $item) {
            if (($item['id'] ?? null) === $transitionId) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Registros del historial que salen de una fase o llegan a ella, del más reciente al más antiguo.
     *
     * @return list<array<string, mixed>>
     */
    public function transitionsFor(Phase $phase): array
    {
        $items = array_values(array_filter(
            $this->phase_transitions ?? [],
            static fn (array $item): bool => ($item['from_phase'] ?? null) === $phase->value || ($item['to_phase'] ?? null) === $phase->value,
        ));

        return array_reverse($items);
    }

    /**
     * Estado de una fase en el indicador del ciclo de vida: completada, actual o bloqueada (FR-016).
     */
    public function phaseState(Phase $phase): string
    {
        if ($phase === $this->current_phase) {
            return $this->status === ProjectStatus::Closed ? 'completed' : 'current';
        }

        return $phase->isBefore($this->current_phase) ? 'completed' : 'locked';
    }

    /**
     * Aplica una actualización condicional sobre este documento. Devuelve true si se modificó.
     *
     * @param  array<string, mixed>  $filter  Condiciones adicionales al `_id`.
     * @param  array<string, mixed>  $update  Operadores de MongoDB (`$set`, `$inc`, `$push`, `$pull`).
     */
    public function applyAtomicUpdate(array $filter, array $update): bool
    {
        $update['$set'] = array_merge($update['$set'] ?? [], ['updated_at' => new UTCDateTime(now())]);
        $filter = array_merge(['_id' => new ObjectId((string) $this->getKey())], $filter);

        /** @var UpdateResult $result */
        $result = self::raw(static fn (Collection $collection): UpdateResult => $collection->updateOne($filter, $update));

        return $result->getModifiedCount() === 1;
    }

    /**
     * Convierte una fecha guardada en un subdocumento (UTCDateTime, cadena o Carbon) a Carbon.
     */
    public static function toCarbon(mixed $value): ?Carbon
    {
        return match (true) {
            $value instanceof UTCDateTime => Carbon::instance($value->toDateTime())->setTimezone(config('app.timezone')),
            $value instanceof DateTimeInterface => Carbon::instance($value),
            is_string($value) && $value !== '' => Carbon::parse($value),
            default => null,
        };
    }
}
