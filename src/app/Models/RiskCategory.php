<?php

namespace App\Models;

use Database\Factories\RiskCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Categoría de riesgo del catálogo que mantiene el Superadmin (FR-020). Es global: no pertenece a un proyecto.
 *
 * @property string $id
 * @property string $name
 * @property string $name_key
 * @property bool $active
 * @property int $order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class RiskCategory extends Model
{
    /** @use HasFactory<RiskCategoryFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'risk_categories';

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'name_key', 'active', 'order'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['active' => 'boolean', 'order' => 'integer'];
    }

    /**
     * Nombre en minúsculas, sin tildes y con espacios simples: sostiene el índice único (data-model.md).
     */
    public static function keyFor(string $name): string
    {
        return Str::of($name)->ascii()->lower()->squish()->toString();
    }
}
