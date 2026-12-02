<?php
/** Module authoring regressions run inside structured-media.php's disposable database. */

$db->schema()->drop('s_lms_module_trainers');
$repository->log('2026_12_01_000005_create_s_lms_schema', 2);
$beforeTrainersUpgrade = json_encode($db->table('s_lms_lessons')->get());
$migration->up();
same(true, $db->schema()->hasTable('s_lms_module_trainers'), 'Previous module schema receives trainer table');
same($beforeTrainersUpgrade, json_encode($db->table('s_lms_lessons')->get()), 'Trainer upgrade leaves saved lectures untouched');
same(0, $db->table('s_lms_module_trainers')->count(), 'Upgrade imports no trainer or project data');

$trainerProvider = new Seiger\sLMS\Tables\TrainersTableData(['parent_id' => 1]);
$trainerA = $trainerProvider->saveModal(['name' => 'Trainer A', 'role' => 'Instructor', 'description' => 'Biography', 'image' => 'assets/images/trainer.png']);
$trainerB = $trainerProvider->saveModal(['name' => 'Trainer B', 'role' => '', 'description' => '', 'image' => '']);
same(2, $trainerProvider->total(), 'Module supports several trainers');
same([$trainerA, $trainerB], Seiger\sLMS\Models\Module::findOrFail(1)->trainers()->pluck('id')->all(), 'Trainer order is stable');
same('https://example.test/subsite/assets/images/trainer.png', Seiger\sLMS\Support\LessonMedia::publicUrl('assets/images/trainer.png'), 'Trainer image respects site subdirectory');
same('', Seiger\sLMS\Support\LessonMedia::publicUrl('javascript:alert(1)'), 'Unsafe image is never rendered');
foreach (['', 'javascript:alert(1)'] as $badTrainerValue) {
    $badTrainer = $trainerProvider->modalData($trainerA);
    $badTrainer[$badTrainerValue === '' ? 'name' : 'image'] = $badTrainerValue;
    try { $trainerProvider->saveModal($badTrainer, $trainerA, 'edit'); throw new RuntimeException('Invalid trainer accepted'); }
    catch (Illuminate\Validation\ValidationException) {}
}
same('Trainer A', $trainerProvider->modalData($trainerA)['name'], 'Invalid save is atomic');
$otherTrainers = new Seiger\sLMS\Tables\TrainersTableData(['parent_id' => 2]);
try { $otherTrainers->modalData($trainerA); throw new RuntimeException('Foreign trainer read accepted'); }
catch (Illuminate\Database\Eloquent\ModelNotFoundException) {}
try { $otherTrainers->saveModal(['name' => 'Foreign overwrite'], $trainerA, 'edit'); throw new RuntimeException('Foreign trainer save accepted'); }
catch (Illuminate\Database\Eloquent\ModelNotFoundException) {}
same('Trainer A', $trainerProvider->modalData($trainerA)['name'], 'Foreign save leaves the profile unchanged');
try { $otherTrainers->remove($trainerA); throw new RuntimeException('Foreign trainer delete accepted'); }
catch (Illuminate\Database\Eloquent\ModelNotFoundException) {}

$author = new Seiger\sLMS\Components\CourseWorkspace();
$author->mount(context: ['course_id' => 1]);
$author->requestOpen('new-trainer', 1);
same('slms.trainers', $author->preset, 'Add trainer uses native provider');
same(['name', 'role', 'image', 'description'], array_column($author->modalFields(), 'name'), 'Trainer fields are structured');
$author->modalData['name'] = 'Trainer C';
$author->saveModal();
same('module', $author->selection, 'Trainer save returns to module');
same(3, $trainerProvider->total(), 'Workspace persists a third trainer');
$author->requestOpen('trainer', $trainerA);
$author->modalData['role'] = 'Updated role';
$author->requestOpen('module', 1);
same('trainer', $author->selection, 'Unsaved trainer blocks navigation');
$author->resolveNavigation('save');
same('Updated role', $trainerProvider->modalData($trainerA)['role'], 'Guard saves the trainer before navigation');

$mediaBeforeInline = Seiger\sLMS\Models\Lesson::findOrFail(8)->only(['content', 'attachments', 'details', 'slug']);
$author->requestOpen('lesson-inline', 8);
same(['title', 'details.longtitle', 'video_url', 'duration', 'details.image', 'published'], array_column($author->modalFields(), 'name'), 'Inline form includes headings and the lecture image');
same('sLMS::workspace.heading', $author->modalFields()[0]['label'], 'Lecture title field uses heading label');
$author->modalData['title'] = 'Updated inline title';
$author->modalData['duration'] = '24:05';
$author->saveModal();
same('lesson-inline', $author->selection, 'Save keeps the lecture expanded');
same(false, $author->isDirty(), 'Successful inline save resets guard');
same(1445, Seiger\sLMS\Models\Lesson::findOrFail(8)->duration_seconds, 'Inline duration persists exact seconds');
same($mediaBeforeInline, Seiger\sLMS\Models\Lesson::findOrFail(8)->only(['content', 'attachments', 'details', 'slug']), 'Quick save preserves hidden media and source backup');
$author->modalData['details']['longtitle'] = '  Extended lecture heading  ';
$author->saveModal();
same('Extended lecture heading', Seiger\sLMS\Models\Lesson::findOrFail(8)->details['longtitle'], 'Extended heading persists separately and trims surrounding spaces');
same('Updated inline title', Seiger\sLMS\Models\Lesson::findOrFail(8)->title, 'Extended heading does not replace the primary heading');
$headingProvider = new Seiger\sLMS\Tables\CurriculumTableData(['parent_id' => 1], ['key' => 'slms.lessons']);
$headingData = $headingProvider->modalData(8);
unset($headingData['details']['longtitle']);
$headingProvider->saveModal($headingData, 8, 'edit');
same('Extended lecture heading', $headingProvider->modalData(8)['details']['longtitle'], 'Older callers cannot erase omitted extended headings');
foreach ([str_repeat('x', 256), ['invalid']] as $invalidHeading) {
    $headingData = $headingProvider->modalData(8);
    $headingData['title'] = 'Rejected primary heading';
    $headingData['details']['longtitle'] = $invalidHeading;
    try { $headingProvider->saveModal($headingData, 8, 'edit'); throw new RuntimeException('Invalid extended heading accepted'); }
    catch (Illuminate\Validation\ValidationException) {}
}
same('Updated inline title', Seiger\sLMS\Models\Lesson::findOrFail(8)->title, 'Invalid extended heading rejects the entire save');
$author->modalData['details']['longtitle'] = '';
$author->saveModal();
same('', $headingProvider->modalData(8)['details']['longtitle'], 'Extended heading is optional and can be cleared');
same($mediaBeforeInline, Seiger\sLMS\Models\Lesson::findOrFail(8)->only(['content', 'attachments', 'details', 'slug']), 'Heading updates preserve media and unknown source metadata');
$author->modalData['details']['image'] = 'assets/images/quick-lecture.png';
$author->saveModal();
same('assets/images/quick-lecture.png', Seiger\sLMS\Models\Lesson::findOrFail(8)->details['image'], 'Quick form saves the selected lecture image');
same($mediaBeforeInline['details']['list_image'] ?? '', Seiger\sLMS\Models\Lesson::findOrFail(8)->details['list_image'] ?? '', 'Quick image save preserves the hidden list image');
$author->modalData['details']['image'] = '';
$author->saveModal();
same('', Seiger\sLMS\Models\Lesson::findOrFail(8)->details['image'], 'Quick form can clear the lecture image without deleting files');
$author->modalData['details']['image'] = 'javascript:alert(1)';
try { $author->saveModal(); throw new RuntimeException('Unsafe quick image accepted'); }
catch (Illuminate\Validation\ValidationException) {}
same('', Seiger\sLMS\Models\Lesson::findOrFail(8)->details['image'], 'Rejected image cannot change the stored lecture');
$author->modalData['details']['image'] = $mediaBeforeInline['details']['image'] ?? '';
$author->saveModal();
$author->modalData['duration'] = 'bad';
try { $author->saveModal(); throw new RuntimeException('Invalid quick save accepted'); }
catch (Illuminate\Validation\ValidationException) {}
same(1445, Seiger\sLMS\Models\Lesson::findOrFail(8)->duration_seconds, 'Rejected quick save keeps stored lecture');
$author->requestOpen('lesson-inline', 9);
same(8, $author->modalRecordId, 'Changing expanded lecture retains invalid unsaved input');
$author->resolveNavigation('discard');
same(9, $author->modalRecordId, 'Discard opens requested lecture');
$author->requestOpen('new-lesson', 1);
$author->modalData['title'] = 'Inline draft';
$author->modalData['duration'] = '10:00';
$author->saveModal();
$newInlineId = $author->modalRecordId;
same('lesson-inline', $author->selection, 'New lecture opens expanded after creation');
same(false, Seiger\sLMS\Models\Lesson::findOrFail($newInlineId)->published, 'New lecture remains a draft');
$author->requestOpen('module', 1);
Seiger\sLMS\Models\Lesson::findOrFail($newInlineId)->delete();

$assessmentSnapshot = json_encode([$db->table('s_lms_assessment_questions')->get(), $db->table('s_lms_assessment_options')->get(), $db->table('s_lms_assessment_attempts')->get()]);
$author->requestOpen('lesson-inline', 8);
$author->modalData['title'] = 'Unsaved quick title';
$author->requestOpen('disable-test', 1);
same(true, Seiger\sLMS\Models\Module::findOrFail(1)->assessment_enabled, 'Dirty guard runs before test toggle');
$author->resolveNavigation('discard');
same(false, Seiger\sLMS\Models\Module::findOrFail(1)->assessment_enabled, 'Module action disables test');
$author->requestOpen('enable-test', 1);
same(true, Seiger\sLMS\Models\Module::findOrFail(1)->assessment_enabled, 'Menu action re-enables saved test');
same('question', $author->selection, 'Enabled test opens existing questions');
same($assessmentSnapshot, json_encode([$db->table('s_lms_assessment_questions')->get(), $db->table('s_lms_assessment_options')->get(), $db->table('s_lms_assessment_attempts')->get()]), 'Toggle retains answer keys and attempts');
$author->requestOpen('enable-test', 1);
same(2, $db->table('s_lms_assessments')->count(), 'Repeated enable creates no duplicate test');
$author->requestOpen('module', 1);
$author->requestOpen('remove-trainer', $trainerB);
same(2, $trainerProvider->total(), 'Workspace removes one module-owned trainer');
foreach (Seiger\sLMS\Models\Module::findOrFail(1)->trainers()->pluck('id') as $trainerId) $trainerProvider->remove($trainerId);
same(0, $trainerProvider->total(), 'Module can have no trainers');
$migration->up();
same(0, $trainerProvider->total(), 'Repeated migration does not seed trainers');

$foreignCourse = Seiger\sLMS\Models\Course::query()->create(['slug' => 'trainer-scope', 'title' => 'Foreign course']);
$foreignModule = $foreignCourse->modules()->create(['slug' => 'trainer-scope', 'title' => 'Foreign module']);
$foreignProvider = new Seiger\sLMS\Tables\TrainersTableData(['parent_id' => $foreignModule->id]);
$foreignTrainer = $foreignProvider->saveModal(['name' => 'Foreign trainer']);
foreach (['trainer', 'remove-trainer'] as $selection) {
    try { $author->requestOpen($selection, $foreignTrainer); throw new RuntimeException('Foreign course trainer accepted'); }
    catch (Illuminate\Database\Eloquent\ModelNotFoundException) {}
}
foreach (['enable-test', 'disable-test', 'new-trainer'] as $selection) {
    try { $author->requestOpen($selection, $foreignModule->id); throw new RuntimeException('Foreign course module action accepted'); }
    catch (Illuminate\Database\Eloquent\ModelNotFoundException) {}
}
$foreignProvider->remove($foreignTrainer);
$foreignModule->delete(); $foreignCourse->delete();

$GLOBALS['mediaTestEvo']->write = false;
foreach ([
    static fn () => $trainerProvider->saveModal(['name' => 'Denied']),
    static fn () => $trainerProvider->remove($trainerA),
    static fn () => $author->requestOpen('new-trainer', 1),
    static fn () => $author->requestOpen('lesson-inline', 8),
    static fn () => $author->requestOpen('disable-test', 1),
] as $operation) {
    try { $operation(); throw new RuntimeException('Read-only manager action accepted'); }
    catch (Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException) {}
}
$GLOBALS['mediaTestEvo']->write = true;

foreach (['en', 'de', 'fr', 'pl', 'ru'] as $locale) {
    $reference = require dirname(__DIR__) . '/lang/uk/workspace.php';
    $translated = require dirname(__DIR__) . '/lang/' . $locale . '/workspace.php';
    same(array_keys($reference), array_keys($translated), 'Workspace locale key parity: ' . $locale);
    if ($locale === 'ru') same($reference, $translated, 'Workspace content consistency');
}

// Render actual Blade components with offline services, not a hand-built HTML facsimile.
$uiRoot = dirname((new ReflectionClass(EvoUI\Livewire\ModuleTable::class))->getFileName(), 3);
$finder->addNamespace('evo', $uiRoot . '/views');
$finder->addNamespace('sLMS', dirname(__DIR__) . '/views');
$container->instance(Illuminate\Contracts\View\Factory::class, $views);
$container->instance(Illuminate\Contracts\Foundation\Application::class, new class {
    /** Supply only the namespace used by Blade component resolution. @since 0.2.0 */
    public function getNamespace() { return 'App\\'; }
});
$renderCompiler = new Illuminate\View\Compilers\BladeCompiler($files, sys_get_temp_dir());
$renderCompiler->anonymousComponentPath($uiRoot . '/views/components', 'evo');
$container->instance('blade.compiler', $renderCompiler);
$views->getEngineResolver()->register('blade', static fn () => new Illuminate\View\Engines\CompilerEngine($renderCompiler));
$manifest = new BladeUI\Icons\IconsManifest($files, sys_get_temp_dir() . '/slms-test-icons.php');
$icons = new BladeUI\Icons\Factory($files, $manifest);
$icons->add('tabler', ['prefix' => 'tabler', 'path' => dirname($uiRoot, 2) . '/secondnetwork/blade-tabler-icons/resources/svg']);
$container->instance(BladeUI\Icons\Factory::class, $icons);
$loader->addMessages('uk', 'workspace', require dirname(__DIR__) . '/lang/uk/workspace.php', 'sLMS');
$loader->addMessages('uk', 'global', require dirname(__DIR__) . '/lang/uk/global.php', 'sLMS');
$loader->addMessages('uk', 'global', require $uiRoot . '/lang/uk/global.php', 'evo');
$translator->setLocale('uk');
$errors = new Illuminate\Support\ViewErrorBag();
$renderModule = static function () use ($author, $views, $errors): string {
    return $views->make('sLMS::workspace.module-overview', $author->render()->getData() + get_object_vars($author) + ['errors' => $errors])->render();
};
require __DIR__ . '/editor-selection.php';
$renderTrainer = $trainerProvider->saveModal(['name' => 'Trainer fixture', 'role' => 'Module instructor']);
$author->requestOpen('trainer', $renderTrainer);
$trainerFormHtml = $views->make('sLMS::workspace.editor', $author->render()->getData() + get_object_vars($author) + ['errors' => $errors])->render();
same(true, str_contains($trainerFormHtml, 'modalData.image'), 'Actual trainer form renders native image picker');
same(true, str_contains($trainerFormHtml, 'modalData.description'), 'Actual trainer form renders optional biography');
$author->requestOpen('module', 1);
$moduleHtml = $renderModule();
same(true, str_contains($moduleHtml, 'Trainer fixture'), 'Actual overview renders trainer profile');
same(true, str_contains($moduleHtml, 'slms-workspace__module-test'), 'Actual overview renders optional test');
same(false, str_contains($moduleHtml, '@js('), 'Actual overview compiles nested directives');
$author->requestOpen('lesson-inline', 8);
$inlineHtml = $renderModule();
same(1, substr_count($inlineHtml, '<form'), 'Only the active lecture mounts a native form');
same(true, str_contains($inlineHtml, 'modalData.video_url'), 'Inline form renders structured video field');
same(true, str_contains($inlineHtml, 'modalData.details.longtitle'), 'Inline form renders the extended heading');
same(true, str_contains($inlineHtml, 'slms-workspace__lecture-heading'), 'Quick form groups the image with its headings');
same(true, str_contains($inlineHtml, 'wire:model.live="modalData.details.image"'), 'Quick form exposes the main image through the native media browser');
same(false, str_contains($inlineHtml, 'slms-workspace__advanced'), 'Lecture image no longer needs an additional settings section');
same(false, str_contains($inlineHtml, 'data-evo-rich-editor'), 'Quick editor does not mount hidden rich text');
if ($proofDirectory = getenv('SLMS_UI_PROOF_DIR')) {
    file_put_contents($proofDirectory . '/module.html', $moduleHtml);
    file_put_contents($proofDirectory . '/inline.html', $inlineHtml);
}
$author->requestOpen('module', 1);
$trainerProvider->remove($renderTrainer);
$author->requestOpen('disable-test', 1);
$emptyOptionalHtml = $renderModule();
same(false, str_contains($emptyOptionalHtml, 'class="slms-workspace__trainers"'), 'No trainer placeholder row is rendered');
same(false, str_contains($emptyOptionalHtml, 'class="slms-workspace__module-test"'), 'No disabled test placeholder is rendered');
$author->requestOpen('enable-test', 1);
$author->requestOpen('module', 1);

echo "PASS module authoring: optional trainers, scoped CRUD, native quick saves, media retention, test toggles and permissions\n";
