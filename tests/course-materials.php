<?php
/** Shared course files run against the disposable database and retain all existing fixtures. */
$db->getConnection()->beginTransaction();
try {
    $courses = new Seiger\sLMS\Tables\CoursesTableData();
    $originalLesson = Seiger\sLMS\Models\Lesson::findOrFail(8)->only(['attachments', 'content', 'details']);
    same([], Seiger\sLMS\Models\Course::findOrFail(1)->materials(), 'Existing course needs no migration for shared files');
    same([], $courses->modalData(1)['details']['attachments'], 'Old courses load an empty shared list');
    $db->table('s_lms_courses')->where('id', 1)->update(['details' => json_encode(['source' => ['id' => 823], 'custom' => 'keep'])]);
    $common = [
        ['title' => 'Common notes', 'path' => 'assets/files/common.pdf'],
        ['title' => 'Workbook', 'path' => '/assets/files/workbook.xlsx'],
    ];
    $author = new Seiger\sLMS\Components\CourseWorkspace();
    $author->mount(context: ['course_id' => 1]);
    $author->requestSettings('materials');
    same('materials', $author->settingsSection, 'Shared materials section opens');
    same(['details.attachments'], array_column($author->modalFields(), 'name'), 'Course files have their own settings section');
    $author->addModalItem('details.attachments');
    same([['title' => '', 'path' => '']], $author->modalData['details']['attachments'], 'Native repeater adds nested course files');
    $author->removeModalItem('details.attachments', 0);
    same(false, $author->isDirty(), 'Removing a new empty item restores the clean state');
    $author->modalData['details']['attachments'] = $common;
    $author->moveModalItem('details.attachments', 1, 'up');
    same(array_reverse($common), $author->modalData['details']['attachments'], 'Course materials reorder');
    $author->moveModalItem('details.attachments', 0, 'down');
    $author->saveModal();
    same(false, $author->isDirty(), 'Shared file save clears unsaved marker');
    same(true, $author->saved, 'Shared file save confirms completion');
    same($common, Seiger\sLMS\Models\Course::findOrFail(1)->materials(), 'Course files persist in display order');
    same(['id' => 823], Seiger\sLMS\Models\Course::findOrFail(1)->details['source'], 'Shared file save retains import metadata');
    same('keep', Seiger\sLMS\Models\Course::findOrFail(1)->details['custom'], 'Shared file save retains unknown metadata');
    same($originalLesson, Seiger\sLMS\Models\Lesson::findOrFail(8)->only(['attachments', 'content', 'details']), 'Shared file save does not rewrite any lecture');

    $own = [
        ['title' => 'Duplicate common PDF', 'path' => 'https://example.test/subsite/assets/files/common.pdf'],
        ['title' => 'Lecture only', 'path' => '/assets/files/lecture.pdf'],
    ];
    Seiger\sLMS\Models\Lesson::findOrFail(8)->update(['attachments' => $own]);
    same([...$common, $own[1]], Seiger\sLMS\Models\Lesson::findOrFail(8)->materials(), 'Lecture combines shared and own files without duplicate resolved URLs');
    same($own, Seiger\sLMS\Models\Lesson::findOrFail(8)->attachments, 'Combined display leaves original attachment rows intact');
    $other = Seiger\sLMS\Models\Course::create(['slug' => 'materials-other', 'title' => 'Other', 'details' => ['attachments' => [['title' => 'Foreign', 'path' => '/foreign.pdf']]]]);
    $module = $other->modules()->create(['slug' => 'materials-other', 'title' => 'Other']);
    $foreign = $module->lessons()->create(['slug' => 'materials-other', 'title' => 'Other']);
    same($other->materials(), $foreign->materials(), 'A lecture inherits only its own course materials');

    $form = $courses->modalData(1);
    $old = $form; unset($old['details']['attachments']);
    $courses->saveModal($old, 1, 'edit');
    same($common, Seiger\sLMS\Models\Course::findOrFail(1)->materials(), 'Older forms preserve omitted shared files');
    $beforeInvalid = Seiger\sLMS\Models\Course::findOrFail(1)->getAttributes();
    foreach ([
        'invalid', ['named' => $common[0]], ['bad item'],
        [['title' => '', 'path' => '/file.pdf']],
        [['title' => ['invalid'], 'path' => '/file.pdf']],
        [['title' => 'File', 'path' => 'javascript:alert(1)']],
        [['title' => 'File', 'path' => '//example.test/file.pdf']],
        [['title' => 'File', 'path' => '/assets/../private.pdf']],
        [['title' => 'File', 'path' => '/file.pdf', 'unexpected' => true]],
    ] as $invalidFiles) {
        $bad = $form; $bad['title'] = 'Rejected edit'; $bad['details']['attachments'] = $invalidFiles;
        try { $courses->saveModal($bad, 1, 'edit'); throw new RuntimeException('Invalid shared material accepted'); }
        catch (Illuminate\Validation\ValidationException $exception) {
            same(true, (bool) array_filter(array_keys($exception->errors()), static fn ($key) => str_starts_with($key, 'modalData.details.attachments')), 'Shared validation errors belong to visible fields');
        }
        same($beforeInvalid, Seiger\sLMS\Models\Course::findOrFail(1)->getAttributes(), 'Rejected course material save is atomic');
    }
    $author->modalData['details']['attachments'][0]['title'] = 'Unsaved common title';
    $author->requestOpen('lesson', 8);
    same('settings', $author->selection, 'Unsaved shared files block navigation');
    $author->resolveNavigation('save');
    same('lesson', $author->selection, 'Validated shared save resumes lecture navigation');
    same('Unsaved common title', Seiger\sLMS\Models\Course::findOrFail(1)->materials()[0]['title'], 'Navigation guard saves the course materials');
    $author->requestSettings('materials');
    $author->modalData['details']['attachments'] = [];
    $author->requestOpen('lesson', 8);
    $author->resolveNavigation('discard');
    same(2, count(Seiger\sLMS\Models\Course::findOrFail(1)->materials()), 'Discard preserves saved shared files');
    $author->requestSettings('materials');
    $author->modalData['details']['attachments'] = [];
    $author->saveModal();
    same([], Seiger\sLMS\Models\Course::findOrFail(1)->materials(), 'Shared list can be cleared');
    same($own, Seiger\sLMS\Models\Lesson::findOrFail(8)->materials(), 'Clearing shared files retains all lecture attachments');
    $GLOBALS['mediaTestEvo']->write = false;
    try {
        try { $courses->saveModal($form, 1, 'edit'); throw new RuntimeException('Reader saved course materials'); }
        catch (Symfony\Component\HttpKernel\Exception\HttpException $exception) { same(403, $exception->getStatusCode(), 'Read-only manager cannot save shared files'); }
        try { $author->saveModal(); throw new RuntimeException('Reader saved workspace materials'); }
        catch (Symfony\Component\HttpKernel\Exception\HttpException $exception) { same(403, $exception->getStatusCode(), 'Workspace protects shared file writes'); }
    } finally { $GLOBALS['mediaTestEvo']->write = true; }
    same([['title' => 'Safe', 'path' => '/safe.pdf']], Seiger\sLMS\Support\LessonMedia::mergeAttachments([
        ['title' => 'Unsafe', 'path' => 'javascript:alert(1)'], ['title' => 'Safe', 'path' => '/safe.pdf'], ['path' => '/missing-title.pdf'], 'broken',
    ]), 'Display rejects malformed or unsafe stored media');
} finally {
    $GLOBALS['mediaTestEvo']->write = true;
    $db->getConnection()->rollBack();
}
echo "PASS course materials: ordered shared files, inheritance, deduplication, isolation, metadata, validation, clean state, navigation and permissions\n";
