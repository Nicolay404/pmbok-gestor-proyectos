<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Enums\ChangeRequestStatus;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\ChangeRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Solicitud formal de cambio sobre alcance, cronograma o costo (spec 008, data-model.md).
 *
 * @property string $id
 * @property string $project_id
 * @property int $sequence
 * @property string $code
 * @property string $title
 * @property string $description
 * @property string $justification
 * @property list<string> $affected_baselines
 * @property array{scope: string, schedule: string, cost: string} $impact
 * @property array<string, array<string, mixed>> $proposed_changes
 * @property ChangeRequestStatus $status
 * @property array<string, mixed>|null $decision
 * @property array<string, int> $resulting_baselines
 * @property string|null $created_by
 * @property string|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ChangeRequest extends Model implements ProjectScoped
{
    use BelongsToProject;

    /** @use HasFactory<ChangeRequestFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'change_requests';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'sequence',
        'code',
        'title',
        'description',
        'justification',
        'affected_baselines',
        'impact',
        'proposed_changes',
        'status',
        'decision',
        'resulting_baselines',
        'created_by',
        'updated_by',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'decision' => null,
        'resulting_baselines' => [],
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'status' => ChangeRequestStatus::class,
        ];
    }

    public function isPending(): bool
    {
        return $this->status === ChangeRequestStatus::Pending;
    }
}
