<?php

namespace Seiger\sLMS\Support;

use RuntimeException;
use Illuminate\Validation\ValidationException;

/** Read vendor defaults and persist changed settings only to the site's custom file. @since 0.2.0 */
class SettingsStore
{
    /**
     * Overlay the site override onto vendor defaults without creating or modifying either file.
     *
     * @since 0.2.0
     */
    public function load(): array
    {
        $defaults = require $this->defaultPath();
        $custom = is_file($this->customPath()) ? require $this->customPath() : [];
        return array_replace_recursive($defaults, is_array($custom) ? $custom : []);
    }

    /**
     * Identify the current custom file so a stale form cannot overwrite a newer saved configuration.
     *
     * @since 0.2.0
     */
    public function revision(): string
    {
        return is_file($this->customPath()) ? hash_file('sha256', $this->customPath()) : 'defaults';
    }

    /**
     * Save editable values, retaining unknown keys; unchanged values never create a custom file.
     *
     * @since 0.2.0
     */
    public function save(array $values, string $revision): bool
    {
        if ($revision !== $this->revision()) {
            throw ValidationException::withMessages(['data' => __('sLMS::configuration.stale')]);
        }
        $current = $this->load();
        $next = array_replace_recursive($current, $values);
        if ($next === $current) return false;

        $path = $this->customPath();
        $directory = dirname($path);
        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create sLMS settings directory.');
        }
        $temporary = @tempnam($directory, '.slms-');
        if ($temporary === false) throw new RuntimeException('Unable to prepare sLMS settings file.');
        try {
            $content = "<?php\n\nreturn " . var_export($next, true) . ";\n";
            if (@file_put_contents($temporary, $content, LOCK_EX) !== strlen($content)
                || !@chmod($temporary, is_file($path) ? (fileperms($path) & 0777) : 0644)
                || !@rename($temporary, $path)) {
                throw new RuntimeException('Unable to replace sLMS settings file.');
            }
            if (function_exists('opcache_invalidate')) @opcache_invalidate($path, true);
        } finally {
            if (is_file($temporary)) @unlink($temporary);
        }
        return true;
    }

    /**
     * Locate the package-owned defaults independently of the calling project or test working directory.
     *
     * @since 0.2.0
     */
    protected function defaultPath(): string { return dirname(__DIR__, 2) . '/config/sLMSSettings.php'; }
    /**
     * Resolve the fixed site override location outside the package directory.
     *
     * @since 0.2.0
     */
    protected function customPath(): string { return rtrim(EVO_CORE_PATH, '/\\') . '/custom/config/seiger/settings/sLMS.php'; }
}
