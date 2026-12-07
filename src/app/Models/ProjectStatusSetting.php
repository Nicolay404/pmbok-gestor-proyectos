<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use App\Enums\StatusColor;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Presentación editable de un estado de proyecto (data-model.md, colección `project_statuses`).
 *
 * @property string $id
 * @property string $key
 * @property string $label
 * @property string|null $description
 * @property string $color_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ProjectStatusSetting extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'project_statuses';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'label',
        'description',
        'color_token',
    ];

    /**
     * Catálogo indexado por `key`. Si falta algún estado (por ejemplo, sin sembrar), usa los valores por defecto.
     *
     * @return array<string, self>
     */
    public static function catalog(): array
    {
        $stored = self::query()->get()->keyBy('key')->all();
        $catalog = [];

        foreach (ProjectStatus::cases() as $status) {
            $catalog[$status->value] = $stored[$status->value] ?? self::defaultFor($status);
        }

        return $catalog;
    }

    public static function defaultFor(ProjectStatus $status): self
    {
        return new self([
            'key' => $status->value,
            'label' => $status->defaultLabel(),
            'description' => $status->defaultDescription(),
            'color_token' => $status->defaultColor()->value,
        ]);
    }

    public function status(): ProjectStatus
    {
        return ProjectStatus::from($this->key);
    }

    public function color(): StatusColor
    {
        return StatusColor::tryFrom($this->color_token) ?? $this->status()->defaultColor();
    }
}
