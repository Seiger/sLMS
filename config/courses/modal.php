<?php

$label = static fn (string $key): string => 'sLMS::course_editor.' . $key;
$field = static function (string $name, string $type, string $title, array $rules, array $options = []) use ($label): array {
    return $options + ['name' => $name, 'type' => $type, 'label' => $label($title), 'rules' => $rules];
};
$text = ['nullable', 'string', 'max:255'];
$body = ['nullable', 'string'];
$path = ['nullable', 'string', 'max:2048'];
$url = ['nullable', 'url:http,https', 'max:2048'];
$block = static fn (string $type, string $icon, array $fields): array => [
    'type' => $type,
    'label' => $label($type),
    'icon' => $icon,
    'fields' => $fields,
    'defaults' => array_column($fields, 'default', 'name'),
];

$blocks = [
    $block('header', 'layout', [
        $field('title', 'text', 'heading', $text),
        $field('subtitle', 'text', 'subheading', $text),
        $field('body', 'editor', 'body', $body, ['span' => 'full']),
        $field('duration', 'text', 'duration', $text, ['span' => 'full']),
        $field('image', 'image', 'cover', $path),
        $field('mobile_image', 'image', 'mobile_cover', $path),
    ]),
    $block('video', 'video', [
        $field('title', 'text', 'heading', $text),
        $field('subtitle', 'text', 'subheading', $text),
        $field('url', 'url', 'video_url', $url, ['span' => 'full']),
        $field('description', 'textarea', 'body', $body, ['span' => 'full']),
        $field('image', 'image', 'cover', $path, ['span' => 'full']),
    ]),
    $block('topics', 'list', [
        $field('title', 'text', 'heading', $text),
        $field('subtitle', 'text', 'subheading', $text),
        $field('items', 'items', 'topics', ['array', 'list'], [
            'default' => [],
            'item_label' => $label('topic'),
            'fields' => [
                $field('title', 'text', 'heading', $text),
                $field('duration', 'text', 'duration', $text),
                $field('description', 'editor', 'body', $body, ['span' => 'full']),
                $field('image', 'image', 'cover', $path, ['span' => 'full']),
            ],
        ]),
    ]),
];

$tabs = [
    ['name' => 'general', 'label' => $label('general'), 'icon' => 'settings'],
    ['name' => 'materials', 'label' => 'sLMS::workspace.section_materials', 'icon' => 'paperclip'],
    ['name' => 'certificate', 'label' => $label('certificate'), 'icon' => 'award'],
    ['name' => 'uk', 'label' => 'UA', 'icon' => 'file-text'],
    ['name' => 'en', 'label' => 'EN', 'icon' => 'file-text'],
    ['name' => 'notifications_uk', 'label' => $label('notifications_uk'), 'icon' => 'bell'],
    ['name' => 'notifications_en', 'label' => $label('notifications_en'), 'icon' => 'bell'],
    ['name' => 'seo', 'label' => 'SEO', 'icon' => 'search'],
    ['name' => 'publication', 'label' => $label('publication'), 'icon' => 'eye'],
];

$fields = [
    ['name' => 'title', 'type' => 'text', 'label' => 'sLMS::global.courses.title', 'tab' => 'general', 'live' => true, 'rules' => ['required', 'string', 'max:255'], 'span' => 'full'],
    ['name' => 'position', 'type' => 'number', 'label' => 'sLMS::global.courses.position', 'tab' => 'general', 'min' => 0, 'step' => 1, 'rules' => ['required', 'integer', 'min:0', 'max:2147483647']],
    ['name' => 'description', 'type' => 'textarea', 'label' => 'sLMS::global.courses.description', 'tab' => 'general', 'rows' => 3, 'rules' => ['nullable', 'string', 'max:16000'], 'span' => 'full'],
    $field('details.general.image', 'image', 'cover', $path, ['tab' => 'general']),
    $field('details.general.mobile_image', 'image', 'mobile_cover', $path, ['tab' => 'general']),
    $field('details.general.background_color', 'color', 'background_color', ['nullable', 'hex_color'], ['tab' => 'general']),
    $field('details.general.type', 'select', 'course_type', ['required', 'in:free,paid'], [
        'tab' => 'general', 'default' => 'free',
        'options' => [
            ['value' => 'free', 'label' => $label('free')],
            ['value' => 'paid', 'label' => $label('paid')],
        ],
    ]),
    $field('details.general.payment_url', 'url', 'payment_url', $url, ['tab' => 'general', 'span' => 'full']),
    $field('details.general.public_offer', 'text', 'public_offer', $path, ['tab' => 'general', 'span' => 'full']),
    $field('details.certificate.name_top', 'number', 'name_top', ['nullable', 'integer', 'min:0', 'max:2147483647'], ['tab' => 'certificate', 'min' => 0]),
    $field('details.certificate.name_font_size', 'number', 'name_font_size', ['nullable', 'integer', 'min:1', 'max:2147483647'], ['tab' => 'certificate', 'min' => 1]),
    $field('details.certificate.image', 'image', 'certificate_image', $path, ['tab' => 'certificate', 'span' => 'full']),
    $field('details.certificate.filename', 'text', 'certificate_filename', $text, ['tab' => 'certificate', 'span' => 'full']),
];

$fields[] = [
    'name' => 'details.attachments', 'type' => 'repeater', 'label' => 'sLMS::workspace.section_materials',
    'tab' => 'materials', 'span' => 'full', 'view' => 'sLMS::workspace.attachments',
    'help' => 'sLMS::workspace.course_materials_help', 'rules' => ['array', 'list'],
    'add_label' => 'sLMS::workspace.add_attachment', 'default_item' => ['title' => '', 'path' => ''],
    'fields' => [
        ['name' => 'title', 'type' => 'text', 'label' => 'sLMS::workspace.attachment_title', 'rules' => ['required', 'string', 'max:255']],
        ['name' => 'path', 'type' => 'text', 'label' => 'sLMS::workspace.attachment_path', 'rules' => [
            'required', 'string', 'max:2048', static function ($attribute, $value, $fail): void {
                if (!is_string($value) || !\Seiger\sLMS\Support\LessonMedia::safePath($value)) {
                    $fail(__('sLMS::workspace.invalid_media_path'));
                }
            },
        ]],
    ],
];

foreach (['uk', 'en'] as $locale) {
    $prefix = 'details.content.' . $locale . '.';
    $fields[] = $field($prefix . 'title', 'text', 'heading', $text, ['tab' => $locale]);
    $fields[] = $field($prefix . 'subtitle', 'text', 'subheading', $text, ['tab' => $locale]);
    $fields[] = $field($prefix . 'summary', 'textarea', 'summary', $body, ['tab' => $locale, 'span' => 'full']);
    $fields[] = $field($prefix . 'blocks', 'builder', 'content', ['array', 'list'], [
        'tab' => $locale, 'span' => 'full', 'blocks' => $blocks, 'default' => [],
    ]);

    $tab = 'notifications_' . $locale;
    foreach (['tests_passed', 'certificate_downloaded'] as $event) {
        $prefix = 'details.notifications.' . $locale . '.' . $event . '.';
        $fields[] = ['name' => $event . '_' . $locale, 'type' => 'section', 'label' => $label($event), 'tab' => $tab, 'span' => 'full'];
        $fields[] = $field($prefix . 'subject', 'text', 'email_subject', $text, ['tab' => $tab, 'span' => 'full']);
        $fields[] = $field($prefix . 'email', 'editor', 'email_body', $body, ['tab' => $tab, 'span' => 'full']);
        $fields[] = $field($prefix . 'bot', 'textarea', 'bot_body', $body, ['tab' => $tab, 'span' => 'full']);
    }
}

$fields[] = [
    'name' => 'slug', 'type' => 'alias', 'source' => ['title'], 'tab' => 'seo', 'span' => 'full',
    'label' => 'sLMS::global.courses.slug', 'help' => 'sLMS::global.courses.slug_form_help',
];
$fields[] = $field('details.seo.indexable', 'checkbox', 'indexable', ['boolean'], ['tab' => 'seo', 'default' => true]);
$fields[] = $field('details.seo.share_image', 'image', 'share_image', $path, ['tab' => 'seo', 'span' => 'full']);
foreach (['uk' => 'UA', 'en' => 'EN'] as $locale => $heading) {
    $prefix = 'details.seo.' . $locale . '.';
    $fields[] = ['name' => 'seo_' . $locale, 'type' => 'section', 'label' => $heading, 'tab' => 'seo', 'span' => 'full'];
    $fields[] = $field($prefix . 'title', 'text', 'meta_title', $text, ['tab' => 'seo']);
    $fields[] = $field($prefix . 'keywords', 'text', 'meta_keywords', $body, ['tab' => 'seo']);
    $fields[] = $field($prefix . 'description', 'textarea', 'meta_description', $body, ['tab' => 'seo', 'span' => 'full']);
}
$fields[] = ['name' => 'published', 'type' => 'checkbox', 'label' => 'sLMS::global.courses.published', 'tab' => 'publication', 'rules' => ['required', 'boolean']];

return [
    'enabled' => true,
    'row_dblclick' => false,
    'title_create' => 'sLMS::global.courses.create',
    'title_edit' => 'sLMS::global.courses.edit',
    'submit_label' => 'evo::global.action_save',
    'icon' => 'book',
    'size' => 'content',
    'layout' => 'split',
    'tabs' => $tabs,
    'fields' => $fields,
];
