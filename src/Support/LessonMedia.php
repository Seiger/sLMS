<?php

namespace Seiger\sLMS\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use InvalidArgumentException;

/**
 * Convert legacy standalone media blocks without discarding their source HTML.
 *
 * This parser has no project IDs, filesystem access or network side effects.
 * Only unambiguous standalone blocks are removed from the editable description.
 *
 * @since 0.2.0
 */
class LessonMedia
{
    /**
     * Merge course-wide and lecture files in display order, showing each safe URL once.
     *
     * @param array<array{title:string,path:string}> ...$groups
     * @return list<array{title:string,path:string}>
     * @since 0.2.0
     */
    public static function mergeAttachments(array ...$groups): array
    {
        $result = $seen = [];
        foreach ($groups as $group) {
            foreach ($group as $attachment) {
                if (!is_array($attachment) || !is_string($attachment['path'] ?? null) || !is_string($attachment['title'] ?? null)) {
                    continue;
                }
                $path = trim($attachment['path']);
                if (!self::safePath($path)) {
                    continue;
                }
                $url = self::publicUrl($path);
                if (!isset($seen[$url])) {
                    $result[] = ['title' => $attachment['title'], 'path' => $path];
                    $seen[$url] = true;
                }
            }
        }
        return $result;
    }

    /**
     * Accept minutes, decimal minutes or a minutes:seconds duration, without rounding seconds.
     *
     * @since 0.2.0
     */
    public static function seconds(?string $value): ?int
    {
        $value = trim($value ?? '');
        if ($value === '') {
            return null;
        }
        if (preg_match('/\A(\d+):([0-5]\d)\z/', $value, $parts)) {
            $seconds = (float) $parts[1] * 60 + (int) $parts[2];
        } elseif (preg_match('/\A\d+(?:[.,]\d{1,6})?\z/', $value)) {
            $seconds = (float) str_replace(',', '.', $value) * 60;
        } else {
            throw new InvalidArgumentException('Invalid duration.');
        }
        if ($seconds > 2147483647 || abs($seconds - round($seconds)) > 0.0001) {
            throw new InvalidArgumentException('Duration must represent whole seconds.');
        }
        return (int) round($seconds);
    }

    /** Format exact seconds for the manager, including durations longer than an hour. @since 0.2.0 */
    public static function duration(?int $seconds): string
    {
        return $seconds === null ? '' : sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
    }

    /** Format a module total with translated units rather than unbounded minutes. @since 0.2.0 */
    public static function summaryDuration(int $seconds): string
    {
        $parts = [];
        foreach (['hours_short' => intdiv($seconds, 3600), 'minutes_short' => intdiv($seconds % 3600, 60), 'seconds_short' => $seconds % 60] as $unit => $value) {
            if ($value > 0) $parts[] = $value . ' ' . __('sLMS::workspace.' . $unit);
        }
        return implode(' ', $parts) ?: '0 ' . __('sLMS::workspace.minutes_short');
    }

    /** Resolve a validated image or attachment path against subdirectory installations. @since 0.2.0 */
    public static function publicUrl(?string $path): string
    {
        $path = trim($path ?? '');
        if (!self::safePath($path)) return '';
        return preg_match('~^https?://~i', $path) || str_starts_with($path, '/') ? $path : rtrim(EVO_SITE_URL, '/') . '/' . $path;
    }

    /** Allow HTTP(S) URLs and local media paths, rejecting executable schemes and traversal. @since 0.2.0 */
    public static function safePath(string $value): bool
    {
        $decoded = rawurldecode($value);
        if ($value === '' || preg_match('/[\x00-\x1f\\\\]/', $decoded) || str_starts_with($decoded, '//')) {
            return false;
        }
        $scheme = parse_url($value, PHP_URL_SCHEME);
        if ($scheme !== null && $scheme !== false && !in_array(strtolower($scheme), ['http', 'https'], true)) {
            return false;
        }
        if ($scheme && !filter_var($value, FILTER_VALIDATE_URL)) {
            return false;
        }
        $path = parse_url($decoded, PHP_URL_PATH);
        return is_string($path) && !in_array('..', explode('/', $path), true);
    }

    /**
     * Extract recognised blocks; ambiguous or mixed-content elements stay in the description.
     *
     * @return array{content:string,video_url:?string,duration_seconds:?int,attachments:list<array{title:string,path:string}>,image:?string}
     * @since 0.2.0
     */
    public static function extract(string $html): array
    {
        $result = ['content' => $html, 'video_url' => null, 'duration_seconds' => null, 'attachments' => [], 'image' => null];
        if (trim($html) === '') {
            return $result;
        }
        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>', LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $body = $document->getElementsByTagName('body')->item(0);
        if (!$body) {
            return $result;
        }
        $xpath = new DOMXPath($document);
        $videos = $durations = $images = $lists = [];
        foreach (iterator_to_array($body->childNodes) as $node) {
            if (!$node instanceof DOMElement) {
                continue;
            }
            if ($node->tagName === 'p') {
                $children = array_values(array_filter(iterator_to_array($node->childNodes), static fn ($child): bool => $child instanceof DOMElement || trim($child->textContent) !== ''));
                if (count($children) === 1 && $children[0] instanceof DOMElement) {
                    $child = $children[0];
                    $url = $child->getAttribute('href');
                    if ($child->tagName === 'a' && preg_match('~\Ahttps?://(?:www\.)?(?:vimeo\.com|player\.vimeo\.com|youtube\.com|youtu\.be)/~i', $url)
                        && in_array(mb_strtolower(trim($child->textContent)), ['відеолекція', 'video lecture', 'video'], true)) {
                        $videos[] = [$node, $url];
                    } elseif ($child->tagName === 'img' && self::safePath($child->getAttribute('src'))) {
                        $images[] = [$node, $child->getAttribute('src')];
                    }
                }
                if ($node->childElementCount === 0 && preg_match('/\A\s*(\d+(?:[.,]\d+)?)\s*(?:хв|min)\s*\z/u', $node->textContent, $match)) {
                    try {
                        $durations[] = [$node, self::seconds($match[1])];
                    } catch (InvalidArgumentException) {
                        // Preserve text that cannot be represented exactly in seconds.
                    }
                }
            }
            if (in_array($node->tagName, ['ul', 'ol'], true)) {
                $files = [];
                $valid = true;
                foreach ($node->childNodes as $item) {
                    if (!$item instanceof DOMElement) {
                        $valid = $valid && trim($item->textContent) === '';
                        continue;
                    }
                    $anchors = $xpath->query('./a', $item);
                    if ($item->tagName !== 'li' || $item->childElementCount !== 1 || $anchors->length !== 1) {
                        $valid = false;
                        break;
                    }
                    $anchor = $anchors->item(0);
                    $path = $anchor->getAttribute('href');
                    if (!self::safePath($path) || !preg_match('~\.(?:pdf|xlsx?|docx?|pptx?|zip|csv|txt|odt|ods)(?:[?#].*)?$~i', $path)
                        || trim($item->textContent) !== trim($anchor->textContent) || trim($anchor->textContent) === '') {
                        $valid = false;
                        break;
                    }
                    $files[] = ['title' => trim($anchor->textContent), 'path' => $path];
                }
                if ($valid && $files !== []) {
                    $lists[] = [$node, $files];
                }
            }
        }
        $changed = false;
        foreach (['video_url' => $videos, 'duration_seconds' => $durations, 'image' => $images] as $key => $matches) {
            if (count($matches) === 1) {
                [$node, $result[$key]] = $matches[0];
                $body->removeChild($node);
                $changed = true;
            }
        }
        foreach ($lists as [$node, $files]) {
            $heading = $node->previousSibling;
            while ($heading && !$heading instanceof DOMElement && trim($heading->textContent) === '') {
                $heading = $heading->previousSibling;
            }
            if ($heading instanceof DOMElement && in_array($heading->tagName, ['h2', 'h3', 'h4'], true)
                && in_array(mb_strtolower(trim($heading->textContent)), ['додаткові матеріали', 'attachments', 'additional materials'], true)) {
                $body->removeChild($heading);
            }
            array_push($result['attachments'], ...$files);
            $body->removeChild($node);
            $changed = true;
        }
        if ($changed) {
            $result['content'] = implode('', array_map(static fn ($node): string => $document->saveHTML($node), iterator_to_array($body->childNodes)));
        }
        return $result;
    }
}
