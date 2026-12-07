<?php

namespace Database\Factories;

use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use MongoDB\BSON\ObjectId;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Proyecto '.fake()->unique()->numerify('###'),
            'description' => fake()->sentence(),
            'planned_start' => now()->startOfDay(),
            'planned_end' => now()->addMonths(6)->startOfDay(),
            'manager_id' => fn (): string => (string) User::factory()->manager()->create()->getKey(),
            'current_phase' => Phase::Initiation->value,
            'status' => ProjectStatus::Active->value,
            'version' => 1,
            'deliverables' => [],
            'phase_transitions' => [],
        ];
    }

    public function managedBy(User $manager): static
    {
        return $this->state(fn (): array => ['manager_id' => (string) $manager->getKey()]);
    }

    public function inPhase(Phase $phase): static
    {
        return $this->state(fn (): array => ['current_phase' => $phase->value]);
    }

    public function withStatus(ProjectStatus $status): static
    {
        return $this->state(fn (): array => ['status' => $status->value]);
    }

    /**
     * @param  list<array<string, mixed>>  $deliverables
     */
    public function withDeliverables(array $deliverables): static
    {
        return $this->state(fn (): array => ['deliverables' => $deliverables]);
    }

    /**
     * Construye un subdocumento de entregable para los tests (data-model.md, ProjectDeliverable).
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function deliverable(Phase $phase, bool $mandatory = true, string $status = 'pending', array $overrides = []): array
    {
        return array_merge([
            'id' => (string) new ObjectId,
            'key' => null,
            'template_id' => null,
            'origin' => 'template',
            'phase' => $phase->value,
            'name' => 'Entregable '.fake()->unique()->numerify('###'),
            'description' => '',
            'domains' => [PerformanceDomain::Planning->value],
            'mandatory' => $mandatory,
            'order' => 1,
            'status' => $status,
            'evidence' => $status === 'completed' ? ['type' => 'link', 'url' => 'https://ejemplo.test/doc'] : null,
            'comment' => null,
            'completed_by' => null,
            'completed_at' => null,
            'added_by' => null,
        ], $overrides);
    }
}
