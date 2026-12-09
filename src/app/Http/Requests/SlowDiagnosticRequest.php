<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Milisegundos de espera de /_diagnostico/lento (spec 011, contracts/alertas.md).
 * La autorización por token la resuelve el controlador antes de validar.
 */
class SlowDiagnosticRequest extends FormRequest
{
    public const DEFAULT_MS = 1500;

    public const MAX_MS = 3000;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ms' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_MS],
        ];
    }

    public function milliseconds(): int
    {
        return (int) ($this->validated('ms') ?? self::DEFAULT_MS);
    }
}
