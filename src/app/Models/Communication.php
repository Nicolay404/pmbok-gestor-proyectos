<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Enums\CommunicationFrequency;
use App\Enums\CommunicationMedium;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\CommunicationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Una comunicación del plan de comunicaciones (FR-021).
 *
 * @property string $id
 * @property string $information
 * @property list<string> $stakeholder_ids
 * @property CommunicationFrequency $frequency
 * @property CommunicationMedium $medium
 * @property array{type: string, id: string, name: string} $owner
 * @property string|null $created_by
 * @property string|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Communication extends Model implements ProjectScoped
{
    use BelongsToProject;

    /** @use HasFactory<CommunicationFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'communications';

    /**
     * @var list<string>
     */
    protected $fillable = ['project_id', 'information', 'stakeholder_ids', 'frequency', 'medium', 'owner', 'created_by', 'updated_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['frequency' => CommunicationFrequency::class, 'medium' => CommunicationMedium::class];
    }
}
