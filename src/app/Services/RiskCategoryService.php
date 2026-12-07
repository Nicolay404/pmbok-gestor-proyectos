<?php

namespace App\Services;

use App\Exceptions\Planning\DuplicateRiskCategory;
use App\Models\RiskCategory;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Catálogo de categorías de riesgo del Superadmin (FR-020). Una categoría desactivada no se ofrece en riesgos nuevos;
 * los riesgos existentes conservan su propia copia del nombre.
 */
class RiskCategoryService
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @return Collection<int, RiskCategory>
     */
    public function all(): Collection
    {
        return RiskCategory::query()->orderBy('order')->orderBy('name')->get()->values();
    }

    /**
     * Categorías que se ofrecen en riesgos nuevos.
     *
     * @return Collection<int, RiskCategory>
     */
    public function active(): Collection
    {
        return RiskCategory::query()->where('active', true)->orderBy('order')->orderBy('name')->get()->values();
    }

    /**
     * @throws DuplicateRiskCategory
     */
    public function create(string $name, User $actor): RiskCategory
    {
        $name = trim($name);
        $this->ensureUnique($name, null);

        $category = RiskCategory::query()->create([
            'name' => $name,
            'name_key' => RiskCategory::keyFor($name),
            'active' => true,
            'order' => ((int) RiskCategory::query()->max('order')) + 1,
        ]);

        $this->audit->record('risk_category.created', 'risk_category', (string) $category->getKey(), null, $this->auditView($category), $actor);

        return $category;
    }

    /**
     * @throws DuplicateRiskCategory
     */
    public function rename(RiskCategory $category, string $name, User $actor): RiskCategory
    {
        $name = trim($name);
        $this->ensureUnique($name, $category);
        $before = $this->auditView($category);

        $category->fill(['name' => $name, 'name_key' => RiskCategory::keyFor($name)])->save();

        $this->audit->record('risk_category.updated', 'risk_category', (string) $category->getKey(), $before, $this->auditView($category), $actor);

        return $category;
    }

    public function deactivate(RiskCategory $category, User $actor): RiskCategory
    {
        return $this->setActive($category, false, 'risk_category.deactivated', $actor);
    }

    public function reactivate(RiskCategory $category, User $actor): RiskCategory
    {
        return $this->setActive($category, true, 'risk_category.reactivated', $actor);
    }

    private function setActive(RiskCategory $category, bool $active, string $action, User $actor): RiskCategory
    {
        $before = $this->auditView($category);
        $category->fill(['active' => $active])->save();

        $this->audit->record($action, 'risk_category', (string) $category->getKey(), $before, $this->auditView($category), $actor);

        return $category;
    }

    /**
     * @throws DuplicateRiskCategory
     */
    private function ensureUnique(string $name, ?RiskCategory $except): void
    {
        $query = RiskCategory::query()->where('name_key', RiskCategory::keyFor($name));

        if ($except !== null) {
            $query->where('_id', '!=', $except->getKey());
        }

        if ($query->exists()) {
            throw new DuplicateRiskCategory;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function auditView(RiskCategory $category): array
    {
        return ['name' => $category->name, 'active' => $category->active, 'order' => $category->order];
    }
}
