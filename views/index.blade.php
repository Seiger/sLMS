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
    <style>
        .evo-ui.slms-manager { overflow: hidden; }
        .slms-manager > .evo-ui-tabs--module { height: 100%; display: flex; flex-direction: column; }
        .slms-manager > .evo-ui-tabs--module > .evo-ui-tab-labels { flex: 0 0 auto; }
        .slms-manager > .evo-ui-tabs--module > .tab-content { flex: 1; min-height: 0; overflow: auto; }
        .slms-manager > .evo-ui-tabs--module > .tab-content.slms-course-panel { padding-top: 0; }
    </style>
</head>
<body style="margin: 0">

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
