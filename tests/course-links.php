<?php
/** Course URL configuration and actual catalogue links, without the site database or routes. */
$linkSettingsBefore = config('seiger.settings.sLMS');
$linkEvoConfigBefore = $GLOBALS['mediaTestEvo']->configValues;
try {
    $GLOBALS['mediaTestEvo']->configValues['friendly_url_suffix'] = '.html';
    $linkCourse = new Seiger\sLMS\Models\Course(['slug' => 'legacy_course', 'title' => '<Course>']);
    $setLinks = static fn ($options) => config(['seiger.settings.sLMS' => ['courses' => $options]]);
    foreach ([
        [[], 'courses/legacy_course.html'],
        [['base_path' => '/learning/'], 'learning/legacy_course.html'],
        [['base_path' => ''], 'legacy_course.html'],
        [['base_path' => '/'], 'legacy_course.html'],
        [['base_path' => 'learning', 'base_resource_id' => 5, 'suffix' => '.php'], 'learning/legacy_course.html'],
    ] as [$options, $relative]) {
        $setLinks($options);
        same('https://example.test/subsite/' . $relative, $linkCourse->link, 'Course URL honors configured base and suffix');
    }
    foreach ([['base_path' => '//external.test'], ['base_path' => '../secret'], ['base_path' => '/%2e%2e/secret'], ['base_path' => 'javascript:alert(1)'], ['base_path' => 'courses?x=1']] as $invalid) {
        $setLinks($invalid);
        same('', $linkCourse->link, 'Invalid link configuration yields no clickable URL');
    }
    foreach (['' => 'legacy_course', '/' => 'legacy_course/', '.htm' => 'legacy_course.htm'] as $cmsSuffix => $tail) {
        $GLOBALS['mediaTestEvo']->configValues['friendly_url_suffix'] = $cmsSuffix;
        $setLinks(['base_path' => 'courses']);
        same('https://example.test/subsite/courses/' . $tail, $linkCourse->link, 'Course suffix follows Evolution only');
    }
    $GLOBALS['mediaTestEvo']->configValues['friendly_url_suffix'] = '.html';
    $setLinks(['base_path' => 'courses']);
    $linkCourse->slug = 'space & unicode';
    same('https://example.test/subsite/courses/space%20%26%20unicode.html', $linkCourse->link, 'Slugs are encoded as a single URL segment');
    $linkCourse->slug = '';
    same('', $linkCourse->link, 'An unsaved course with no slug has no public URL');
    $linkCourse->slug = 'legacy_course';

    // Exercise the provider shape consumed by both native Evo UI views.
    $courseLinkRow = (new Seiger\sLMS\Tables\CoursesTableData())->rows(1, 30)[0];
    $linkColumn = collect(config('slms.courses.table.columns'))->firstWhere('key', 'title');
    same('link', $linkColumn['type'], 'Course names use the native link column');
    same('_blank', $courseLinkRow['title']['target'], 'Course names open publicly in a new tab');
    same('https://example.test/subsite/courses/sample.html', $courseLinkRow['title']['href'], 'Provider uses the saved course slug');
    $courseLinkRow['title']['label'] = '<Course>';
    $cellHtml = $views->make('evo::components.table.module.cell', ['row' => $courseLinkRow, 'column' => $linkColumn])->render();
    same(true, str_contains($cellHtml, 'href="https://example.test/subsite/courses/sample.html"'), 'Table title renders the configured public URL');
    same(true, str_contains($cellHtml, 'target="_blank"'), 'Table title renders new-tab behavior');
    same(true, str_contains($cellHtml, '@click.stop'), 'Public title does not trigger course workspace selection');
    same(true, str_contains($cellHtml, '&lt;Course&gt;'), 'Linked titles remain escaped');
    $listController = new Seiger\sLMS\Components\CatalogueTable();
    $listController->preset = 'slms.courses';
    $listHtml = $views->make('evo::components.table.module.list', ['controller' => $listController, 'config' => config('slms.courses.table'), 'rows' => [$courseLinkRow]])->render();
    same(true, str_contains($listHtml, 'href="https://example.test/subsite/courses/sample.html"'), 'List titles also open the public course page');
    same(true, str_contains($listHtml, '&lt;Course&gt;'), 'List titles remain escaped');
    $GLOBALS['mediaTestEvo']->write = false;
    try {
        same($courseLinkRow['title']['href'], (new Seiger\sLMS\Tables\CoursesTableData())->rows(1, 30)[0]['title']['href'], 'Read-only managers retain public course links');
    } finally { $GLOBALS['mediaTestEvo']->write = true; }

    // Register package defaults through the real provider while preserving project overrides.
    $fakeApp = new class extends Illuminate\Container\Container { public function registerModule(...$args): void {} };
    $fakeConfig = new Illuminate\Config\Repository(['seiger' => ['settings' => ['sLMS' => ['courses' => ['base_path' => 'training']]]]]);
    $fakeApp->instance('config', $fakeConfig);
    (new Seiger\sLMS\sLMSServiceProvider($fakeApp))->register();
    same('training', $fakeConfig->get('seiger.settings.sLMS.courses.base_path'), 'Package registration retains custom settings');
    $fakeConfig->set('seiger.settings.sLMS', []);
    (new Seiger\sLMS\sLMSServiceProvider($fakeApp))->register();
    same('courses', $fakeConfig->get('seiger.settings.sLMS.courses.base_path'), 'Package registration supplies a default base path');
} finally {
    config(['seiger.settings.sLMS' => $linkSettingsBefore]);
    $GLOBALS['mediaTestEvo']->configValues = $linkEvoConfigBefore;
    $GLOBALS['mediaTestEvo']->write = true;
}
echo "PASS course links: base paths, Evolution suffix, subdirectory sites, configuration overrides, native table/list links and permissions\n";
