<?php

namespace App\Models;

use App\Contracts\ProjectScoped;
use App\Enums\DeliveryStatus;
use App\Models\Concerns\BelongsToProject;
use Database\Factories\DeliveryItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Entregable presentado al menos una vez (spec 007, data-model.md y research R5). El historial de presentaciones y
 * decisiones va embebido, de más antiguo a más reciente. Un entregable que aún no se presentó no tiene documento: se deriva
 * del plan y de las tareas.
 *
 * @property string $id
 * @property string $scope_item_id
 * @property DeliveryStatus $status
 * @property list<array{id: string, kind: string, on: Carbon|string, by: string|null, stakeholder: array{id: string, name: string}|null, reason: string|null}> $history
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class DeliveryItem extends Model implements ProjectScoped
{
    use BelongsToProject;

    /** @use HasFactory<DeliveryItemFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'delivery_items';

    /**
     * @var list<string>
     */
    protected $fillable = ['project_id', 'scope_item_id', 'status', 'history'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => DeliveryStatus::class];
    }
}
