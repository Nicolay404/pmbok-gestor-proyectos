<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClosingReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('closing.manage', $this->route('project')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'conclusion' => ['required', 'string', 'min:10', 'max:4000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'conclusion.required' => 'Escribe la conclusión del gerente sobre el resultado del proyecto.',
            'conclusion.min' => 'La conclusión debe tener al menos 10 caracteres.',
            'conclusion.max' => 'La conclusión no puede superar los 4000 caracteres.',
        ];
    }
}
