<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Diseño predeterminado de tablero e indicadores obligatorios por alcance y rol (spec 010, data-model.md §2.2).
 *
 * @property string $id
 * @property string $scope
 * @property string $role
 * @property list<array{id: string, visible: bool, span: int, order: int}> $layout
 * @property list<string> $mandatory_widget_ids
 * @property string|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class DashboardDefault extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'dashboard_defaults';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'scope',
        'role',
        'layout',
        'mandatory_widget_ids',
        'updated_by',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'layout' => [],
        'mandatory_widget_ids' => [],
    ];
}
