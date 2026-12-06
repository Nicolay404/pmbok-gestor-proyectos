<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use MongoDB\Laravel\Connection;

/**
 * Consulta paginada y filtrada de la bitácora de auditoría para el Superadmin.
 */
class AuditQueryService
{
    /**
     * @param  array{actor_id?: string|null, action?: string|null, subject_type?: string|null, date_from?: string|null, date_to?: string|null}  $filters
     * @return LengthAwarePaginator<int, AuditLog>
     */
    public function search(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = AuditLog::query()->orderByDesc('occurred_at');

        if (! empty($filters['actor_id'])) {
            $query->where('actor_id', (string) $filters['actor_id']);
        }

        if (! empty($filters['action'])) {
            $query->where('action', (string) $filters['action']);
        }

        if (! empty($filters['subject_type'])) {
            $query->where('subject_type', (string) $filters['subject_type']);
        }

        if (! empty($filters['date_from'])) {
            $from = Carbon::createFromFormat('Y-m-d', (string) $filters['date_from'], 'UTC');
            if ($from !== null) {
                $query->where('occurred_at', '>=', $from->startOfDay());
            }
        }

        if (! empty($filters['date_to'])) {
            $to = Carbon::createFromFormat('Y-m-d', (string) $filters['date_to'], 'UTC');
            if ($to !== null) {
                $query->where('occurred_at', '<=', $to->endOfDay());
            }
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @return array{actors: Collection<int, User>, actions: list<string>, subjectTypes: list<string>}
     */
    public function filterOptions(): array
    {
        $actors = User::query()->orderBy('name')->get(['_id', 'name', 'email']);

        /** @var Connection $connection */
        $connection = DB::connection('mongodb');
        $collection = $connection->getCollection('audit_logs');

        $actions = array_values(array_filter(
            $collection->distinct('action'),
            static fn (mixed $value): bool => is_string($value) && $value !== '',
        ));
        sort($actions);

        $subjectTypes = array_values(array_filter(
            $collection->distinct('subject_type'),
            static fn (mixed $value): bool => is_string($value) && $value !== '',
        ));
        sort($subjectTypes);

        return [
            'actors' => $actors,
            'actions' => $actions,
            'subjectTypes' => $subjectTypes,
        ];
    }
}
