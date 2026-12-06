<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Token temporal de un solo uso para recuperación de contraseña.
 *
 * @property string $id
 * @property string $_id
 * @property string $email
 * @property string $token
 * @property Carbon $created_at
 * @property Carbon $expires_at
 */
class PasswordResetToken extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'password_reset_tokens';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'email',
        'token',
        'created_at',
        'expires_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
