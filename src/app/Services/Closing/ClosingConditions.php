<?php

namespace App\Services\Closing;

use App\Enums\ChangeRequestStatus;
use App\Enums\DeliveryStatus;
use App\Models\Project;
use App\Services\ChangeRequestService;
use App\Services\DeliveryService;
use App\Services\IncidentService;

/**
 * Condiciones de cierre del proyecto (spec 009, FR-001 a FR-003). Se calculan en cada consulta a partir de los datos
 * vigentes de las specs 007 y 008; no se guarda nada. Los incidentes abiertos solo advierten.
 */
class ClosingConditions
{
    public function __construct(
        private readonly DeliveryService $deliveries,
        private readonly ChangeRequestService $changes,
        private readonly IncidentService $incidents,
    ) {}

    /**
     * @return array{
     *     deliveries: array{met: bool, total: int, accepted: int, pending: list<array{label: string, status: string}>, link: string},
     *     changes: array{met: bool, pending: list<array{code: string, title: string}>, link: string},
     *     incidents: array{warning: bool, open: int, link: string},
     *     can_close: bool
     * }
     */
    public function forProject(Project $project): array
    {
        $items = $this->deliveries->items($project);
        $pendingDeliveries = [];
        $accepted = 0;

        foreach ($items as $item) {
            if ($item['status'] === DeliveryStatus::Accepted) {
                $accepted++;

                continue;
            }

            $pendingDeliveries[] = ['label' => $item['label'], 'status' => $item['status']->label()];
        }

        $pendingChanges = $this->changes->forProject($project, ChangeRequestStatus::Pending->value)
            ->map(fn ($request): array => ['code' => $request->code, 'title' => $request->title])
            ->values()
            ->all();

        $open = $this->incidents->unresolvedCount($project);
        $deliveriesMet = $pendingDeliveries === [];
        $changesMet = $pendingChanges === [];

        return [
            'deliveries' => [
                'met' => $deliveriesMet,
                'total' => count($items),
                'accepted' => $accepted,
                'pending' => $pendingDeliveries,
                'link' => route('deliveries.index', $project),
            ],
            'changes' => [
                'met' => $changesMet,
                'pending' => $pendingChanges,
                'link' => route('changes.index', $project),
            ],
            'incidents' => [
                'warning' => $open > 0,
                'open' => $open,
                'link' => route('incidents.index', $project),
            ],
            'can_close' => $deliveriesMet && $changesMet,
        ];
    }
}
