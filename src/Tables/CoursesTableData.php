<?php namespace Seiger\sLMS\Tables;

use EvoUI\Contracts\ModuleTableProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Seiger\sLMS\Models\Course;
use Seiger\sLMS\Support\LessonMedia;
use Seiger\sLMS\Support\ManagerAccess;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Supplies course rows and saves the shared Evo UI create and edit form.
 *
 * @since 0.1.0
 */
class CoursesTableData implements ModuleTableProvider
{
    /**
     * Receive the current search and sort state from the Evo UI table.
     *
     * @param array<string, mixed> $state
     * @since 0.1.0
     */
    public function __construct(protected array $state = [])
    {
    }

    /**
     * Count the courses that match the manager's search.
     *
     * @since 0.1.0
     */
    public function total(): int
    {
        ManagerAccess::authorize();

        return $this->query()->count();
    }

    /**
     * Return one ordered page of courses with the data needed by Evo UI.
     * Includes the saved cover for Evo UI's table and list thumbnails.
     *
     * @return list<array<string, mixed>>
     * @since 0.1.0
     */
    public function rows(int $page, int $perPage): array
    {
        ManagerAccess::authorize();

        $sort = match ($this->state['sort'] ?? null) {
            'title' => 'title',
            'slug' => 'slug',
            'status' => 'published',
            default => 'id',
        };
        $direction = ($this->state['direction'] ?? null) === 'asc' ? 'asc' : 'desc';

        return $this->query()
            ->orderBy($sort, $direction)
            ->when($sort !== 'id', fn (Builder $query) => $query->orderBy('id'))
            ->forPage(max(1, $page), min(100, max(1, $perPage)))
            ->get(['id', 'title', 'slug', 'published', 'details'])
            ->map(fn (Course $course): array => [
                'id' => (int) $course->getKey(),
                'cover' => [
                    'src' => $this->imageSrc((string) data_get($course->details, 'general.image', '')),
                    'alt' => $course->title,
                ],
                'title' => $course->title,
                'slug' => $course->slug,
                'status' => [
                    'label' => __("sLMS::global.courses." . ($course->published ? 'published' : 'draft')),
                    'color' => $course->published ? '#16a34a' : null,
                ],
            ])
            ->all();
    }

    /**
     * Resolve a saved course cover for Evo UI's shared thumbnail and hover preview.
     *
     * Relative media paths use the site's base URL, including subdirectory installs.
     * Missing or unsupported paths use the component's empty-image placeholder.
     *
     * @since 0.2.0
     */
    protected function imageSrc(string $image): string
    {
        $image = trim($image);
        if (!LessonMedia::safePath($image)) {
            return '';
        }

        if (preg_match('~^https?://~i', $image) || str_starts_with($image, '/')) {
            return $image;
        }

        return rtrim(EVO_SITE_URL, '/') . '/' . $image;
    }

    /**
     * Use the publication filter options defined in the Evo UI preset.
     *
     * @return list<array<string, mixed>>
     * @since 0.1.0
     */
    public function filterGroups(): array
    {
        return [];
    }

    /**
     * Supply the starting values for a new draft course.
     *
     * @return array<string, mixed>
     * @since 0.1.0
     */
    public function modalDefaults(): array
    {
        ManagerAccess::authorize(write: true);

        return ['title' => '', 'slug' => '', 'description' => '', 'published' => false, 'details' => $this->detailDefaults()];
    }

    /**
     * Load the saved fields into the editor for the requested course.
     *
     * @return array<string, mixed>
     * @since 0.1.0
     */
    public function modalData(int $id): array
    {
        ManagerAccess::authorize(write: true);

        $course = Course::query()->findOrFail($id);

        return $course->only(['title', 'slug', 'description', 'published']) + [
            'details' => array_replace_recursive($this->detailDefaults(), $course->details ?? []),
        ];
    }

    /** Share the same transliteration between Evo UI's preview and the save action. */
    public function modalAlias(string $title): string
    {
        return rtrim(substr(Str::slug(trim($title)), 0, 191), '-');
    }

    /**
     * Disable toolbar write actions for managers who can only read courses.
     *
     * @return array{disabled: bool}
     * @since 0.1.0
     */
    public function managementAttributes(): array
    {
        return ['disabled' => !ManagerAccess::allows(write: true)];
    }

    /**
     * Keep the workspace entry available to readers; its editor enforces write access.
     *
     * @param list<array<string, mixed>> $actions
     * @return list<array<string, mixed>>
     * @since 0.1.0
     */
    public function rowActions(array $actions): array
    {
        return ManagerAccess::allows(write: true)
            ? $actions
            : array_values(array_filter($actions, static fn (array $action): bool => $action['key'] === 'edit'));
    }

    /**
     * Validate the submitted fields and create or update one course.
     *
     * Validation errors use Evo UI's modal field keys so the editor stays open.
     *
     * @param array<string, mixed> $data
     * @since 0.1.0
     */
    public function saveModal(array $data, ?int $recordId = null, string $mode = 'create'): int
    {
        ManagerAccess::authorize(write: true);
        if (!(($mode === 'create' && $recordId === null) || ($mode === 'edit' && $recordId > 0))) {
            throw new HttpException(422);
        }

        $course = $mode === 'edit' ? Course::query()->findOrFail($recordId) : new Course();
        foreach (['title', 'slug', 'description'] as $field) {
            if (is_string($data[$field] ?? null)) {
                $data[$field] = trim($data[$field]);
                if ($field === 'description' && $data[$field] === '') {
                    $data[$field] = null;
                }
            }
        }

        if (($data['slug'] ?? '') === '' && is_string($data['title'] ?? null)) {
            $data['slug'] = $course->exists ? $course->slug : $this->modalAlias($data['title']);
        }

        $slug = Rule::unique($course->getTable(), 'slug');
        if ($course->exists) {
            $slug->ignore($course);
        }

        $attributes = Validator::make(['modalData' => Arr::only($data, ['title', 'slug', 'description', 'published'])], [
            'modalData.title' => ['required', 'string', 'max:255'],
            'modalData.slug' => ['required', 'string', 'max:191', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug],
            'modalData.description' => ['nullable', 'string', 'max:16000'],
            'modalData.published' => ['required', 'boolean'],
        ], [
            'modalData.slug.regex' => __('sLMS::global.courses.slug_help'),
            'modalData.slug.unique' => __('sLMS::global.courses.slug_taken'),
        ], [
            'modalData.title' => __('sLMS::global.courses.title'),
            'modalData.slug' => __('sLMS::global.courses.slug'),
            'modalData.description' => __('sLMS::global.courses.description'),
            'modalData.published' => __('sLMS::global.courses.published'),
        ])->validate()['modalData'];

        $attributes['details'] = $this->updatedDetails($data, $course->details ?? []);

        try {
            $course->fill($attributes)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['modalData.slug' => __('sLMS::global.courses.slug_taken')]);
        }

        return (int) $course->getKey();
    }

    private function detailFields(): array
    {
        return array_filter(config('slms.courses.table.modal.fields', []), static fn (array $field): bool => str_starts_with($field['name'], 'details.'));
    }

    private function detailDefaults(): array
    {
        $data = ['details' => []];
        foreach ($this->detailFields() as $field) {
            if (array_key_exists('default', $field)) {
                Arr::set($data, $field['name'], $field['default']);
            }
        }

        return $data['details'];
    }

    /** Validate each editable field and replace whole block lists, including empty lists. */
    private function updatedDetails(array $data, array $details): array
    {
        $fields = $this->detailFields();
        $rules = ['modalData.details' => ['array']];
        $labels = [];

        foreach ($fields as $field) {
            $name = $field['name'];
            $key = 'modalData.' . $name;
            $rules[$key] = ['sometimes', ...$field['rules']];
            $labels[$key] = __($field['label']);

            if ($field['type'] !== 'builder') {
                continue;
            }

            $blocks = array_column($field['blocks'], 'fields', 'type');
            $rules[$key . '.*'] = ['array:type,data'];
            $rules[$key . '.*.type'] = ['required', Rule::in(array_keys($blocks))];
            $rules[$key . '.*.data'] = ['present', 'array'];

            $items = Arr::get($data, $name);
            if (!is_array($items) || !array_is_list($items)) {
                continue;
            }

            foreach ($items as $index => $item) {
                $type = is_array($item) ? ($item['type'] ?? null) : null;
                if (is_string($type) && isset($blocks[$type])) {
                    $this->addBlockRules($key . '.' . $index . '.data', $blocks[$type], $rules, $labels);
                }
            }
        }

        Validator::make(['modalData' => $data], $rules, [], $labels)->validate();

        $merged = ['details' => $details];
        foreach ($fields as $field) {
            $name = $field['name'];
            if (Arr::has($data, $name)) {
                Arr::set($merged, $name, Arr::get($data, $name));
            }
        }

        return $merged['details'];
    }

    private function addBlockRules(string $key, array $fields, array &$rules, array &$labels): void
    {
        $rules[$key] = ['present', 'array:' . implode(',', array_column($fields, 'name'))];
        foreach ($fields as $field) {
            $fieldKey = $key . '.' . $field['name'];
            $rules[$fieldKey] = ['sometimes', ...$field['rules']];
            $labels[$fieldKey] = __($field['label']);

            if ($field['type'] === 'items') {
                $this->addBlockRules($fieldKey . '.*', $field['fields'], $rules, $labels);
            }
        }
    }

    /**
     * Apply the same search and publication filter to counts and rows.
     *
     * @return Builder<Course>
     * @since 0.1.0
     */
    protected function query(): Builder
    {
        $search = mb_substr(trim((string) ($this->state['search'] ?? '')), 0, 255);
        $publication = $this->state['filters']['availability'] ?? 'all';

        return Course::query()
            ->when(in_array($publication, ['published', 'draft'], true), fn (Builder $query) => $query
                ->where('published', $publication === 'published'))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('title', 'like', '%' . $search . '%')
                ->orWhere('slug', 'like', '%' . $search . '%')));
    }
}
