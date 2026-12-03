@php
    $manager = app(\EvoUI\Support\ManagerContext::class);
    $theme = $manager->theme();
@endphp

<!doctype html>
<html class="evo-ui-page" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@lang('sLMS::global.courses.list')</title>
    @include('evo::partials.assets')
    @include('sLMS::workspace.attachment-styles')
    <style>
        .evo-ui.slms-manager { overflow: hidden; }
        .slms-manager > .evo-ui-tabs--module { height: 100%; display: flex; flex-direction: column; }
        .slms-manager > .evo-ui-tabs--module > .evo-ui-tab-labels { flex: 0 0 auto; }
        .slms-manager > .evo-ui-tabs--module > .tab-content { flex: 1; min-height: 0; overflow: auto; }
        .slms-manager > .evo-ui-tabs--module > .tab-content.slms-course-panel { padding-top: 0; }
        .slms-manager [data-evo-table="slms.courses"] [data-evo-column-key="position"] .evo-ui-drag-handle { display: none; }
        .slms-manager [data-evo-table="slms.courses"] [data-evo-column-key="position"] .evo-ui-reorder-rail--table { width: 36px; grid-template-columns: 17px 17px; }
        .slms-manager-page > .evo-ui-image-preview { width: max-content; aspect-ratio: auto; border: 0; background: transparent; }
        .slms-manager-page > .evo-ui-image-preview img { border: 0; background: transparent; box-shadow: none; }
    </style>
</head>
<body class="slms-manager-page" style="margin: 0">

<div class="evo-ui evo-ui-module-page slms-manager {{ $manager->themeClasses($theme) }}"
     style="height: 100vh"
     data-evo-ui-root
     data-theme="{{ $theme }}"
     data-theme-mode="{{ $manager->themeMode($theme) }}">
    <livewire:slms.module-panel />
</div>

<script>window.parent?.evo?.moduleViewport?.requestHiddenTree(window);</script>
</body>
</html>
