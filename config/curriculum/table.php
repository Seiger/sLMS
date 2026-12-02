<?php

use Seiger\sLMS\Tables\CurriculumTableData;
use Seiger\sLMS\Tables\TrainersTableData;

$table = static function (string $kind, string $body, string $bodyLabel, string $icon, array $navigation = []): array {
    $create = 'sLMS::global.curriculum.create_' . $kind;
    $edit = 'sLMS::global.curriculum.edit_' . $kind;

    return [
        'key' => 'slms.' . $kind . 's',
        'provider' => CurriculumTableData::class,
        'per_page' => 30,
        'per_page_options' => [15, 30, 50, 100],
        'views' => ['table'],
        'search' => ['enabled' => false],
        'reorder' => ['enabled' => true],
        'columns' => [
            ['key' => 'position', 'type' => 'position', 'label' => 'sLMS::global.curriculum.position'],
            ['key' => 'title', 'type' => 'text', 'label' => 'sLMS::global.courses.title', 'class' => 'evo-ui-table__title-column'],
            ['key' => 'slug', 'type' => 'text', 'label' => 'sLMS::global.courses.slug'],
            ['key' => 'status', 'type' => 'badge', 'label' => 'sLMS::global.courses.status'],
        ],
        'actions' => [
            [
                'key' => 'create',
                'type' => 'wire',
                'method' => 'openCreateModal',
                'attributes_provider' => 'managementAttributes',
                'icon' => 'plus',
                'label' => $create,
                'tone' => 'success',
                'icon_only' => true,
            ],
        ],
        'row_actions' => [
            ...$navigation,
            ['key' => 'edit', 'type' => 'wire', 'method' => 'openEditModal', 'argument' => 'id', 'icon' => 'edit', 'label' => $edit],
        ],
        'modal' => [
            'enabled' => true,
            'row_dblclick' => false,
            'title_create' => $create,
            'title_edit' => $edit,
            'submit_label' => 'evo::global.action_save',
            'icon' => $icon,
            'fields' => [
                ['name' => 'title', 'type' => 'text', 'label' => $kind === 'lesson' ? 'sLMS::workspace.heading' : 'sLMS::global.courses.title', 'rules' => ['required']],
                ...($kind === 'lesson' ? [
                    ['name' => 'details.longtitle', 'type' => 'text', 'label' => 'sLMS::workspace.extended_heading'],
                ] : []),
                ['name' => 'slug', 'type' => 'alias', 'source' => ['title'], 'label' => 'sLMS::global.courses.slug', 'help' => 'sLMS::global.curriculum.slug_help'],
                ...($kind === 'lesson' ? [
                    ['name' => 'video_url', 'type' => 'url', 'label' => 'sLMS::workspace.video_url'],
                    ['name' => 'duration', 'type' => 'text', 'label' => 'sLMS::workspace.duration', 'placeholder' => '22:00', 'help' => 'sLMS::workspace.duration_help'],
                    ['name' => 'content', 'type' => 'editor', 'label' => 'sLMS::workspace.lecture_content', 'height' => '260px', 'view' => 'sLMS::workspace.rich-editor'],
                    ['name' => 'attachments', 'type' => 'repeater', 'label' => 'sLMS::workspace.attachments', 'view' => 'sLMS::workspace.attachments',
                        'add_label' => 'sLMS::workspace.add_attachment', 'default_item' => ['title' => '', 'path' => ''], 'fields' => [
                            ['name' => 'title', 'type' => 'text', 'label' => 'sLMS::workspace.attachment_title'],
                            ['name' => 'path', 'type' => 'text', 'label' => 'sLMS::workspace.attachment_path'],
                        ]],
                    ['name' => 'details.image', 'type' => 'image', 'label' => 'sLMS::workspace.lecture_image'],
                    ['name' => 'details.list_image', 'type' => 'image', 'label' => 'sLMS::workspace.list_image'],
                ] : [
                    ['name' => 'assessment_enabled', 'type' => 'checkbox', 'label' => 'sLMS::workspace.assessment_enabled'],
                    ['name' => $body, 'type' => 'textarea', 'label' => $bodyLabel, 'rows' => 4],
                ]),
                ['name' => 'published', 'type' => 'checkbox', 'label' => 'sLMS::global.courses.published'],
            ],
        ],
    ];
};

return [
    'trainers' => ['table' => [
        'key' => 'slms.trainers', 'provider' => TrainersTableData::class,
        'modal' => [
            'enabled' => true,
            'title_create' => 'sLMS::workspace.add_trainer', 'title_edit' => 'sLMS::workspace.edit_trainer',
            'fields' => [
                ['name' => 'name', 'type' => 'text', 'label' => 'sLMS::workspace.trainer_name', 'rules' => ['required']],
                ['name' => 'role', 'type' => 'text', 'label' => 'sLMS::workspace.trainer_role'],
                ['name' => 'image', 'type' => 'image', 'label' => 'sLMS::workspace.trainer_image'],
                ['name' => 'description', 'type' => 'textarea', 'label' => 'sLMS::workspace.trainer_description', 'rows' => 4],
            ],
        ],
    ]],
    'modules' => ['table' => $table('module', 'description', 'sLMS::global.courses.description', 'stack-2', [
        [
            'key' => 'lessons',
            'type' => 'wire',
            'method' => 'openStructure',
            'argument' => 'id',
            'icon' => 'file-text',
            'label' => 'sLMS::global.overview.lessons',
        ],
        [
            'key' => 'assessment',
            'type' => 'wire',
            'method' => 'openAssessment',
            'argument' => 'id',
            'icon' => 'clipboard-check',
            'label' => 'sLMS::global.assessment.title',
        ],
    ])],
    'lessons' => ['table' => $table('lesson', 'content', 'sLMS::global.curriculum.content', 'file-text')],
];
