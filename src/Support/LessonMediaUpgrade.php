<?php

namespace Seiger\sLMS\Support;

use Illuminate\Support\Facades\DB;

/**
 * Backfill structured lesson media under row locks, retaining byte-exact source HTML.
 *
 * @since 0.2.0
 */
class LessonMediaUpgrade
{
    /**
     * Upgrade each record once without changing IDs, timestamps, positions or assessment data.
     *
     * @return array{scanned:int,updated:int}
     * @since 0.2.0
     */
    public static function run(): array
    {
        $counts = ['scanned' => 0, 'updated' => 0];
        DB::table('s_lms_lessons')->orderBy('id')->chunkById(100, static function ($rows) use (&$counts): void {
            foreach ($rows as $row) {
                ++$counts['scanned'];
                DB::transaction(static function () use ($row, &$counts): void {
                    $lesson = DB::table('s_lms_lessons')->where('id', $row->id)->lockForUpdate()->first();
                    $details = json_decode($lesson->details ?? '{}', true, 512, JSON_THROW_ON_ERROR) ?? [];
                    if (($details['media_version'] ?? null) === 1) {
                        return;
                    }
                    $original = $lesson->content;
                    $media = LessonMedia::extract($original ?? '');
                    $details['legacy_content'] ??= $original;
                    $details['legacy_content_sha256'] ??= hash('sha256', $original ?? '');
                    $details['image'] ??= $media['image'];
                    $details['media_version'] = 1;
                    $attributes = ['details' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)];
                    // Existing structured media always takes precedence over parsed HTML.
                    $hasMedia = !empty($lesson->video_url) || $lesson->duration_seconds !== null || $lesson->attachments !== null;
                    if (!$hasMedia) {
                        $attributes['content'] = $original === null ? null : $media['content'];
                    }
                    if (empty($lesson->video_url)) {
                        $attributes['video_url'] = $media['video_url'];
                    }
                    if ($lesson->duration_seconds === null) {
                        $attributes['duration_seconds'] = $media['duration_seconds'];
                    }
                    if ($lesson->attachments === null) {
                        $attributes['attachments'] = json_encode($media['attachments'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                    }
                    DB::table('s_lms_lessons')->where('id', $lesson->id)->update($attributes);
                    ++$counts['updated'];
                }, 3);
            }
        });
        return $counts;
    }
}
