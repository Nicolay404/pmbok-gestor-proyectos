<?php

namespace Database\Factories;

use App\Enums\DeliveryStatus;
use App\Models\DeliveryItem;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;
use MongoDB\BSON\ObjectId;

/**
 * @extends Factory<DeliveryItem>
 */
class DeliveryItemFactory extends Factory
{
    /**
     * Entregable presentado ayer, sin decisión.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => fn (): string => (string) Project::factory()->create()->getKey(),
            'scope_item_id' => (string) new ObjectId,
            'status' => DeliveryStatus::Presented->value,
            'history' => [self::event('presented')],
        ];
    }

    public function forProject(Project $project, string $scopeItemId): static
    {
        return $this->state(fn (): array => ['project_id' => (string) $project->getKey(), 'scope_item_id' => $scopeItemId]);
    }

    public function accepted(): static
    {
        return $this->state(fn (): array => [
            'status' => DeliveryStatus::Accepted->value,
            'history' => [self::event('presented'), self::event('accepted', ['stakeholder' => ['id' => (string) new ObjectId, 'name' => 'María Torres']])],
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function event(string $kind, array $overrides = []): array
    {
        return array_merge([
            'id' => (string) new ObjectId,
            'kind' => $kind,
            'on' => now()->subDay()->toDateString(),
            'by' => null,
            'stakeholder' => null,
            'reason' => null,
        ], $overrides);
    }
}
