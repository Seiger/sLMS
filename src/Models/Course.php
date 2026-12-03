<?php

namespace Seiger\sLMS\Models;

use EvolutionCMS\Models\SiteContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Seiger\sLMS\Support\LessonMedia;

/**
 * A learning programme with an optional public Evolution CMS resource.
 *
 * @since 0.1.0
 */
class Course extends Model
{
    protected $table = 's_lms_courses';

    protected $fillable = ['resource_id', 'slug', 'title', 'description', 'position', 'published', 'details'];

    protected $casts = ['resource_id' => 'integer', 'position' => 'integer', 'published' => 'boolean', 'details' => 'array'];

    /**
     * Build the public course URL from the site-relative base and Evolution suffix.
     * This supplies links only; the site's frontend must serve the matching route.
     *
     * @since 0.2.0
     */
    public function getLinkAttribute(): string
    {
        $settings = config('seiger.settings.sLMS.courses', []);
        $path = $settings['base_path'] ?? 'courses';
        $suffix = evo()->getConfig('friendly_url_suffix', '');
        if (!is_string($suffix) || ($suffix !== '' && !preg_match('~\A(?:/|\.[a-zA-Z0-9._-]+)\z~', $suffix))) {
            return '';
        }

        // Both "courses" and "/courses/" are relative to the site, including subdirectory installs.
        if (!is_string($path) || str_starts_with($path, '//') || strpbrk($path, '?#:') !== false) {
            return '';
        }
        $path = trim($path, '/');
        if ($path !== '' && !LessonMedia::safePath($path)) {
            return '';
        }
        $base = rtrim(EVO_SITE_URL, '/') . ($path === '' ? '' : '/' . $path);

        $slug = trim((string) $this->slug);
        return $slug === '' ? '' : rtrim($base, '/') . '/' . rawurlencode($slug) . $suffix;
    }

    /** Safe ordered files shared by every lecture in this course. @since 0.2.0 */
    public function materials(): array
    {
        $attachments = $this->details['attachments'] ?? [];
        return LessonMedia::mergeAttachments(is_array($attachments) ? $attachments : []);
    }

    /**
     * Get the linked CMS resource, when the course has a public page.
     *
     * @since 0.1.0
     * @return BelongsTo<SiteContent, $this>
     */
    public function resource(): BelongsTo
    {
        return $this->belongsTo(SiteContent::class, 'resource_id');
    }

    /**
     * Get all modules in programme order, including unpublished modules.
     *
     * @since 0.1.0
     * @return HasMany<Module, $this>
     */
    public function modules(): HasMany
    {
        return $this->hasMany(Module::class)->orderBy('position')->orderBy('id');
    }
}
