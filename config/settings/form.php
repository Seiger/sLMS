<?php

use Seiger\sLMS\Support\LessonMedia;

return [
    'key' => 'slms-configuration',
    'title' => 'sLMS::configuration.title',
    'description' => 'sLMS::configuration.description',
    'icon' => 'settings',
    'variant' => 'config',
    'section_headers' => true,
    'source' => ['type' => 'config'],
    'actions' => [
        ['type' => 'save', 'icon' => 'check', 'label' => 'evo::global.action_save', 'tone' => 'primary', 'variant' => 'filled'],
        ['type' => 'reset', 'icon' => 'rotate', 'label' => 'evo::global.action_reset'],
    ],
    'sections' => [[
        'key' => 'course-links', 'label' => 'sLMS::configuration.course_links', 'icon' => 'link', 'span' => 12,
        'fields' => [
            [
                'name' => 'courses.base_path', 'type' => 'text',
                'label' => 'sLMS::configuration.base_path', 'help' => 'sLMS::configuration.base_path_help',
                'rules' => ['nullable', 'string', 'max:2048', static function ($attribute, $value, $fail): void {
                    if (is_string($value) && (str_starts_with($value, '//') || strpbrk($value, '?#:') !== false
                        || (trim($value, '/') !== '' && !LessonMedia::safePath(trim($value, '/'))))) {
                        $fail(__('sLMS::configuration.invalid_path'));
                    }
                }],
            ],
        ],
    ]],
];
