<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideChangeRequest extends FormRequest
{
    /**
     * @var list<string>
     */
    public const array ATTACHMENT_RULES = ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,webp', 'max:5120'];

    public function authorize(): bool
    {
        return $this->user()?->can('monitoring.manage-changes', $this->route('project')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', Rule::in(['approve', 'reject'])],
            'stakeholder_id' => ['required', 'string'],
            'decided_on' => ['required', 'date'],
            'comment' => ['nullable', 'required_if:decision,reject', 'string', 'max:2000'],
            'attachment' => self::ATTACHMENT_RULES,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decision.required' => 'Selecciona si la solicitud se aprueba o se rechaza.',
            'stakeholder_id.required' => 'Selecciona al interesado que emite la decisión.',
            'decided_on.required' => 'Indica la fecha de la decisión.',
            'comment.required_if' => 'Debes indicar el motivo cuando rechazas una solicitud de cambio.',
            'attachment.mimes' => 'El adjunto debe ser PDF o una imagen válida (PNG, JPG o WEBP).',
            'attachment.max' => 'El adjunto no puede superar los 5 MB.',
        ];
    }
}
