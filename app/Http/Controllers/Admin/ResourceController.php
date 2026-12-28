<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Concerns\BelongsToCompany;
use App\Support\BranchScope;
use App\Support\CompanyContext;
use App\Support\Uploader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * One controller for every simple resource declared in config/admin.php.
 * Each action is checked against the resource's module in the role
 * permissions; company scoped models only ever see the current company.
 */
class ResourceController extends Controller
{
    public function index(Request $request, string $resource)
    {
        $res = $this->resource($request, $resource, 'view');
        $trashed = $request->boolean('trashed') && $res['soft_deletes'];

        $query = $this->model($res)->newQuery()
            ->with($res['with'] ?? [])
            ->withCount($res['counts'] ?? [])
            ->where($res['where'] ?? [])
            ->when($trashed, fn ($q) => $q->onlyTrashed());

        if ($res['branch_scoped'] ?? false) {
            $query->forBranch(BranchScope::id());
            // Across all branches, say which branch each row belongs to.
            if (BranchScope::id() === null && ! isset($res['columns']['branch'])) {
                $query->with('branch');
                $res['columns'] = array_slice($res['columns'], 0, 1, true)
                    + ['branch' => ['label' => 'Branch', 'type' => 'relation', 'attribute' => 'name']]
                    + array_slice($res['columns'], 1, null, true);
            }
        }

        if ($q = trim((string) $request->get('q'))) {
            $query->where(function ($w) use ($res, $q) {
                foreach ($res['search'] ?? [] as $column) {
                    $w->orWhere($column, 'like', '%'.addcslashes($q, '%_\\').'%');
                }
            });
        }

        $filterOptions = null;
        if ($filter = $res['filter'] ?? null) {
            [$column, $model, $display] = $filter;
            $filterOptions = $model::orderBy($display)->pluck($display, 'id');
            $res['filter_column'] = $column;
        } elseif ($filter = $res['filter_select'] ?? null) {
            [$column, $options] = $filter;
            $filterOptions = collect(is_callable($options) ? call_user_func($options) : $options);
            $res['filter_column'] = $column;
        }
        if ($filterOptions && $request->filled('filter') && $filterOptions->has($request->get('filter'))) {
            $query->where($res['filter_column'], $request->get('filter'));
        }

        [$column, $direction] = $res['order'] ?? ['id', 'desc'];
        $query->orderBy($column, $direction)->orderByDesc('id');

        if ($request->boolean('export')) {
            abort_unless(($res['export'] ?? false) && $request->user()->canDo($res['module'], 'export'), 403);

            return $this->export($res, $query->get());
        }

        $items = $query->paginate(25)->withQueryString();
        $trashCount = $res['soft_deletes'] && ! $trashed ? $this->model($res)->newQuery()->where($res['where'] ?? [])->onlyTrashed()->count() : 0;

        return view('admin.resource.index', compact('res', 'items', 'filterOptions', 'trashed', 'trashCount'));
    }

    public function create(Request $request, string $resource)
    {
        $res = $this->resource($request, $resource, 'create');
        abort_unless($res['creatable'], 404);

        $item = $this->model($res);
        if ($res['branch_scoped'] ?? false) {
            $item->branch_id = BranchScope::id();
        }
        foreach ($res['fields'] as $name => $field) {
            if (array_key_exists('default', $field)) {
                $item->{$name} = $field['default'];
            }
            if (! empty($field['default_today'])) {
                $item->{$name} = today();
            }
        }

        return view('admin.resource.form', compact('res', 'item'));
    }

    public function store(Request $request, string $resource)
    {
        $res = $this->resource($request, $resource, 'create');
        abort_unless($res['creatable'], 404);

        $item = $this->model($res);
        $this->save($request, $res, $item);

        // Invokable action class, for example SetUpCompany for a new company.
        if (isset($res['on_created'])) {
            app($res['on_created'])($item, $request->user());
        }

        // "+ New" next to a select on another form: hand back the new option.
        if ($request->boolean('_quick')) {
            return response()->json(['id' => $item->id, 'label' => $item->{$res['label'] ?? 'name'}], 201);
        }

        return redirect()->route('admin.resource.edit', [$resource, $item->id])
            ->with('success', $res['singular'].' added.');
    }

    public function edit(Request $request, string $resource, int $id)
    {
        $res = $this->resource($request, $resource, 'edit');
        $item = $this->find($res, $id);

        return view('admin.resource.form', compact('res', 'item'));
    }

    public function update(Request $request, string $resource, int $id)
    {
        $res = $this->resource($request, $resource, 'edit');
        $item = $this->find($res, $id);
        $this->save($request, $res, $item);

        return back()->with('success', $res['singular'].' saved.');
    }

    public function destroy(Request $request, string $resource, int $id)
    {
        $res = $this->resource($request, $resource, 'delete');
        abort_unless($res['deletable'], 404);
        $item = $this->find($res, $id);

        try {
            $item->delete();
        } catch (QueryException) {
            return back()->with('error', 'This '.strtolower($res['singular']).' is still used elsewhere. Switch it off instead of deleting.');
        }

        // Soft deleted rows keep their files, so a restore brings everything back.
        if (! $res['soft_deletes']) {
            foreach ($res['fields'] as $name => $field) {
                if ($field['type'] === 'image') {
                    Uploader::delete($item->{$name});
                }
            }
        }

        $message = $res['soft_deletes'] ? $res['singular'].' moved to the bin. You can restore it from there.' : $res['singular'].' deleted.';

        return redirect()->to($this->indexUrl($res))->with('success', $message);
    }

    public function restore(Request $request, string $resource, int $id)
    {
        $res = $this->resource($request, $resource, 'delete');
        abort_unless($res['soft_deletes'], 404);

        $item = $this->model($res)->newQuery()->where($res['where'] ?? [])->onlyTrashed()->findOrFail($id);
        if ($res['branch_scoped'] ?? false) {
            BranchScope::authorize($item);
        }
        $item->restore();

        return back()->with('success', $res['singular'].' restored.');
    }

    public function toggle(Request $request, string $resource, int $id)
    {
        $res = $this->resource($request, $resource, 'edit');
        $field = (string) $request->input('field');
        abort_unless(($res['fields'][$field]['type'] ?? null) === 'toggle', 422);

        $item = $this->find($res, $id);
        $item->{$field} = ! $item->{$field};
        $item->save();

        return response()->json(['value' => (bool) $item->{$field}]);
    }

    protected function resource(Request $request, string $key, string $action): array
    {
        $res = config("admin.resources.$key");
        abort_unless($res, 404);
        abort_unless($request->user()->canDo($res['module'], $action), 403, 'Your role does not allow this.');

        foreach ($res['columns'] as $column => $definition) {
            if (isset($definition['options_from'])) {
                $res['columns'][$column]['options'] = call_user_func($definition['options_from']);
            }
        }

        $traits = class_uses_recursive($res['model']);

        return $res + [
            'key' => $key,
            'company_scoped' => in_array(BelongsToCompany::class, $traits, true),
            'soft_deletes' => in_array(SoftDeletes::class, $traits, true),
            'creatable' => true,
            'deletable' => true,
        ];
    }

    protected function model(array $res): Model
    {
        return new $res['model'];
    }

    protected function find(array $res, int $id): Model
    {
        $item = $this->model($res)->newQuery()->where($res['where'] ?? [])->findOrFail($id);
        if ($res['branch_scoped'] ?? false) {
            BranchScope::authorize($item);
        }

        return $item;
    }

    protected function indexUrl(array $res): string
    {
        return isset($res['index_route']) ? route($res['index_route']) : route('admin.resource.index', $res['key']);
    }

    protected function save(Request $request, array $res, Model $item): void
    {
        $fields = array_filter($res['fields'], fn ($f) => ! ($item->exists && ! empty($f['create_only'])));
        $scoped = $res['branch_scoped'] ?? false;
        $companyId = $res['company_scoped'] ? CompanyContext::id() : null;

        // Quick add only sends a few fields; everything else starts at its default.
        if ($request->boolean('_quick') && ! $item->exists) {
            $quick = $res['quick'] ?? ['name'];
            foreach ($fields as $name => $field) {
                if (! in_array($name, $quick, true) && $field['type'] !== 'slug') {
                    if (array_key_exists('default', $field)) {
                        $item->{$name} = $field['default'];
                    }
                    unset($fields[$name]);
                }
            }
        }

        // Branch staff always save to their own branch, whatever the form says.
        if ($scoped && BranchScope::locked()) {
            unset($fields['branch_id']);
            $item->branch_id = BranchScope::id();
        }

        $rules = [];
        foreach ($fields as $name => $field) {
            $rules[$name] = match ($field['type']) {
                'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=5000,max_height=5000'],
                'toggle' => ['nullable', 'boolean'],
                'slug' => ['nullable', 'string', 'max:180', 'regex:/^[a-z0-9\-]*$/'],
                default => explode('|', $field['rules'] ?? 'nullable|string|max:255'),
            };
            if (isset($field['options_from'])) {
                $rules[$name][] = Rule::in(array_keys(call_user_func($field['options_from'])));
            } elseif ($field['type'] === 'select') {
                $rules[$name][] = Rule::in(array_keys($field['options']));
            }
            // A picked record must be one this company can see; never trust the id from the form.
            if ($field['type'] === 'belongs' && ! isset($field['options_from'])) {
                $related = new $field['model'];
                $rules[$name][] = Rule::exists($related->getTable(), 'id')
                    ->when(in_array(BelongsToCompany::class, class_uses_recursive($related), true), fn ($rule) => $rule->where('company_id', CompanyContext::id()))
                    ->when(in_array(SoftDeletes::class, class_uses_recursive($related), true), fn ($rule) => $rule->whereNull('deleted_at'));
            }
            if (! empty($field['unique'])) {
                $rules[$name][] = Rule::unique($item->getTable(), $name)
                    ->ignore($item->exists ? $item->id : null)
                    ->when($companyId, fn ($rule) => $rule->where('company_id', $companyId));
            }
        }
        $request->validate($rules, [], collect($fields)->map(fn ($f) => strtolower($f['label']))->all());

        foreach ($fields as $name => $field) {
            switch ($field['type']) {
                case 'toggle':
                    $item->{$name} = $request->boolean($name);
                    break;
                case 'image':
                    if ($request->hasFile($name)) {
                        Uploader::delete($item->{$name});
                        $item->{$name} = Uploader::store($request->file($name), $res['key']);
                    } elseif ($request->boolean("remove_$name")) {
                        Uploader::delete($item->{$name});
                        $item->{$name} = null;
                    }
                    break;
                case 'slug':
                    $slug = Str::slug($request->input($name) ?: $request->input($field['source']));
                    $item->{$name} = $this->uniqueSlug($item, $name, $slug ?: Str::lower(Str::random(6)));
                    break;
                case 'number':
                    $item->{$name} = (int) ($request->input($name) ?? $field['default'] ?? 0);
                    break;
                case 'decimal':
                    $item->{$name} = round((float) ($request->input($name) ?? $field['default'] ?? 0), $field['precision'] ?? 3);
                    break;
                case 'money':
                    $item->{$name} = $request->filled($name) ? round((float) $request->input($name), 2) : null;
                    break;
                case 'code':
                    $item->{$name} = $request->filled($name) ? Str::upper(trim((string) $request->input($name))) : null;
                    break;
                case 'text':
                case 'textarea':
                    $item->{$name} = $request->filled($name) ? clean_dashes(trim((string) $request->input($name))) : null;
                    break;
                default:
                    $item->{$name} = $request->input($name) === '' ? null : $request->input($name);
            }
        }

        // Resources that are a slice of a table (expense categories are accounts) keep their slice.
        foreach ($res['where'] ?? [] as $column => $value) {
            $item->{$column} = $value;
        }

        if (($column = $res['stamp_user'] ?? null) && ! $item->exists) {
            $item->{$column} = $request->user()->id;
        }

        $item->save();
    }

    protected function uniqueSlug(Model $item, string $column, string $slug): string
    {
        $base = Str::limit($slug, 160, '');
        $candidate = $base;
        $i = 2;
        while ($item->newQuery()->where($column, $candidate)->when($item->exists, fn ($q) => $q->whereKeyNot($item->getKey()))->exists()) {
            $candidate = $base.'-'.$i++;
        }

        return $candidate;
    }

    protected function export(array $res, $rows)
    {
        $columns = array_keys($res['columns']);
        $out = fopen('php://temp', 'r+');
        fputcsv($out, array_map(fn ($c) => $res['columns'][$c]['label'] ?? $c, $columns));
        foreach ($rows as $row) {
            fputcsv($out, array_map(function ($c) use ($row, $res) {
                $type = $res['columns'][$c]['type'] ?? null;
                $value = $row->{$c};
                $value = match (true) {
                    $type === 'option' => $res['columns'][$c]['options'][$value] ?? $value,
                    $type === 'relation' => $value?->{$res['columns'][$c]['attribute']},
                    $value instanceof \BackedEnum && method_exists($value, 'label') => $value->label(),
                    $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
                    is_bool($value) => $value ? 'Yes' : 'No',
                    default => $value,
                };
                $value = (string) $value;

                // Neutralise spreadsheet formula injection.
                return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
            }, $columns));
        }
        rewind($out);

        return response(stream_get_contents($out), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$res['key'].'-'.now()->format('Y-m-d').'.csv"',
        ]);
    }
}
