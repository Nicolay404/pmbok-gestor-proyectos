<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use LogicException;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Registro inmutable (solo anexado) de la bitácora de auditoría.
 *
 * @property string $id
 * @property string $_id
 * @property string $action
 * @property string $subject_type
 * @property string $subject_id
 * @property string|null $actor_id
 * @property array{id: string, name: string, email: string, role: string}|null $actor
 * @property array<string, mixed>|null $before
 * @property array<string, mixed>|null $after
 * @property Carbon $occurred_at
 */
class AuditLog extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'audit_logs';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'action',
        'subject_type',
        'subject_id',
        'actor_id',
        'actor',
        'before',
        'after',
        'occurred_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new LogicException('Los registros de auditoría son inmutables y no se pueden modificar.');
        });

        static::deleting(static function (): never {
            throw new LogicException('Los registros de auditoría son de solo anexado y no se pueden eliminar.');
        });
    }
}
