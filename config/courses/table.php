<?php

use Seiger\sLMS\Tables\CoursesTableData;

return [
    'key' => 'slms.courses',
    'provider' => CoursesTableData::class,
    'per_page' => 30,
    'per_page_options' => [15, 30, 50, 100],
    'views' => ['table', 'list'],
    'default_view' => 'table',
    'default_sort' => 'position',
    'default_direction' => 'asc',
    'reorder' => ['enabled' => true, 'sort' => 'position'],
    'search' => ['enabled' => true],
    'filters' => [
        [
            'state' => 'availability',
            'type' => 'segmented',
            'label' => 'sLMS::global.courses.status',
            'options' => [
                ['value' => 'all', 'icon' => 'list', 'label' => 'sLMS::global.courses.all'],
                ['value' => 'published', 'icon' => 'eye', 'label' => 'sLMS::global.courses.published'],
                ['value' => 'draft', 'icon' => 'eye-off', 'label' => 'sLMS::global.overview.drafts'],
            ],
        ],
    ],
    'columns' => [
        ['key' => 'position', 'type' => 'position', 'label' => 'sLMS::global.courses.position', 'class' => 'evo-ui-table__number-column', 'sortable' => true, 'default_direction' => 'asc'],
        ['key' => 'id', 'type' => 'text', 'label' => 'ID', 'class' => 'evo-ui-table__number-column evo-ui-table__id-column', 'sortable' => true, 'default_direction' => 'desc'],
        ['key' => 'cover', 'type' => 'image', 'label' => '', 'class' => 'evo-ui-table__image-column'],
        ['key' => 'title', 'type' => 'link', 'label' => 'sLMS::global.courses.title', 'class' => 'evo-ui-table__title-column', 'sortable' => true],
        ['key' => 'slug', 'type' => 'text', 'label' => 'sLMS::global.courses.slug', 'sortable' => true],
        ['key' => 'status', 'type' => 'badge', 'label' => 'sLMS::global.courses.status', 'sortable' => true],
    ],
    'list' => [
        'image' => 'cover',
        'title' => 'title',
        'subtitle' => 'slug',
        'meta' => ['position', 'id', 'status'],
    ],
    'actions' => [
        [
            'key' => 'create',
            'type' => 'wire',
            'method' => 'openCreateModal',
            'attributes_provider' => 'managementAttributes',
            'icon' => 'plus',
            'label' => 'sLMS::global.courses.create',
            'tone' => 'success',
            'icon_only' => true,
        ],
        [
            'key' => 'edit',
            'type' => 'wire',
            'method' => 'openEditModal',
            'attributes_provider' => 'managementAttributes',
            'icon' => 'edit',
            'label' => 'evo::global.action_edit',
            'tone' => 'primary',
            'icon_only' => true,
            'selection' => 'single',
        ],
    ],
    'row_actions' => [
        [
            'key' => 'edit',
            'type' => 'wire',
            'method' => 'openEditModal',
            'argument' => 'id',
            'icon' => 'edit',
            'label' => 'evo::global.action_edit',
            'tone' => 'primary',
        ],
    ],
    'modal' => require __DIR__ . '/modal.php',
];
