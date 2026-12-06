<?php

namespace App\Http\Requests;

use App\Data\Evidence;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * Completar un entregable (FR-010; data-model.md, ProjectDeliverable.evidence y ProjectDeliverable.comment).
 * La evidencia es obligatoria si el entregable es obligatorio.
 */
class CompleteDeliverableRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && ($this->user()?->can('work', $project) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'evidence_type' => [$this->deliverableIsMandatory() ? 'required' : 'nullable', 'in:file,link'],
            'evidence_url' => ['nullable', 'required_if:evidence_type,link', 'url:http,https', 'max:2048'],
            'evidence_file' => ['nullable', 'required_if:evidence_type,file', 'file', 'mimes:pdf,png,jpg,jpeg,docx,xlsx', 'max:10240'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'evidence_type.required' => 'Este entregable es obligatorio: adjunta un archivo o indica un enlace como evidencia.',
            'evidence_url.required_if' => 'Indica el enlace al documento.',
            'evidence_url.url' => 'El enlace debe empezar por http:// o https://.',
            'evidence_file.required_if' => 'Selecciona el archivo de evidencia.',
            'evidence_file.mimes' => 'La evidencia debe ser PDF, PNG, JPG, DOCX o XLSX.',
            'evidence_file.max' => 'La evidencia no puede superar 10 MB.',
        ];
    }

    public function evidence(): ?Evidence
    {
        $file = $this->file('evidence_file');

        return match ($this->input('evidence_type')) {
            'link' => Evidence::link((string) $this->input('evidence_url')),
            'file' => $file instanceof UploadedFile ? Evidence::file($file) : null,
            default => null,
        };
    }

    private function deliverableIsMandatory(): bool
    {
        $project = $this->route('project');
        $deliverable = $project instanceof Project ? $project->findDeliverable((string) $this->route('deliverable')) : null;

        return ($deliverable['mandatory'] ?? false) === true;
    }
}
