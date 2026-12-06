<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\DB;
use MongoDB\Laravel\Connection;
use Throwable;

/**
 * Calcula el estado público del sistema. Nunca incluye mensajes de error ni datos internos.
 */
class SystemStatusService
{
    /** @var Closure(): mixed */
    private Closure $databasePing;

    /**
     * @param  (Closure(): mixed)|null  $databasePing  Comprobación de la base de datos; lanza una excepción si falla.
     */
    public function __construct(?Closure $databasePing = null)
    {
        $this->databasePing = $databasePing ?? static function () {
            // El tiempo máximo de espera (2 s) se define en config/database.php.
            /** @var Connection $connection */
            $connection = DB::connection('mongodb');
            $connection->getClient()->selectDatabase('admin')->command(['ping' => 1]);
        };
    }

    /**
     * @return array{overall: string, components: list<array{name: string, status: string}>, version: string, checked_at: string}
     */
    public function check(): array
    {
        $components = [
            ['name' => 'app', 'status' => 'up'],
            ['name' => 'database', 'status' => $this->databaseIsUp() ? 'up' : 'down'],
        ];

        $allUp = collect($components)->every(fn (array $component) => $component['status'] === 'up');

        return [
            'overall' => $allUp ? 'operational' : 'degraded',
            'components' => $components,
            'version' => $this->version(),
            'checked_at' => now()->toAtomString(),
        ];
    }

    private function databaseIsUp(): bool
    {
        try {
            ($this->databasePing)();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function version(): string
    {
        $path = base_path('VERSION');

        return is_readable($path) ? trim((string) file_get_contents($path)) : 'desconocida';
    }
}
