<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEvmSnapshotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('monitoring.manage-evm', $this->route('project')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cut_off_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cut_off_date.required' => 'Indica la fecha de corte para guardar el informe de valor ganado.',
            'cut_off_date.date' => 'Ingresa una fecha de corte válida.',
            'note.max' => 'La nota de análisis no puede superar los 1000 caracteres.',
        ];
    }
}
