<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use MongoDB\Laravel\Connection;

trait CleansMongoCollections
{
    /**
     * Limpia las colecciones de pruebas de la spec 002 antes de cada caso.
     */
    protected function cleanSpec002Collections(): void
    {
        /** @var Connection $connection */
        $connection = DB::connection('mongodb');
        $database = $connection->getDatabase();

        foreach (['users', 'password_reset_tokens', 'audit_logs'] as $collection) {
            $database->selectCollection($collection)->deleteMany([]);
        }

        RateLimiter::clear('login');
    }
}
