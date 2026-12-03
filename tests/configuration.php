<?php
(function () use ($db, $container, $loader, $views, $errors, $migration, $repository): void {
/** Configuration writes use a disposable directory and database, never the site's custom file. */
$settingsDirectory = sys_get_temp_dir() . '/slms-configuration-' . bin2hex(random_bytes(8));
mkdir($settingsDirectory);
$defaultFixture = $settingsDirectory . '/vendor.php';
$customFixture = $settingsDirectory . '/custom/settings/sLMS.php';
copy(dirname(__DIR__) . '/config/sLMSSettings.php', $defaultFixture);
$fixtureStore = static fn (string $custom) => new class($defaultFixture, $custom) extends Seiger\sLMS\Support\SettingsStore {
    public function __construct(private string $defaults, private string $custom) {}
    protected function defaultPath(): string { return $this->defaults; }
    protected function customPath(): string { return $this->custom; }
};
$settingsStore = $fixtureStore($customFixture);
$container->instance(Seiger\sLMS\Support\SettingsStore::class, $settingsStore);
$configurationBefore = config('seiger.settings.sLMS');
$db->getConnection()->beginTransaction();
set_error_handler(static function ($severity, $message, $file, $line) {
    if (error_reporting() & $severity) throw new ErrorException($message, 0, $severity, $file, $line);
    return false;
});
try {
    foreach (['uk', 'en', 'de', 'fr', 'pl', 'ru'] as $locale) {
        $messages = require dirname(__DIR__) . '/lang/' . $locale . '/configuration.php';
        same(array_keys(require dirname(__DIR__) . '/lang/uk/configuration.php'), array_keys($messages), 'Configuration locale keys match');
        $loader->addMessages($locale, 'configuration', $messages, 'sLMS');
    }
    $createSettingsForm = static function () {
        $form = new Seiger\sLMS\Components\ConfigurationForm(); $form->mount(); return $form;
    };
    $form = $createSettingsForm();
    $vendorHash = hash_file('sha256', $defaultFixture);
    same('courses', $form->data['courses']['base_path'], 'Form reads vendor defaults without a custom file');
    same(false, is_file($customFixture), 'Opening configuration does not create a file');
    $clearCount = count($GLOBALS['mediaTestEvo']->cacheClears);
    $form->save();
    same(false, is_file($customFixture), 'Saving unchanged defaults creates no override');
    same($clearCount, count($GLOBALS['mediaTestEvo']->cacheClears), 'Unchanged save does not clear site cache');
    same(true, $form->saved, 'Unchanged save still completes successfully');
    $form->data['courses']['base_path'] = 'training'; $form->updatedData();
    same(true, $form->dirty, 'Configuration edits participate in dirty state');
    $form->save();
    same(true, is_file($customFixture), 'First changed save creates the custom file');
    same('training', (require $customFixture)['courses']['base_path'], 'Custom file contains changed settings');
    same($vendorHash, hash_file('sha256', $defaultFixture), 'Saving never writes vendor defaults');
    same(false, $form->dirty, 'Successful save clears the dirty marker');
    same($clearCount + 1, count($GLOBALS['mediaTestEvo']->cacheClears), 'Changed save clears site cache for subsequent requests');
    same('https://example.test/subsite/training/sample', (new Seiger\sLMS\Models\Course(['slug' => 'sample']))->link, 'Saved settings update links in the current request');
    $savedHash = hash_file('sha256', $customFixture);
    $form->save();
    same($savedHash, hash_file('sha256', $customFixture), 'Unchanged custom settings are not rewritten');
    $reloaded = $createSettingsForm();
    same('training', $reloaded->data['courses']['base_path'], 'New form reads the custom override');
    $reloaded->data['courses']['base_path'] = '';
    $reloaded->save();
    same('', (require $customFixture)['courses']['base_path'], 'Site-root path can be saved');
    foreach ([['base_path', '../secret'], ['base_path', '//outside.test'], ['base_path', 'javascript:alert(1)'], ['base_path', ['not text']]] as [$key, $value]) {
        $invalidForm = $createSettingsForm(); $invalidForm->data['courses'][$key] = $value;
        $before = hash_file('sha256', $customFixture);
        try { $invalidForm->save(); throw new RuntimeException('Invalid settings saved'); }
        catch (Illuminate\Validation\ValidationException $exception) { same(true, isset($exception->errors()['data.courses.' . $key]), 'Validation error belongs to the editable setting'); }
        same($before, hash_file('sha256', $customFixture), 'Invalid save leaves the file intact');
    }
    // Save only declared fields and preserve configuration keys unknown to the form.
    $settingsStore->save(['other' => ['keep' => true], 'courses' => ['extension' => 'keep']], $settingsStore->revision());
    $extraForm = $createSettingsForm(); $extraForm->data['courses']['base_path'] = 'changed';
    $extraForm->data['untrusted'] = ['execute' => 'ignored']; $extraForm->save();
    same(true, (require $customFixture)['other']['keep'], 'Saving preserves unknown settings');
    same('keep', (require $customFixture)['courses']['extension'], 'Saving preserves unknown nested settings');
    same(false, isset((require $customFixture)['untrusted']), 'Client payload cannot add arbitrary configuration keys');
    $staleForm = $createSettingsForm();
    $settingsStore->save(['courses' => ['base_path' => 'changed-elsewhere']], $settingsStore->revision());
    $staleForm->data['courses']['base_path'] = 'stale';
    try { $staleForm->save(); throw new RuntimeException('Stale configuration overwrote the file'); }
    catch (Illuminate\Validation\ValidationException $exception) { same(true, isset($exception->errors()['data']), 'Concurrent change is reported'); }
    same('changed-elsewhere', (require $customFixture)['courses']['base_path'], 'Stale save preserves newer settings');
    $resetForm = $createSettingsForm(); $resetForm->data['courses']['base_path'] = 'discard'; $resetForm->resetForm();
    same('changed-elsewhere', $resetForm->data['courses']['base_path'], 'Reset discards unsaved edits');

    $blockedParent = $settingsDirectory . '/blocked'; file_put_contents($blockedParent, 'file');
    $container->instance(Seiger\sLMS\Support\SettingsStore::class, $fixtureStore($blockedParent . '/sLMS.php'));
    $blockedForm = $createSettingsForm(); $blockedForm->data['courses']['base_path'] = 'cannot-write';
    try { $blockedForm->save(); throw new RuntimeException('Filesystem failure reported as success'); }
    catch (Illuminate\Validation\ValidationException $exception) { same(true, isset($exception->errors()['data']), 'Write failure is shown in the form'); }
    same(false, $blockedForm->saved, 'Failed persistence does not show Saved');
    $container->instance(Seiger\sLMS\Support\SettingsStore::class, $settingsStore);

    // Render the single-setting native form and exercise role checks.
    $formForHtml = $createSettingsForm();
    $configHtml = $views->make('evo::livewire.form', $formForHtml->render()->getData() + ['errors' => $errors])->render();
    same(false, str_contains($configHtml, 'data-evo-resource-parent'), 'Configuration no longer renders a resource picker');
    same(true, str_contains($configHtml, 'wire:submit.prevent="save"'), 'Native form submits through the protected server action');
    same(false, str_contains($configHtml, 'data.courses.suffix'), 'Configuration no longer renders a suffix setting');
    same(true, str_contains($configHtml, 'data.courses.base_path'), 'Base path remains editable');
    if ($proofDirectory = getenv('SLMS_UI_PROOF_DIR')) file_put_contents($proofDirectory . '/configuration.html', $configHtml);
    $panel = new Seiger\sLMS\Components\ModulePanel(); $panel->activeTab = 'configuration'; $panel->updatedActiveTab();
    same(true, in_array('configuration', array_column($panel->render()->getData()['tabs'], 'key'), true), 'Configuration appears in module tabs');
    $_SESSION['mgrRole'] = 2;
    $GLOBALS['mediaTestEvo']->slmsSettingsPermission = false;
    same(false, Seiger\sLMS\Components\ConfigurationForm::canConfigure(), 'Module access alone cannot configure the package');
    $panel->activeTab = 'courses';
    same(false, in_array('configuration', array_column($panel->render()->getData()['tabs'], 'key'), true), 'Configuration tab is hidden without its role permission');
    foreach ([static fn () => $createSettingsForm(), static fn () => $formForHtml->save(), static fn () => $formForHtml->render()] as $action) {
        try { $action(); throw new RuntimeException('Unauthorized configuration action accepted'); }
        catch (Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException) {}
    }
    $GLOBALS['mediaTestEvo']->slmsSettingsPermission = true;
    same(true, Seiger\sLMS\Components\ConfigurationForm::canConfigure(), 'Explicitly delegated role may configure sLMS');
    $GLOBALS['mediaTestEvo']->slmsPermission = false;
    same(false, Seiger\sLMS\Components\ConfigurationForm::canConfigure(), 'Settings flag does not bypass the module access flag');
    try { (new Seiger\sLMS\Tables\CoursesTableData())->total(); throw new RuntimeException('Missing module permission accepted'); }
    catch (Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException) {}
    $_SESSION['mgrRole'] = 1;
    same(true, Seiger\sLMS\Components\ConfigurationForm::canConfigure(), 'Administrator retains access');
    $GLOBALS['mediaTestEvo']->slmsPermission = true;

    require __DIR__ . '/configuration-permissions.php';
} finally {
    restore_error_handler();
    $_SESSION['mgrRole'] = 1;
    $GLOBALS['mediaTestEvo']->slmsPermission = $GLOBALS['mediaTestEvo']->slmsSettingsPermission = $GLOBALS['mediaTestEvo']->write = true;
    config(['seiger.settings.sLMS' => $configurationBefore]);
    $container->forgetInstance(Seiger\sLMS\Support\SettingsStore::class);
    $db->getConnection()->rollBack();
    foreach ([$customFixture, $defaultFixture, $settingsDirectory . '/blocked'] as $fixture) if (is_file($fixture)) unlink($fixture);
    foreach ([$settingsDirectory . '/custom/settings', $settingsDirectory . '/custom', $settingsDirectory] as $directory) if (is_dir($directory)) rmdir($directory);
}
echo "PASS configuration: defaults, changed-only custom writes, retention, validation, stale edits, single-field form, cache refresh and role access\n";

})();
