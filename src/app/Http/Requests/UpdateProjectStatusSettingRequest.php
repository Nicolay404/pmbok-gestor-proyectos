<?php

namespace App\Http\Requests;

use App\Enums\StatusColor;
use App\Models\ProjectStatusSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Presentación de un estado: nombre, descripción y color de la lista cerrada de tokens con contraste AA
 * (FR-019a; data-model.md, ProjectStatusSetting.label, ProjectStatusSetting.description y ProjectStatusSetting.color_token).
 */
class UpdateProjectStatusSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', ProjectStatusSetting::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'min:2', 'max:40'],
            'description' => ['nullable', 'string', 'max:200'],
            'color_token' => ['required', Rule::in(StatusColor::values())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'label.required' => 'Ingresa el nombre visible del estado.',
            'label.min' => 'El nombre debe tener al menos 2 caracteres.',
            'label.max' => 'El nombre no puede superar 40 caracteres.',
            'description.max' => 'La descripción no puede superar 200 caracteres.',
            'color_token.required' => 'Elige un color.',
            'color_token.in' => 'Elige uno de los colores de la lista: garantizan contraste suficiente con el texto.',
        ];
    }
}
