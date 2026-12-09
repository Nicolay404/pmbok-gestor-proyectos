<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\TrainingRecordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Registro de horas de capacitación del equipo por proyecto (spec 010, ADR-002 D2, data-model.md §2.4).
 *
 * @property string $id
 * @property string $project_id
 * @property string $team_member_id
 * @property string $team_member_name
 * @property string $topic
 * @property float $hours
 * @property Carbon $trained_on
 * @property string|null $notes
 * @property string $recorded_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class TrainingRecord extends Model implements ProjectScoped
{
    use BelongsToProject;

    /** @use HasFactory<TrainingRecordFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'training_records';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'team_member_id',
        'team_member_name',
        'topic',
        'hours',
        'trained_on',
        'notes',
        'recorded_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hours' => 'float',
            'trained_on' => 'date',
        ];
    }
}
