<?php

namespace App\Models\Concerns;

use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;
use MongoDB\UpdateResult;

/**
 * Actualización condicional de un solo documento, igual que `Project::applyAtomicUpdate()` (ADR-004).
 * La condición va en la propia escritura, así que no hay ventana entre leer y escribir.
 */
trait AppliesAtomicUpdates
{
    /**
     * @param  array<string, mixed>  $filter  Condiciones adicionales al `_id`.
     * @param  array<string, mixed>  $update  Operadores de MongoDB (`$set`, `$inc`, `$push`).
     */
    public function applyAtomicUpdate(array $filter, array $update): bool
    {
        $update['$set'] = array_merge($update['$set'] ?? [], ['updated_at' => new UTCDateTime(now())]);
        $filter = array_merge(['_id' => new ObjectId((string) $this->getKey())], $filter);

        /** @var UpdateResult $result */
        $result = static::raw(static fn (Collection $collection): UpdateResult => $collection->updateOne($filter, $update));

        return $result->getModifiedCount() === 1;
    }
}
