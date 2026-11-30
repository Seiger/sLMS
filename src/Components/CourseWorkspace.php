<?php

namespace Seiger\sLMS\Components;

use EvoUI\Livewire\ModuleTable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Livewire\Attributes\Locked;
use Seiger\sLMS\Models\AssessmentOption;
use Seiger\sLMS\Models\AssessmentQuestion;
use Seiger\sLMS\Models\Course;
use Seiger\sLMS\Models\Lesson;
use Seiger\sLMS\Models\Module;
use Seiger\sLMS\Support\ManagerAccess;
use Seiger\sLMS\Tables\CurriculumTableData;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Author a course beside its outline using native Evo UI fields and scoped providers.
 *
 * @since 0.2.0
 */
class CourseWorkspace extends ModuleTable
{
    #[Locked]
    public string $preset = 'slms.courses';

    #[Locked]
    public array $context = [];

    #[Locked]
    public int $courseId = 0;

    #[Locked]
    public ?int $moduleId = null;

    #[Locked]
    public string $selection = 'empty';

    #[Locked]
    public ?int $modalRecordId = null;

    #[Locked]
    public string $modalMode = 'create';

    #[Locked]
    public array $cleanData = [];

    #[Locked]
    public ?array $pendingNavigation = null;

    #[Locked]
    public string $settingsSection = 'general';

    #[Locked]
    public string $settingsLocale = 'uk';

    public bool $saved = false;

    /** Open the requested course without loading an answer key for read-only managers. @since 0.2.0 */
    public function mount(string $preset = 'slms.courses', array $context = []): void
    {
        ManagerAccess::authorize();
        $this->courseId = (int) Course::query()->findOrFail($context['course_id'] ?? 0)->getKey();
        $this->perPage = 30;
        $firstModule = $this->course()->modules()->first(['id']);
        $this->openSelection(
            ($context['section'] ?? '') === 'settings' ? 'settings' : ($firstModule ? 'module' : 'empty'),
            (int) ($firstModule?->id ?? 0),
        );
    }

    /** Queue element navigation until the current native form is saved or discarded. @since 0.2.0 */
    public function requestOpen(string $selection, int $id = 0): void
    {
        ManagerAccess::authorize();
        if ($this->isDirty()) {
            $this->pendingNavigation = compact('selection', 'id');
            return;
        }
        $this->openSelection($selection, $id);
    }

    /** Switch a settings section or language through the same dirty-form guard. @since 0.2.0 */
    public function requestSettings(string $section, string $locale = ''): void
    {
        ManagerAccess::authorize();
        $locale = $locale === '' ? $this->settingsLocale : $locale;
        if (!in_array($section, ['general', 'page', 'certificate', 'notifications', 'seo', 'publication'], true)
            || !in_array($locale, ['uk', 'en'], true)) {
            throw new NotFoundHttpException();
        }
        if ($this->isDirty()) {
            $this->pendingNavigation = ['selection' => 'settings', 'id' => $this->courseId, 'section' => $section, 'locale' => $locale];
            return;
        }
        $this->openSelection('settings', $this->courseId, $section, $locale);
    }

    /** Resolve a pending transition only after a successful validated save. @since 0.2.0 */
    public function resolveNavigation(string $decision): void
    {
        ManagerAccess::authorize();
        if (!in_array($decision, ['save', 'discard', 'stay'], true)) {
            throw new HttpException(422);
        }
        $next = $this->pendingNavigation;
        if ($decision === 'save') {
            $this->saveModal();
        }
        $this->pendingNavigation = null;
        if ($next && $decision !== 'stay') {
            $this->openSelection($next['selection'], $next['id'], $next['section'] ?? null, $next['locale'] ?? null);
        }
    }

    /** Compare the complete editable payload with its locked clean snapshot. @since 0.2.0 */
    public function isDirty(): bool
    {
        return $this->modalOpen && $this->modalData !== $this->cleanData;
    }

    /** Keep native aliases and saved-state feedback in sync with editable fields. @since 0.2.0 */
    public function updated(string $name): void
    {
        parent::updated($name);
        if (str_starts_with($name, 'modalData.')) {
            $this->saved = false;
        }
    }

    /** Keep the shared provider's validation, transactions and question revisions. */
    public function saveModal(): void
    {
        ManagerAccess::authorize(write: true);
        if (!$this->modalOpen) {
            throw new HttpException(422);
        }
        $this->validateModalData();
        $id = $this->provider()->saveModal($this->modalData, $this->modalRecordId, $this->modalMode);
        $selection = match ($this->selection) {
            'new-module' => 'module-details',
            'new-lesson' => 'lesson',
            'new-question' => 'question',
            default => $this->selection,
        };
        $this->openSelection($selection, (int) $id);
        $this->saved = true;
        $this->dispatch('evo-ui:form.saved', preset: $this->preset, recordId: $id);
        $this->dispatch('slms-workspace-saved');
    }

    /** Render one settings section while the provider retains the other stored settings. @since 0.2.0 */
    public function modalFields(): array
    {
        $fields = parent::modalFields();
        if ($this->selection !== 'settings') {
            return $fields;
        }
        $tab = match ($this->settingsSection) {
            'page' => $this->settingsLocale,
            'notifications' => 'notifications_' . $this->settingsLocale,
            default => $this->settingsSection,
        };
        return array_values(array_map(static function (array $field): array {
            unset($field['tab']);
            return $field;
        }, array_filter($fields, function (array $field) use ($tab): bool {
            if (($field['tab'] ?? '') !== $tab) {
                return false;
            }
            if ($tab !== 'seo') {
                return true;
            }
            $name = $field['name'];
            return !preg_match('/details\.seo\.(uk|en)\./', $name, $locale)
                ? (!str_starts_with($name, 'seo_') || $name === 'seo_' . $this->settingsLocale)
                : $locale[1] === $this->settingsLocale;
        })));
    }

    /** Resolve the translated title for the current lecture editor. @since 0.2.0 */
    public function modalTitle(): string
    {
        return $this->preset === 'slms.lessons'
            ? __('sLMS::workspace.' . ($this->modalMode === 'create' ? 'create_lecture' : 'edit_lecture'))
            : parent::modalTitle();
    }

    /** Move a sibling without changing the selected record or its unsaved form. @since 0.2.0 */
    public function moveOutline(string $kind, int $id, string $direction): void
    {
        ManagerAccess::authorize(write: true);
        if (!in_array($direction, ['up', 'down'], true)) {
            throw new HttpException(422);
        }
        $this->outlineProvider($kind, $id)->moveRow($id, $direction);
    }

    /** Evo UI's drag handles pass the destination index within one sibling list. */
    public function sortOutline(string $uid, int $position, string $targetGroupUid = ''): void
    {
        ManagerAccess::authorize(write: true);
        [$kind, $id] = array_pad(explode(':', $uid, 2), 2, '');
        if (!ctype_digit($id) || $position < 0) {
            throw new HttpException(422);
        }
        $provider = $this->outlineProvider($kind, (int) $id);
        $siblings = $kind === 'module'
            ? $this->course()->modules()
            : Lesson::query()->findOrFail((int) $id)->module->lessons();
        $expectedGroup = $kind === 'module' ? 'course:' . $this->courseId : 'module:' . $siblings->getParent()->id;
        if ($targetGroupUid !== '' && $targetGroupUid !== $expectedGroup) {
            return;
        }
        $ids = $siblings->pluck('id')->reject(fn ($value) => (int) $value === (int) $id)->values();
        if ($ids->isEmpty()) {
            return;
        }
        $position = min($position, $ids->count());
        $target = (int) ($ids[$position] ?? $ids->last());
        $provider->reorderRow((int) $id, $target, $position === $ids->count() ? 'after' : 'before');
    }

    /** Scope every inherited Evo UI action to the locked course and current parent. */
    protected function provider(): object
    {
        ManagerAccess::authorize();
        $this->course();
        if ($this->preset === 'slms.courses') {
            if ($this->modalRecordId !== null && $this->modalRecordId !== $this->courseId) {
                throw new NotFoundHttpException();
            }
        } elseif ($this->preset === 'slms.modules') {
            if (($this->context['parent_id'] ?? null) !== $this->courseId) {
                throw new NotFoundHttpException();
            }
            if ($this->modalRecordId !== null) {
                $this->course()->modules()->findOrFail($this->modalRecordId);
            }
        } elseif (in_array($this->preset, ['slms.lessons', 'slms.assessment'], true)) {
            $module = $this->course()->modules()->findOrFail($this->moduleId);
            $parent = $this->context[$this->preset === 'slms.lessons' ? 'parent_id' : 'module'] ?? null;
            if ($parent !== (int) $module->id) {
                throw new NotFoundHttpException();
            }
            if ($this->modalRecordId !== null && $this->preset === 'slms.lessons') {
                $module->lessons()->findOrFail($this->modalRecordId);
            }
        } else {
            throw new NotFoundHttpException();
        }
        return parent::provider();
    }

    private function outlineProvider(string $kind, int $id): CurriculumTableData
    {
        if (!in_array($kind, ['module', 'lesson'], true)) {
            throw new HttpException(422);
        }
        if ($kind === 'module') {
            $this->course()->modules()->findOrFail($id);
            $parentId = $this->courseId;
        } else {
            $lesson = Lesson::query()->whereHas('module', fn ($query) => $query->where('course_id', $this->courseId))->findOrFail($id);
            $parentId = (int) $lesson->module_id;
        }
        return new CurriculumTableData(['parent_id' => $parentId], ['key' => 'slms.' . $kind . 's']);
    }

    /** Resolve the locked course on every server action. @since 0.2.0 */
    private function course(): Course
    {
        return Course::query()->findOrFail($this->courseId);
    }

    /** Load a scoped record, preserving locked section/language state across saves. @since 0.2.0 */
    private function openSelection(string $selection, int $id, ?string $section = null, ?string $locale = null): void
    {
        if (!in_array($selection, [
            'empty', 'back', 'settings', 'module', 'module-details', 'lesson', 'assessment', 'assessment-list', 'question',
            'new-module', 'new-lesson', 'new-question',
        ], true)) {
            throw new NotFoundHttpException();
        }
        $this->settingsSection = $section ?? $this->settingsSection;
        $this->settingsLocale = $locale ?? $this->settingsLocale;
        $course = $this->course();
        if ($selection === 'empty' && ($first = $course->modules()->first(['id']))) {
            $selection = 'module';
            $id = (int) $first->id;
        }
        if ($selection === 'back') {
            $this->dispatch('slms-close-course')->to(ModulePanel::class);
            return;
        }
        if (str_starts_with($selection, 'new-') || $selection === 'question') {
            ManagerAccess::authorize(write: true);
        }

        $moduleId = null;
        $recordId = $id;
        $preset = 'slms.courses';
        $context = [];
        if (in_array($selection, ['module', 'module-details', 'new-module'], true)) {
            if (in_array($selection, ['module', 'module-details'], true)) {
                $moduleId = (int) $course->modules()->findOrFail($id)->id;
            }
            $preset = 'slms.modules';
            $context = ['parent_id' => $this->courseId];
        } elseif ($selection === 'lesson') {
            $lesson = Lesson::query()->whereHas('module', fn ($query) => $query->where('course_id', $this->courseId))->findOrFail($id);
            $moduleId = (int) $lesson->module_id;
            $preset = 'slms.lessons';
            $context = ['parent_id' => $moduleId];
        } elseif (in_array($selection, ['new-lesson', 'assessment', 'assessment-list', 'new-question', 'question'], true)) {
            $moduleId = $selection === 'question' ? $this->moduleId : $id;
            $course->modules()->findOrFail($moduleId);
            $preset = $selection === 'new-lesson' ? 'slms.lessons' : 'slms.assessment';
            $context = ['parent_id' => $moduleId, 'module' => $moduleId];
        } elseif ($selection === 'settings') {
            $recordId = $this->courseId;
        }

        if (in_array($selection, ['assessment', 'assessment-list', 'question', 'new-question'], true)) {
            $module = $course->modules()->findOrFail($moduleId);
            if ($module->kind === 'introduction') {
                throw new NotFoundHttpException();
            }
            if ($selection === 'assessment' && ManagerAccess::allows(write: true)) {
                $firstQuestion = $module->assessment?->questions()->first(['id']);
                if ($firstQuestion) {
                    $selection = 'question';
                    $recordId = (int) $firstQuestion->id;
                }
            }
        }
        parent::closeModal();
        $this->selection = $selection;
        $this->moduleId = $moduleId;
        $this->preset = $preset;
        $this->context = $context;
        $this->page = 1;
        $this->saved = false;
        if (ManagerAccess::allows(write: true) && !in_array($selection, ['empty', 'module', 'assessment', 'assessment-list'], true)) {
            if (str_starts_with($selection, 'new-')) {
                parent::openCreateModal();
            } else {
                parent::openEditModal($recordId);
            }
        } elseif (in_array($selection, ['settings', 'module', 'module-details', 'lesson'], true)) {
            $this->modalRecordId = $recordId;
            $this->modalMode = 'edit';
        }
        if ($this->modalOpen) {
            $this->normalizeEditorValues(parent::modalFields());
        }
        $this->cleanData = $this->modalData;
    }

    /** Rich editors represent missing optional text as an empty string. */
    private function normalizeEditorValues(array $fields, string $prefix = ''): void
    {
        foreach ($fields as $field) {
            $path = $prefix . $field['name'];
            $type = $field['type'] ?? 'text';
            if ($type === 'editor') {
                $value = Arr::get($this->modalData, $path);
                if ($value === null || (is_string($value) && preg_match('/\A(?:\s|&nbsp;|<p>|<\/p>|<br\s*\/?>)*\z/i', $value))) {
                    Arr::set($this->modalData, $path, '');
                }
            }
            if (!in_array($type, ['builder', 'items'], true)) {
                continue;
            }
            $entries = Arr::get($this->modalData, $path, []);
            if (!is_array($entries)) {
                continue;
            }
            $blocks = $type === 'builder' ? array_column($this->modalBuilderBlocks($field), 'fields', 'type') : [];
            foreach ($entries as $index => $entry) {
                $children = $type === 'builder' ? ($blocks[$entry['type'] ?? ''] ?? []) : ($field['fields'] ?? []);
                $this->normalizeEditorValues($children, $path . '.' . $index . ($type === 'builder' ? '.data.' : '.'));
            }
        }
    }

    /** Load outline summaries and prompts, exposing answer keys only in a writable editor. @since 0.2.0 */
    public function render(): View
    {
        ManagerAccess::authorize();
        $canWrite = ManagerAccess::allows(write: true);
        if (!$canWrite && $this->modalOpen) {
            $recordId = $this->modalRecordId;
            parent::closeModal();
            $this->modalRecordId = $recordId;
            $this->cleanData = [];
            if (in_array($this->selection, ['question', 'new-question'], true)) {
                $this->openSelection('assessment', (int) $this->moduleId);
            }
        }
        $course = $this->course();
        $modules = $course->modules()->with([
            'lessons' => fn ($query) => $query->select(['id', 'module_id', 'title', 'position', 'published', 'duration_seconds']),
            'assessment' => fn ($query) => $query->withCount('questions'),
        ])->get();
        $assessmentReady = \Illuminate\Support\Facades\Schema::hasTable((new AssessmentQuestion())->getTable())
            && \Illuminate\Support\Facades\Schema::hasTable((new AssessmentOption())->getTable())
            && \Illuminate\Support\Facades\Schema::hasTable('s_lms_assessments');
        $questions = [];
        $questionCount = 0;
        if ($assessmentReady && in_array($this->selection, ['assessment', 'assessment-list'], true)) {
            $questions = $this->provider()->rows($this->page, $this->perPage);
            $questionCount = $this->provider()->total();
        }
        $module = $this->moduleId ? $course->modules()->findOrFail($this->moduleId) : null;
        $record = match ($this->selection) {
            'settings' => $course,
            'module', 'module-details' => $module,
            'lesson' => $module?->lessons()->findOrFail($this->modalRecordId ?? $this->selectedId),
            default => null,
        };

        $questionNavigation = $module?->assessment?->questions()->orderBy('position')->orderBy('id')->get(['id', 'prompt']) ?? collect();
        $questionIndex = $questionNavigation->search(fn ($question) => (int) $question->id === $this->modalRecordId);
        $lectureIds = $module?->lessons()->pluck('id') ?? collect();
        $lectureIndex = $lectureIds->search($this->modalRecordId);
        $nextLectureId = $lectureIndex === false ? null : $lectureIds->get($lectureIndex + 1);

        return view('sLMS::livewire.course-workspace', [
            'course' => $course, 'modules' => $modules, 'module' => $module, 'record' => $record,
            'canWrite' => $canWrite, 'assessmentReady' => $assessmentReady,
            'questions' => $questions, 'questionCount' => $questionCount, 'controller' => $this,
            'questionNavigation' => $questionNavigation, 'questionIndex' => $questionIndex,
            'nextLectureId' => $nextLectureId,
        ]);
    }
}
