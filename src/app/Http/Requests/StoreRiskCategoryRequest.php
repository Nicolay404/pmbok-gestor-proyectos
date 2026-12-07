<?php

namespace App\Http\Requests;

use App\Models\RiskCategory;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Alta y renombrado de una categoría de riesgo (FR-020; data-model.md, `RiskCategory.name`: único sin distinguir
 * mayúsculas ni tildes).
 */
class StoreRiskCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('category');

        return $this->user()?->can($category instanceof RiskCategory ? 'update' : 'create', $category instanceof RiskCategory ? $category : RiskCategory::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80', $this->uniqueRule()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Ingresa el nombre de la categoría.',
            'name.max' => 'El nombre admite hasta 80 caracteres.',
        ];
    }

    private function uniqueRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $category = $this->route('category');
            $query = RiskCategory::query()->where('name_key', RiskCategory::keyFor((string) $value));

            if ($category instanceof RiskCategory) {
                $query->where('_id', '!=', $category->getKey());
            }

            if ($query->exists()) {
                $fail('Ya existe una categoría con ese nombre.');
            }
        };
    }
}
