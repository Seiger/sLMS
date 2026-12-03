<?php
/** Disposable SQLite regression checks; never uses the configured site database. */
function evo() { return $GLOBALS['mediaTestEvo']; }
function app($abstract = null, array $parameters = []) {
    $container = Illuminate\Container\Container::getInstance();
    return $abstract === null ? $container : $container->make($abstract, $parameters);
}
// A package checkout may reuse a site's dependencies without loading that site's sLMS classes.
$testAutoload = getenv('SLMS_TEST_AUTOLOAD') ?: (is_file(dirname(__DIR__) . '/vendor/autoload.php') ? dirname(__DIR__) . '/vendor/autoload.php' : dirname(__DIR__, 3) . '/autoload.php');
$testLoader = require $testAutoload;
$testLoader->setClassMapAuthoritative(false);
$testLoader->addPsr4('Seiger\\sLMS\\', dirname(__DIR__) . '/src/', true);
$packageSource = dirname(__DIR__) . '/src/';
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($packageSource, FilesystemIterator::SKIP_DOTS)) as $sourceFile) {
    if ($sourceFile->getExtension() === 'php') {
        $class = 'Seiger\\sLMS\\' . str_replace(['/', '\\'], '\\', substr($sourceFile->getPathname(), strlen($packageSource), -4));
        $testLoader->addClassMap([$class => $sourceFile->getPathname()]);
    }
}
if (realpath((new ReflectionClass(Seiger\sLMS\Models\Course::class))->getFileName()) !== realpath($packageSource . 'Models/Course.php')) {
    throw new RuntimeException('Tests must load the sLMS checkout under test.');
}

use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Support\Facades\Facade;
use Seiger\sLMS\Support\LessonMedia;
use Seiger\sLMS\Support\LessonMediaUpgrade;
function same(mixed $expected, mixed $actual, string $message): void {
    if ($expected !== $actual) throw new RuntimeException($message . ': ' . var_export($actual, true));
}
$db = new Manager();
$db->addConnection(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
$db->setAsGlobal(); $db->bootEloquent();
$container = $db->getContainer();
Illuminate\Container\Container::setInstance($container);
$container->instance('db', $db->getDatabaseManager());
$container->bind('db.schema', static fn () => $db->schema());
Facade::setFacadeApplication($container);
$repository = new DatabaseMigrationRepository($db->getDatabaseManager(), 'migrations');
$container->instance('migration.repository', $repository);
$repository->createRepository();
$migration = require dirname(__DIR__) . '/database/migrations/2026_12_03_000001_create_s_lms_schema.php';
$migration->up();
same(true, $db->schema()->hasColumn('s_lms_lessons', 'attachments'), 'Fresh schema');
same(true, $db->schema()->hasColumn('s_lms_modules', 'assessment_enabled'), 'Fresh optional tests schema');
same(false, $db->schema()->hasColumn('s_lms_modules', 'kind'), 'Fresh schema has no section types');
same(570, LessonMedia::seconds('9,5'), 'Decimal minutes');
same(1290, LessonMedia::seconds('21:30'), 'Minute and second input');
same('75:03', LessonMedia::duration(4503), 'Long duration');
same(null, LessonMedia::seconds(''), 'Optional duration');
foreach (['-1', '10:60', '0.001', '1e3', '999999999999999'] as $invalid) {
    try { LessonMedia::seconds($invalid); throw new RuntimeException('Invalid duration accepted'); }
    catch (InvalidArgumentException) {}
}
foreach (['javascript:alert(1)', '//example.test/a.pdf', '/a/../b.pdf', '/a/%2e%2e/b.pdf', 'a\\b.pdf'] as $path) same(false, LessonMedia::safePath($path), 'Unsafe media path');
same(true, LessonMedia::safePath('/assets/files/material.pdf'), 'Local media');
$html = '<p>Lecture introduction.</p><p>9,5 хв</p><p><img src="/assets/images/lecture.png" alt="Cover"></p>'
    . '<p><a href="https://vimeo.com/123456789/abcdef" target="_blank">Відеолекція</a></p>'
    . '<h3>Додаткові матеріали</h3><ul><li><a href="/assets/files/a.pdf">PDF</a></li><li><a href="/assets/files/b.xlsx">Workbook</a></li></ul>';
$media = LessonMedia::extract($html);
same(570, $media['duration_seconds'], 'Extract duration');
same('https://vimeo.com/123456789/abcdef', $media['video_url'], 'Extract video');
same(2, count($media['attachments']), 'Extract files');
same('<p>Lecture introduction.</p>', $media['content'], 'Retain description');
$mixed = '<p>Read <a href="https://vimeo.com/123">video</a> first.</p><ul><li><a href="/a.pdf">PDF</a> and notes</li></ul>';
same($mixed, LessonMedia::extract($mixed)['content'], 'Mixed content stays byte exact');
$db->schema()->table('s_lms_lessons', static fn ($table) => $table->dropColumn(['video_url', 'duration_seconds', 'attachments', 'details']));
$db->schema()->table('s_lms_modules', static function ($table) {
    $table->dropColumn('assessment_enabled');
    $table->string('kind', 24)->default('module');
});
$db->table('s_lms_courses')->insert(['id' => 1, 'slug' => 'sample', 'title' => 'Sample']);
$db->table('s_lms_modules')->insert(['id' => 1, 'course_id' => 1, 'slug' => 'module', 'title' => 'Module', 'position' => 5]);
$db->table('s_lms_lessons')->insert(['id' => 8, 'module_id' => 1, 'slug' => 'lecture', 'title' => 'Lecture', 'content' => $html, 'position' => 7, 'updated_at' => '2026-01-01 00:00:00']);
$db->table('s_lms_modules')->insert(['id' => 2, 'course_id' => 1, 'title' => 'Former introduction', 'slug' => 'introduction', 'kind' => 'introduction']);
$db->table('s_lms_assessments')->insert(['id' => 1, 'module_id' => 1]);
$db->table('s_lms_assessment_questions')->insert(['id' => 1, 'assessment_id' => 1, 'prompt' => 'Question', 'position' => 1, 'revision' => 3]);
$db->table('s_lms_assessment_options')->insert([
    ['id' => 1, 'question_id' => 1, 'text' => 'Answer', 'is_correct' => true, 'position' => 1],
    ['id' => 2, 'question_id' => 1, 'text' => 'Other', 'is_correct' => false, 'position' => 2],
]);
$keyBefore = json_encode($db->table('s_lms_assessment_options')->get());
$repository->log('2026_11_22_000004_create_s_lms_schema', 1);
$migration->up();
same(1, (int) $db->table('s_lms_modules')->where('id', 1)->value('assessment_enabled'), 'Existing assessment stays enabled');
same(0, (int) $db->table('s_lms_modules')->where('id', 2)->value('assessment_enabled'), 'Module without assessment starts disabled');
same(false, $db->schema()->hasColumn('s_lms_modules', 'kind'), 'Upgrade removes legacy section types');
$lesson = $db->table('s_lms_lessons')->find(8);
$details = json_decode($lesson->details, true, 512, JSON_THROW_ON_ERROR);
same($html, $details['legacy_content'], 'Byte exact backup');
same(hash('sha256', $html), $details['legacy_content_sha256'], 'Backup checksum');
same(570, $lesson->duration_seconds, 'Backfilled duration');
same(7, $lesson->position, 'Position preserved');
same('2026-01-01 00:00:00', $lesson->updated_at, 'Timestamp preserved');
same($keyBefore, json_encode($db->table('s_lms_assessment_options')->get()), 'Answer keys preserved');
same(3, $db->table('s_lms_assessment_questions')->value('revision'), 'Question revision preserved');
$snapshot = json_encode($lesson); $migration->up();
same($snapshot, json_encode($db->table('s_lms_lessons')->find(8)), 'Upgrade idempotency');
$db->table('s_lms_lessons')->insert(['id' => 9, 'module_id' => 1, 'slug' => 'manual', 'title' => 'Manual', 'content' => $html, 'video_url' => 'https://example.test/manual.mp4', 'duration_seconds' => 14, 'attachments' => '[]', 'details' => '{"custom":"keep"}']);
LessonMediaUpgrade::run(); $manual = $db->table('s_lms_lessons')->find(9);
same($html, $manual->content, 'Manual media keeps original description');
same(14, $manual->duration_seconds, 'Manual duration preserved');
same('https://example.test/manual.mp4', $manual->video_url, 'Manual video preserved');
same('keep', json_decode($manual->details, true)['custom'], 'Unknown metadata preserved');
$migration->down();
same(2, $db->table('s_lms_lessons')->count(), 'Upgrade rollback retains learning data');
echo "PASS structured media: extraction, precision, paths, fresh/upgrade schema, backups, idempotency, manual fields and rollback\n";

// Exercise the actual provider and workspace actions with a synthetic manager session.
define('IN_MANAGER_MODE', true);
$_SESSION = ['mgrValidated' => true, 'mgrInternalKey' => 1, 'mgrRole' => 1];
$GLOBALS['mediaTestEvo'] = new class {
    public array $modulesFromFile;
    public bool $write = true;
    public bool $settingsPermission = true;
    public bool $slmsPermission = true;
    public bool $slmsSettingsPermission = true;
    public array $cacheClears = [];
    public function clearCache($type): void { $this->cacheClears[] = $type; }
    public array $editors = ['eTinyMCE', 'dTuiEditor'];
    public array $configValues = [];
    public string $systemEditor = 'eTinyMCE';
    public function __construct() { $this->modulesFromFile = [md5('sLMS') => ['name' => 'sLMS']]; }
    public function getLoginUserID($context) { return 1; }
    public function hasPermission($permission, $context = '') { return ($permission !== 'save_document' || $this->write) && ($permission !== 'settings' || $this->settingsPermission) && ($permission !== 'slms' || $this->slmsPermission) && ($permission !== 'slms_settings' || $this->slmsSettingsPermission); }
    public function getConfig($key, $fallback = '') { return $this->configValues[$key] ?? ($key === 'which_editor' ? $this->systemEditor : $fallback); }
    public function invokeEvent($event, array $parameters = []) {
        if ($event === 'OnRichTextEditorRegister') return $this->editors;
        if ($event === 'OnRichTextEditorInit') return ['<span data-test-editor="' . htmlspecialchars($parameters['editor']) . '"></span>'];
        return [];
    }
};
$loader = new Illuminate\Translation\ArrayLoader();
$translator = new Illuminate\Translation\Translator($loader, 'en');
$container->instance('translator', $translator);
$validation = new Illuminate\Validation\Factory($translator, $container);
$validation->setPresenceVerifier(new Illuminate\Validation\DatabasePresenceVerifier($db->getDatabaseManager()));
$container->instance('validator', $validation);
$config = new Illuminate\Config\Repository(array_replace_recursive($container['config']->all(), ['slms' => require dirname(__DIR__) . '/config/curriculum/table.php']));
$config->set('slms.assessment.table', require dirname(__DIR__) . '/config/assessment/table.php');
$config->set('slms.courses.table', require dirname(__DIR__) . '/config/courses/table.php');
$container->instance('config', $config);
$files = new Illuminate\Filesystem\Filesystem();
$finder = new Illuminate\View\FileViewFinder($files, []);
$views = new Illuminate\View\Factory(new Illuminate\View\Engines\EngineResolver(), $finder, new Illuminate\Events\Dispatcher($container));
$container->instance('view', $views);
// Course rows expose the same cover payload to Evo UI's table and list renderers.
define('EVO_SITE_URL', 'https://example.test/subsite/');
$courseProvider = new Seiger\sLMS\Tables\CoursesTableData();
same(['src' => '', 'alt' => 'Sample'], $courseProvider->rows(1, 30)[0]['cover'], 'Missing course cover uses the shared placeholder');
foreach ([
    ['assets/images/course.png', 'https://example.test/subsite/assets/images/course.png'],
    ['/assets/images/course.png', '/assets/images/course.png'],
    ['https://images.example.test/course.png', 'https://images.example.test/course.png'],
    ['javascript:alert(1)', ''],
] as [$savedCover, $expectedCover]) {
    $db->table('s_lms_courses')->where('id', 1)->update(['details' => json_encode(['general' => ['image' => $savedCover]])]);
    same($expectedCover, $courseProvider->rows(1, 30)[0]['cover']['src'], 'Course cover URL from saved details');
}
$db->table('s_lms_courses')->where('id', 1)->update(['details' => null]);
echo "PASS course covers: saved details, subdirectory URLs, root paths, remote images and empty placeholders\n";
require __DIR__ . '/course-order.php';
require __DIR__ . '/course-materials.php';
$provider = new Seiger\sLMS\Tables\CurriculumTableData(['parent_id' => 1], ['key' => 'slms.lessons']);
$form = $provider->modalData(8);
$form['duration'] = '21:30';
$form['video_url'] = 'https://example.test/video.mp4';
$form['attachments'] = [['title' => 'Notes', 'path' => '/assets/files/notes.pdf']];
$provider->saveModal($form, 8, 'edit');
$edited = Seiger\sLMS\Models\Lesson::findOrFail(8);
same(1290, $edited->duration_seconds, 'Provider saves exact seconds');
same($html, $edited->details['legacy_content'], 'Provider retains source backup');
same($form['attachments'], $edited->attachments, 'Provider saves structured files');
$bad = $form; $bad['attachments'][0]['path'] = 'javascript:alert(1)';
try { $provider->saveModal($bad, 8, 'edit'); throw new RuntimeException('Unsafe attachment accepted'); }
catch (Illuminate\Validation\ValidationException) {}
same('/assets/files/notes.pdf', Seiger\sLMS\Models\Lesson::findOrFail(8)->attachments[0]['path'], 'Rejected save is atomic');
$workspace = new Seiger\sLMS\Components\CourseWorkspace();
$workspace->mount(context: ['course_id' => 1]);
same('module', $workspace->selection, 'Module opens lecture overview');
$workspace->requestOpen('lesson', 8);
same(true, $workspace->modalOpen, 'Lecture editor opens');
$attachmentCount = count($workspace->modalData['attachments']);
$workspace->addModalItem('attachments');
same($attachmentCount + 1, count($workspace->modalData['attachments']), 'Native attachment addition');
$workspace->removeModalItem('attachments', $attachmentCount);
same($attachmentCount, count($workspace->modalData['attachments']), 'Native attachment removal');
same(false, $workspace->isDirty(), 'Removing an unsaved attachment restores the original payload');
$workspace->modalData['title'] = 'Unsaved title';
$workspace->requestSettings('seo', 'en');
same('lesson', $workspace->selection, 'Dirty form blocks navigation');
same('en', $workspace->pendingNavigation['locale'], 'Pending language retained');
$workspace->resolveNavigation('discard');
same('settings', $workspace->selection, 'Discard changes section');
same('seo', $workspace->settingsSection, 'SEO section');
same('en', $workspace->settingsLocale, 'SEO language');
$workspace->requestOpen('lesson', 8);
$workspace->modalData['title'] = 'Temporary title';
$workspace->requestSettings('general');
same(true, $workspace->pendingNavigation !== null, 'Real edit queues confirmation');
$workspace->modalData = $workspace->cleanData;
$workspace->requestSettings('seo', 'en');
same(null, $workspace->pendingNavigation, 'Reverted edit clears obsolete settings confirmation');
$workspace->requestOpen('lesson', 8);
$workspace->modalData['title'] = 'Temporary title';
$workspace->requestOpen('module', 1);
$workspace->modalData = $workspace->cleanData;
$workspace->requestOpen('module', 1);
same(null, $workspace->pendingNavigation, 'Reverted edit clears obsolete item confirmation');
$workspace->requestSettings('seo', 'en');
$seoFields = array_column($workspace->modalFields(), 'name');
same(true, in_array('details.seo.en.title', $seoFields, true), 'Current SEO language');
same(false, in_array('details.seo.uk.title', $seoFields, true), 'Other SEO language hidden');
$workspace->requestOpen('assessment', 1);
same('question', $workspace->selection, 'Test opens first question');
$moduleProvider = new Seiger\sLMS\Tables\CurriculumTableData(['parent_id' => 1], ['key' => 'slms.modules']);
same(false, $moduleProvider->modalDefaults()['assessment_enabled'], 'New modules default to no test');
same(false, in_array('kind', array_column(config('slms.modules.table.modal.fields'), 'name'), true), 'Section type field removed');
same(true, in_array('assessment_enabled', array_column(config('slms.modules.table.modal.fields'), 'name'), true), 'Optional test checkbox available');
$moduleForm = $moduleProvider->modalData(1);
$moduleForm['published'] = true;
$moduleProvider->saveModal($moduleForm, 1, 'edit');
$db->table('s_lms_courses')->where('id', 1)->update(['published' => true]);
$attempts = new Seiger\sLMS\Services\AssessmentAttempts(new Seiger\sLMS\Support\AssessmentAccess());
$attempt = $attempts->start(1, 7);
$questionSnapshot = json_encode($db->table('s_lms_assessment_questions')->get());
$optionSnapshot = json_encode($db->table('s_lms_assessment_options')->get());
$moduleForm['assessment_enabled'] = false;
$moduleProvider->saveModal($moduleForm, 1, 'edit');
same(false, Seiger\sLMS\Models\Module::findOrFail(1)->assessment_enabled, 'Existing test can be disabled');
$migration->up();
same(false, Seiger\sLMS\Models\Module::findOrFail(1)->assessment_enabled, 'Repeated migration does not re-enable a disabled test');
$blocked = new Seiger\sLMS\Components\CourseWorkspace();
$blocked->mount(context: ['course_id' => 1]);
try { $blocked->requestOpen('assessment', 1); throw new RuntimeException('Disabled test opened in workspace'); }
catch (Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {}
foreach ([
    static fn () => $attempts->module(1, 7),
    static fn () => $attempts->start(1, 7),
    static fn () => $attempts->find($attempt->id, 7),
    static fn () => $attempts->save($attempt->id, 7, [1 => [1]]),
    static fn () => $attempts->save($attempt->id, 7, [1 => [1]], true),
] as $operation) {
    try { $operation(); throw new RuntimeException('Learner accessed a disabled test'); }
    catch (Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {}
}
$questionData = ['prompt' => 'Question', 'options' => [['text' => 'Yes', 'is_correct' => true], ['text' => 'No', 'is_correct' => false]]];
try { (new Seiger\sLMS\Tables\AssessmentTableData(['module' => 1]))->saveModal($questionData); throw new RuntimeException('Disabled test accepted a question'); }
catch (Symfony\Component\HttpKernel\Exception\HttpException $error) { same(422, $error->getStatusCode(), 'Disabled editor rejects writes'); }
same($questionSnapshot, json_encode($db->table('s_lms_assessment_questions')->get()), 'Disabling retains questions and revisions');
same($optionSnapshot, json_encode($db->table('s_lms_assessment_options')->get()), 'Disabling retains answer keys');
same(1, $db->table('s_lms_assessment_versions')->count(), 'Frozen version retained');
same(1, $db->table('s_lms_assessment_attempts')->count(), 'Attempt retained');
same(null, $attempt->fresh()->submitted_at, 'Rejected submit does not finish an attempt');
$moduleForm['assessment_enabled'] = true;
$moduleProvider->saveModal($moduleForm, 1, 'edit');
same($attempt->id, $attempts->start(1, 7)->id, 'Re-enabling resumes the saved attempt');
same(1, $attempts->save($attempt->id, 7, [1 => [1]], true)->score, 'Re-enabled test still grades correctly');
$testProvider = new Seiger\sLMS\Tables\AssessmentTableData(['module' => 2]);
try { $testProvider->saveModal($questionData); throw new RuntimeException('Disabled module accepted a question'); }
catch (Symfony\Component\HttpKernel\Exception\HttpException $error) { same(422, $error->getStatusCode(), 'Module without test rejects questions'); }
same(1, $db->table('s_lms_assessments')->count(), 'Disabled module has no assessment created');
$secondModule = $moduleProvider->modalData(2);
$secondModule['assessment_enabled'] = true;
$moduleProvider->saveModal($secondModule, 2, 'edit');
$secondQuestion = $testProvider->saveModal($questionData);
$workspace->requestOpen('assessment', 2);
same($secondQuestion, $workspace->modalRecordId, 'Former introduction supports an enabled test');
echo "PASS optional tests: defaults, upgrade mapping, disable/re-enable, retained questions/attempts and guarded manager/learner access\n";

require __DIR__ . '/module-workspace.php';
require __DIR__ . '/course-materials-render.php';
require __DIR__ . '/course-links.php';
require __DIR__ . '/configuration.php';
require __DIR__ . '/manager-menu.php';

// Both native icon dragging and menu moves retain course scope and the unsaved editor.
$workspace->requestOpen('lesson', 8);
$workspace->modalData['title'] = 'Unsaved lecture';
$unsavedPayload = $workspace->modalData;
$workspace->sortOutline('lesson:8', 0, 'module:1');
same([8, 9], Seiger\sLMS\Models\Module::findOrFail(1)->lessons()->pluck('id')->all(), 'Icon drag reorders module siblings');
$workspace->sortOutline('lesson:8', 1, 'module:2');
same([8, 9], Seiger\sLMS\Models\Module::findOrFail(1)->lessons()->pluck('id')->all(), 'Drag cannot move a lecture into another module');
$workspace->moveOutline('lesson', 8, 'down');
same([9, 8], Seiger\sLMS\Models\Module::findOrFail(1)->lessons()->pluck('id')->all(), 'Menu move uses the same scoped order');
same($unsavedPayload, $workspace->modalData, 'Sorting retains unsaved fields');
same('lesson', $workspace->selection, 'Sorting retains the current editor');
$workspace->sortOutline('module:2', 0, 'course:1');
same([2, 1], Seiger\sLMS\Models\Course::findOrFail(1)->modules()->pluck('id')->all(), 'Icon drag reorders course modules');
$db->table('s_lms_courses')->insert(['id' => 2, 'slug' => 'other', 'title' => 'Other']);
$db->table('s_lms_modules')->insert(['id' => 3, 'course_id' => 2, 'slug' => 'other', 'title' => 'Other']);
try { $workspace->sortOutline('module:3', 0, 'course:1'); throw new RuntimeException('Foreign module accepted'); }
catch (Illuminate\Database\Eloquent\ModelNotFoundException) {}
echo "PASS outline sorting: sibling order, foreign course rejection and unsaved editor retention\n";

$GLOBALS['mediaTestEvo']->write = false;
try { $workspace->moveOutline('lesson', 8, 'up'); throw new RuntimeException('Read-only menu move accepted'); }
catch (Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException) {}
try { $workspace->sortOutline('module:2', 1, 'course:1'); throw new RuntimeException('Read-only drag accepted'); }
catch (Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException) {}
try { $provider->saveModal($form, 8, 'edit'); throw new RuntimeException('Read-only write accepted'); }
catch (Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException) {}
$reader = new Seiger\sLMS\Components\CourseWorkspace();
$reader->mount(context: ['course_id' => 1]);
$reader->requestOpen('assessment', 1);
same('assessment', $reader->selection, 'Reader receives prompt list');
same([], $reader->modalData, 'Reader receives no answer key');
echo "PASS providers/workspace: media saves, backup retention, safe validation, dirty guard, sections, question navigation, write access\n";


$db->table('migrations')->delete();
$migration->down();
same(false, $db->schema()->hasTable('s_lms_lessons'), 'Fresh install rollback removes its schema');
echo "PASS fresh rollback\n";

// Compile package views through Evo UI's real Blade components and reject leaked directives.
$uiRoot = dirname((new ReflectionClass(EvoUI\Livewire\ModuleTable::class))->getFileName(), 3);
$finder->addNamespace('evo', $uiRoot . '/views');
$container->instance(Illuminate\Contracts\View\Factory::class, $views);
$container->instance(Illuminate\Contracts\Foundation\Application::class, new class {
    public function getNamespace() { return 'App\\'; }
});
$compiler = new Illuminate\View\Compilers\BladeCompiler($files, sys_get_temp_dir());
$compiler->anonymousComponentPath($uiRoot . '/views/components', 'evo');
$templates = [...glob(dirname(__DIR__) . '/views/workspace/*.blade.php'), dirname(__DIR__) . '/views/livewire/course-workspace.blade.php', dirname(__DIR__) . '/views/index.blade.php', dirname(__DIR__) . '/views/livewire/module-panel.blade.php'];
foreach ($templates as $template) {
    $compiled = $compiler->compileString(file_get_contents($template));
    if (preg_match('/@(?:js|json|lang)\(/', $compiled)) throw new RuntimeException('Uncompiled Blade directive in ' . basename($template));
    token_get_all($compiled, TOKEN_PARSE);
}
echo "PASS Evo UI Blade templates and component expressions\n";
