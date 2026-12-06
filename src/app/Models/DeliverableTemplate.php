<?php

namespace App\Models;

use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use Database\Factories\DeliverableTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Entregable tipo de una fase (data-model.md, colección `deliverable_templates`).
 *
 * @property string $id
 * @property string $key
 * @property Phase $phase
 * @property string $name
 * @property string|null $description
 * @property list<string> $domains
 * @property bool $mandatory
 * @property bool $active
 * @property int $order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class DeliverableTemplate extends Model
{
    /** @use HasFactory<DeliverableTemplateFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'deliverable_templates';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'phase',
        'name',
        'description',
        'domains',
        'mandatory',
        'active',
        'order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'phase' => Phase::class,
            'mandatory' => 'boolean',
            'active' => 'boolean',
            'order' => 'integer',
        ];
    }

    /**
     * @return list<PerformanceDomain>
     */
    public function domainEnums(): array
    {
        return array_values(array_filter(array_map(
            static fn (string $domain): ?PerformanceDomain => PerformanceDomain::tryFrom($domain),
            $this->domains ?? [],
        )));
    }
}
