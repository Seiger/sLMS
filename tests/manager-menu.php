<?php
/** Reproduce provider registration before the manager session is initialized. */
(function () use ($container): void {
    $sessionBeforeMenuTest = $_SESSION;
    $fakeCore = new class extends Illuminate\Container\Container {
        public array $modulesFromFile = [];
        public bool $modulePermission = false;
        public int $permissionReads = 0;
        public function registerModule($name, $path, $icon, $properties = []): void {
            $this->modulesFromFile[md5($name)] = ['id' => md5($name), 'name' => $name, 'file' => $path, 'icon' => $icon, 'properties' => $properties];
        }
        public function hasPermission($name, $context = ''): bool { $this->permissionReads++; return $this->modulePermission; }
    };
    $fakeCore->instance('config', new Illuminate\Config\Repository());
    $fakeCore->instance('events', new Illuminate\Events\Dispatcher($fakeCore));
    try {
        $_SESSION = [];
        $provider = new Seiger\sLMS\sLMSServiceProvider($fakeCore);
        $provider->register();
        (new ReflectionMethod($provider, 'registerManagerMenuLabel'))->invoke($provider);
        $moduleId = md5('sLMS');
        same(0, $fakeCore->permissionReads, 'Provider registration does not read an uninitialized session');
        same(false, !empty($fakeCore->modulesFromFile[$moduleId]['properties']['hidden']), 'Registration does not permanently hide the module before login');
        $_SESSION = ['mgrRole' => 1];
        $fakeCore['events']->dispatch('evolution.OnManagerPreFrameLoader');
        same(false, $fakeCore->modulesFromFile[$moduleId]['properties']['hidden'], 'Menu preparation recognizes the initialized administrator session');
        same('Курси', $fakeCore->modulesFromFile[$moduleId]['name'], 'Menu preparation supplies the translated title');
        same('tabler-book', $fakeCore->modulesFromFile[$moduleId]['icon'], 'Course menu retains its book icon');
        same(true, str_contains(svg($fakeCore->modulesFromFile[$moduleId]['icon'])->toHtml(), '<svg'), 'The registered book icon renders as SVG');
        if ($proofDirectory = getenv('SLMS_UI_PROOF_DIR')) {
            file_put_contents($proofDirectory . '/menu.json', json_encode(['href' => 'index.php?a=112&id=' . $moduleId, 'title' => svg('tabler-book')->toHtml() . 'Курси']));
        }
        $fakeCore['events']->dispatch('evolution.OnManagerMenuPrerender');
        same('sLMS', $fakeCore->modulesFromFile[$moduleId]['name'], 'Module execution retains its stable registered name');
        $_SESSION = ['mgrRole' => 2];
        $fakeCore->modulePermission = true;
        $fakeCore['events']->dispatch('evolution.OnManagerPreFrameLoader');
        same(false, $fakeCore->modulesFromFile[$moduleId]['properties']['hidden'], 'Delegated module access is checked after session initialization');
        $fakeCore['events']->dispatch('evolution.OnManagerMenuPrerender');
        $fakeCore->modulePermission = false;
        $fakeCore['events']->dispatch('evolution.OnManagerPreFrameLoader');
        same(true, $fakeCore->modulesFromFile[$moduleId]['properties']['hidden'], 'A role without module access stays hidden');
        $fakeCore['events']->dispatch('evolution.OnManagerMenuPrerender');
        $fakeCore->modulePermission = true;
        $fakeCore['events']->dispatch('evolution.OnManagerPreFrameLoader');
        same(false, $fakeCore->modulesFromFile[$moduleId]['properties']['hidden'], 'Recomputed visibility does not retain an earlier denial');
    } finally { $_SESSION = $sessionBeforeMenuTest; }
})();
echo "PASS manager menu: registration before session, administrator, delegated and denied roles, translated name and SVG book icon\n";
