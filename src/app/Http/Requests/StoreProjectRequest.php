<?php

namespace App\Http\Requests;

use App\Models\Project;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use MongoDB\BSON\ObjectId;
use Throwable;

/**
 * Alta de proyecto (FR-001, FR-003). Reglas de data-model.md: Project.name, Project.description,
 * Project.planned_start, Project.planned_end y Project.manager_id.
 */
class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Project::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'planned_start' => ['required', 'date'],
            'planned_end' => ['required', 'date', 'after_or_equal:planned_start'],
            'manager_id' => ['required', 'string', self::activeManagerRule()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Ingresa el nombre del proyecto.',
            'name.min' => 'El nombre debe tener al menos 3 caracteres.',
            'name.max' => 'El nombre no puede superar 120 caracteres.',
            'description.max' => 'La descripción no puede superar 2000 caracteres.',
            'planned_start.required' => 'Indica la fecha prevista de inicio.',
            'planned_start.date' => 'La fecha de inicio no es válida.',
            'planned_end.required' => 'Indica la fecha prevista de fin.',
            'planned_end.date' => 'La fecha de fin no es válida.',
            'planned_end.after_or_equal' => 'La fecha de fin no puede ser anterior a la de inicio.',
            'manager_id.required' => 'Selecciona el gerente responsable.',
        ];
    }

    /**
     * El gerente debe existir, tener el rol Administrador y estar activo (FR-003).
     */
    public static function activeManagerRule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            try {
                $id = new ObjectId((string) $value);
            } catch (Throwable) {
                $fail('Selecciona un gerente válido.');

                return;
            }

            $exists = User::query()->managers()->active()->where('_id', $id)->exists();

            if (! $exists) {
                $fail('El gerente seleccionado no existe, no tiene el rol de gerente o está inactivo.');
            }
        };
    }
}
