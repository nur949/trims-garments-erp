<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description', 'permissions'])]
class Role extends Model
{
    use RecordsActivity;

    protected function casts(): array
    {
        return ['permissions' => 'array'];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function allows(string $module, string $action = 'view'): bool
    {
        return in_array($action, $this->permissions[$module] ?? [], true);
    }

    /** @return array<string, array{label: string, actions: list<string>}> every module across groups */
    public static function modules(): array
    {
        return collect(config('permissions.groups'))->collapse()->all();
    }

    /**
     * Keep only known modules and the actions each one offers. A module without
     * "view" is dropped: nobody can create in a section they cannot open.
     *
     * @param  array<string, list<string>>  $input
     * @return array<string, list<string>>
     */
    public static function cleanPermissions(array $input): array
    {
        $out = [];
        foreach (self::modules() as $module => $definition) {
            $actions = array_values(array_intersect($definition['actions'], (array) ($input[$module] ?? [])));
            if (in_array('view', $actions, true)) {
                $out[$module] = $actions;
            }
        }

        return $out;
    }

    public function summary(): string
    {
        $count = count($this->permissions ?? []);

        return $count === 0 ? 'No access yet' : $count.' of '.count(self::modules()).' sections';
    }
}
