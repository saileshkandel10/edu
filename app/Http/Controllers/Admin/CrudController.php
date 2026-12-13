<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Shared CRUD engine for the custom Blade admin (Batch 2).
 *
 * Each resource controller only declares a config array: model, labels,
 * searchable columns, index columns and form fields. Validation, slug
 * generation, uploads, many-to-many syncing, search/filter/pagination
 * and flash messages are handled here so every resource behaves the same.
 *
 * Field spec example:
 *   'title' => ['label' => 'Title', 'type' => 'text', 'rules' => ['required', 'string', 'max:255']],
 *   'subject_id' => ['label' => 'Subject', 'type' => 'select_model',
 *                    'model' => Subject::class, 'rules' => ['nullable', 'exists:subjects,id']],
 *   'teachers' => ['label' => 'Teachers', 'type' => 'multiselect_model',
 *                  'model' => Teacher::class, 'relation' => 'teachers', 'rules' => ['nullable', 'array']],
 * Types: text, slug, textarea, number, decimal, select, select_model,
 *        multiselect_model, checkbox, image, file, datetime, date, email, url
 */
abstract class CrudController extends Controller
{
    abstract protected function config(): array;

    public function index(Request $request): View
    {
        $config = $this->config();
        $model = $config['model'];

        $query = $model::query();
        if (! empty($config['with'])) {
            $query->with($config['with']);
        }

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($config, $search) {
                foreach ($config['search'] ?? [] as $column) {
                    $q->orWhere($column, 'like', "%{$search}%");
                }
            });
        }

        if ($request->filled('status') && $this->hasField('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->query('featured') === '1' && $this->hasField('featured')) {
            $query->where('featured', true);
        }

        $order = $config['order'] ?? ['sort_order', 'asc'];
        $query->orderBy($order[0], $order[1] ?? 'asc')->latest('id');

        return view('admin.crud.index', [
            'config' => $config,
            'items' => $query->paginate(15)->withQueryString(),
            'search' => $request->query('q'),
            'statusFilter' => $request->query('status'),
            'featuredFilter' => $request->query('featured'),
        ]);
    }

    public function create(): View
    {
        return view('admin.crud.form', [
            'config' => $this->config(),
            'item' => null,
            'options' => $this->fieldOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $config = $this->config();
        $data = $this->validatedData($request, null);

        /** @var Model $item */
        $item = new $config['model'];
        $item->fill($data['attributes']);
        $this->applySlug($item, $config, null);
        $item->save();
        $this->syncRelations($item, $data['relations']);

        return redirect()->route($config['route'].'.index')
            ->with('success', $config['singular'].' created successfully.');
    }

    public function edit($id): View
    {
        $config = $this->config();
        $item = $config['model']::findOrFail($id);

        return view('admin.crud.form', [
            'config' => $config,
            'item' => $item,
            'options' => $this->fieldOptions(),
        ]);
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $config = $this->config();
        $item = $config['model']::findOrFail($id);
        $data = $this->validatedData($request, $item);

        $item->fill($data['attributes']);
        $this->applySlug($item, $config, $item->getKey());
        $item->save();
        $this->syncRelations($item, $data['relations']);

        return redirect()->route($config['route'].'.index')
            ->with('success', $config['singular'].' updated successfully.');
    }

    public function destroy($id): RedirectResponse
    {
        $config = $this->config();
        $item = $config['model']::findOrFail($id);
        $item->delete();

        return redirect()->route($config['route'].'.index')
            ->with('success', $config['singular'].' deleted.');
    }

    // ------------------------------------------------------------------

    protected function hasField(string $name): bool
    {
        return array_key_exists($name, $this->config()['fields'] ?? []);
    }

    protected function fieldOptions(): array
    {
        $options = [];
        foreach ($this->config()['fields'] as $name => $field) {
            if (in_array($field['type'] ?? 'text', ['select_model', 'multiselect_model'], true)) {
                $model = $field['model'];
                $label = $field['option_label'] ?? 'name';
                $query = $model::query();
                // Order by sort_order when the table has it, else by label.
                $columns = (new $model)->getConnection()->getSchemaBuilder()
                    ->getColumnListing((new $model)->getTable());
                $query->orderBy(in_array('sort_order', $columns, true) ? 'sort_order' : $label);
                // option_label may be a column or a model accessor
                // (e.g. Semester::admin_label "Bachelor · 1st Semester").
                $options[$name] = in_array($label, $columns, true)
                    ? $query->pluck($label, 'id')->all()
                    : $query->with('academicLevel')->get()
                        ->mapWithKeys(fn ($row) => [$row->id => $row->{$label}])->all();
            } elseif (($field['type'] ?? '') === 'select') {
                $options[$name] = $field['options'] ?? [];
            }
        }

        return $options;
    }

    /**
     * Validate the request against the field spec and split the result
     * into model attributes vs many-to-many relations. Handles checkbox
     * booleans and image/file uploads.
     */
    protected function validatedData(Request $request, ?Model $existing): array
    {
        $config = $this->config();
        $rules = [];

        foreach ($config['fields'] as $name => $field) {
            $fieldRules = $field['rules'] ?? ['nullable'];
            if (in_array($field['type'] ?? 'text', ['image', 'file'], true) && $existing) {
                // Upload is optional when editing (keep current file).
                $fieldRules = array_values(array_filter(
                    $fieldRules,
                    fn ($rule) => $rule !== 'required'
                ));
                array_unshift($fieldRules, 'nullable');
            }
            $rules[$name] = $fieldRules;
            if (($field['type'] ?? '') === 'multiselect_model') {
                $rules[$name.'.*'] = ['integer'];
            }
        }

        $validated = $request->validate($rules);

        $attributes = [];
        $relations = [];

        foreach ($config['fields'] as $name => $field) {
            $type = $field['type'] ?? 'text';

            if ($type === 'multiselect_model') {
                $relations[$field['relation'] ?? $name] = $validated[$name] ?? [];
                continue;
            }

            if ($type === 'checkbox') {
                $attributes[$name] = $request->boolean($name);
                continue;
            }

            if (in_array($type, ['image', 'file'], true)) {
                if ($request->hasFile($name)) {
                    $folder = $field['folder'] ?? Str::plural(Str::kebab(class_basename($config['model'])));
                    $disk = $field['disk'] ?? 'public';
                    $path = $request->file($name)->store($folder, $disk);
                    if ($existing && $existing->{$name} && Storage::disk($disk)->exists($existing->{$name})) {
                        Storage::disk($disk)->delete($existing->{$name});
                    }
                    $attributes[$name] = $path;
                }
                continue;
            }

            if (array_key_exists($name, $validated)) {
                $attributes[$name] = $validated[$name];
            }
        }

        return ['attributes' => $attributes, 'relations' => $relations];
    }

    protected function syncRelations(Model $item, array $relations): void
    {
        foreach ($relations as $relation => $ids) {
            $item->{$relation}()->sync($ids ?? []);
        }
    }

    /** Auto-generate a unique slug when the resource has one. */
    protected function applySlug(Model $item, array $config, $ignoreId): void
    {
        if (! $this->hasField('slug')) {
            return;
        }

        $source = $config['slug_from'] ?? 'title';
        $slug = Str::slug((string) ($item->slug ?: $item->{$source} ?: 'item'));
        $base = $slug;
        $suffix = 2;

        while ($config['model']::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        $item->slug = $slug;
    }
}
