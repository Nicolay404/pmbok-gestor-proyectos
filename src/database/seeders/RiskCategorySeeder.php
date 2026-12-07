<?php

namespace Database\Seeders;

use App\Models\RiskCategory;
use Illuminate\Database\Seeder;

/**
 * Catálogo inicial de categorías de riesgo (spec 006, FR-020). Idempotente por `name_key`: no duplica ni pisa los
 * cambios que el Superadmin haya hecho al catálogo.
 */
class RiskCategorySeeder extends Seeder
{
    /**
     * @var list<string>
     */
    public const array NAMES = ['Técnico', 'De cronograma', 'De costo', 'De alcance', 'De calidad', 'Organizacional', 'Externo'];

    public function run(): void
    {
        foreach (self::NAMES as $index => $name) {
            RiskCategory::query()->firstOrCreate(
                ['name_key' => RiskCategory::keyFor($name)],
                ['name' => $name, 'active' => true, 'order' => $index + 1],
            );
        }
    }
}
