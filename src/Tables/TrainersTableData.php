<?php

namespace Seiger\sLMS\Tables;

use EvoUI\Contracts\ModuleTableProvider;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Seiger\sLMS\Models\Module;
use Seiger\sLMS\Support\LessonMedia;
use Seiger\sLMS\Support\ManagerAccess;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Use Evo UI's native fields to edit trainer profiles within a validated module.
 *
 * @since 0.2.0
 */
class TrainersTableData implements ModuleTableProvider
{
    /**
     * Retain the module context supplied by the locked course workspace.
     *
     * @param array{parent_id?: int} $context
     * @since 0.2.0
     */
    public function __construct(private array $context = []) {}

    /** Count only profiles belonging to the authorized module. @since 0.2.0 */
    public function total(): int
    {
        return $this->module()->trainers()->count();
    }

    /**
     * Read ordered profiles without exposing another module's data.
     *
     * @return list<array<string, mixed>>
     * @since 0.2.0
     */
    public function rows(int $page, int $perPage): array
    {
        return $this->module()->trainers()->forPage(max(1, $page), min(100, max(1, $perPage)))->get()->toArray();
    }

    /** Trainer editing has no table filter state. @since 0.2.0 */
    public function filterGroups(): array
    {
        return [];
    }

    /** Supply an optional blank trainer profile for native fields. @since 0.2.0 */
    public function modalDefaults(): array
    {
        ManagerAccess::authorize(write: true);
        return ['name' => '', 'role' => '', 'description' => '', 'image' => ''];
    }

    /** Load one profile only within this provider's module. @since 0.2.0 */
    public function modalData(int $id): array
    {
        ManagerAccess::authorize(write: true);
        return $this->module()->trainers()->findOrFail($id)->only(['name', 'role', 'description', 'image']);
    }

    /**
     * Validate native input and serialize appends under the parent module lock.
     *
     * @param array<string, mixed> $data
     * @since 0.2.0
     */
    public function saveModal(array $data, ?int $recordId = null, string $mode = 'create'): int
    {
        ManagerAccess::authorize(write: true);
        if (!(($mode === 'create' && $recordId === null) || ($mode === 'edit' && $recordId > 0))) {
            throw new HttpException(422);
        }
        foreach (['name', 'role', 'description', 'image'] as $field) {
            if (is_string($data[$field] ?? null)) $data[$field] = trim($data[$field]);
        }
        $data = Validator::make(['modalData' => Arr::only($data, ['name', 'role', 'description', 'image'])], [
            'modalData.name' => ['required', 'string', 'max:255'],
            'modalData.role' => ['nullable', 'string', 'max:255'],
            'modalData.description' => ['nullable', 'string', 'max:16000'],
            'modalData.image' => ['nullable', 'string', 'max:2048', static function ($attribute, $value, $fail): void {
                if ($value !== '' && !LessonMedia::safePath($value)) $fail(__('sLMS::workspace.invalid_media_path'));
            }],
        ])->validate()['modalData'];
        return $this->module()->getConnection()->transaction(function () use ($recordId, $data): int {
            $module = Module::query()->lockForUpdate()->findOrFail($this->context['parent_id'] ?? 0);
            $trainer = $recordId === null ? $module->trainers()->make() : $module->trainers()->findOrFail($recordId);
            if ($recordId === null) $trainer->position = (int) $module->trainers()->max('position') + 1;
            $trainer->fill($data)->save();
            return (int) $trainer->id;
        }, 3);
    }

    /**
     * Remove a module-owned profile without touching users, lectures or assessments.
     *
     * @since 0.2.0
     */
    public function remove(int $id): void
    {
        ManagerAccess::authorize(write: true);
        $this->module()->trainers()->findOrFail($id)->delete();
    }

    /** Resolve the parent under the normal manager read permission. @since 0.2.0 */
    private function module(): Module
    {
        ManagerAccess::authorize();
        return Module::query()->findOrFail($this->context['parent_id'] ?? 0);
    }
}
