<?php

namespace Seiger\sLMS\Components;

use EvoUI\Livewire\Form;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use RuntimeException;
use Seiger\sLMS\Support\ManagerAccess;
use Seiger\sLMS\Support\SettingsStore;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/** Native Evo UI configuration form backed by vendor defaults and a site override. @since 0.2.0 */
class ConfigurationForm extends Form
{
    #[Locked] public string $preset = 'slms-configuration';
    #[Locked] public int $recordId = 0;
    #[Locked] public string $locale = '';
    #[Locked] public array $cleanData = [];
    #[Locked] public string $revision = '';

    /**
     * Require module write access and the dedicated configuration grant for non-administrators.
     *
     * @since 0.2.0
     */
    public static function canConfigure(): bool
    {
        return ManagerAccess::allows(write: true)
            && ((int) ($_SESSION['mgrRole'] ?? 0) === 1 || evo()->hasPermission('slms_settings', 'mgr'));
    }

    /**
     * Reject direct configuration requests when the current manager role cannot configure sLMS.
     *
     * @since 0.2.0
     */
    public static function authorizeAccess(): void
    {
        if (!self::canConfigure()) throw new AccessDeniedHttpException();
    }

    /**
     * Open only the fixed sLMS preset, ignoring client-supplied record and locale targets.
     *
     * @since 0.2.0
     */
    public function mount(string $preset = 'slms-configuration', int $recordId = 0, string $locale = ''): void
    {
        self::authorizeAccess();
        parent::mount('slms-configuration');
    }

    /**
     * Recheck role permissions on every Livewire request before a public action can run.
     *
     * @since 0.2.0
     */
    public function hydrate(): void { self::authorizeAccess(); }

    /**
     * Protect configuration reads before rendering the shared Evo UI form.
     *
     * @since 0.2.0
     */
    public function render(): View
    {
        self::authorizeAccess();
        return parent::render();
    }

    /**
     * Enforce the configuration permission again at the persistence boundary.
     *
     * @since 0.2.0
     */
    protected function authorizeSave(): void { self::authorizeAccess(); }

    /**
     * Resolve server-owned field definitions rather than accepting a client-selected preset.
     *
     * @since 0.2.0
     */
    protected function rawFormConfig(?string $key = null, mixed $default = null): mixed
    {
        $form = require dirname(__DIR__, 2) . '/config/settings/form.php';
        return $key ? data_get($form, $key, $default) : $form;
    }

    /**
     * Load editable values from vendor defaults and the custom override, capturing its revision.
     *
     * @since 0.2.0
     */
    protected function fillConfigData(): void
    {
        self::authorizeAccess();
        $values = app(SettingsStore::class)->load();
        $this->data = [];
        foreach ($this->fields() as $field) {
            data_set($this->data, $field['name'], data_get($values, $field['name']));
        }
        $this->revision = app(SettingsStore::class)->revision();
    }

    /**
     * Persist declared fields only, refresh cached settings and retain a clean editable snapshot.
     *
     * @since 0.2.0
     */
    protected function saveConfig(): void
    {
        $values = [];
        foreach ($this->fields() as $field) {
            data_set($values, $field['name'], $this->castValue($field, data_get($this->data, $field['name'])));
        }
        $values['courses']['base_path'] = (string) ($values['courses']['base_path'] ?? '');
        $store = app(SettingsStore::class);
        try {
            $changed = $store->save($values, $this->revision);
        } catch (RuntimeException) {
            throw ValidationException::withMessages(['data' => __('sLMS::configuration.write_failed')]);
        }
        config(['seiger.settings.sLMS' => $store->load()]);
        $this->revision = $store->revision();
        if ($changed) evo()->clearCache('full');
        $this->fillConfigData();
    }

}
