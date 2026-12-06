<?php

namespace App\Http\Requests;

use App\Models\DeliverableTemplate;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Alta de un entregable tipo: mismas reglas que la edición más la `key` única en snake_case.
 */
class StoreDeliverableTemplateRequest extends UpdateDeliverableTemplateRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', DeliverableTemplate::class) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'key' => [
                'required',
                'string',
                'max:60',
                'regex:/^[a-z][a-z0-9_]*$/',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (DeliverableTemplate::query()->where('key', $value)->exists()) {
                        $fail('Ya existe un entregable tipo con esa clave.');
                    }
                },
            ],
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'key.required' => 'Ingresa la clave del entregable.',
            'key.max' => 'La clave no puede superar 60 caracteres.',
            'key.regex' => 'La clave solo admite minúsculas, números y guiones bajos, y empieza por una letra (por ejemplo, quality_plan).',
        ]);
    }
}
