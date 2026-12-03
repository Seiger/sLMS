<?php
/** Render the actual shared-materials fields using the offline Blade services. */
$db->getConnection()->beginTransaction();
set_error_handler(static function ($severity, $message, $file, $line): never { throw new ErrorException($message, 0, $severity, $file, $line); });
try {
    $materialCourse = Seiger\sLMS\Models\Course::findOrFail(1);
    $materialCourse->update(['details' => ['attachments' => [['title' => '<Shared PDF>', 'path' => 'assets/files/shared.pdf']]]]);
    $materialAuthor = new Seiger\sLMS\Components\CourseWorkspace();
    $materialAuthor->mount(context: ['course_id' => 1]);
    $materialAuthor->requestSettings('materials');
    $settingsHtml = $views->make('sLMS::workspace.editor', $materialAuthor->render()->getData() + get_object_vars($materialAuthor) + ['errors' => $errors])->render();
    same(true, str_contains($settingsHtml, 'modalData.details.attachments.0.path'), 'Actual course settings bind nested file paths');
    same(true, str_contains($settingsHtml, "addModalItem('details.attachments')"), 'Actual course settings add shared files');
    same(true, str_contains($settingsHtml, 'evo-ui-field--name-details-attachments'), 'Course settings use the compact attachment layout');
    $materialAuthor->requestOpen('lesson', 8);
    $lectureHtml = $views->make('sLMS::workspace.editor', $materialAuthor->render()->getData() + get_object_vars($materialAuthor) + ['errors' => $errors])->render();
    same(true, str_contains($lectureHtml, 'slms-workspace__course-materials'), 'Full lecture renders common files in a collapsible block');
    same(true, str_contains($lectureHtml, '&lt;Shared PDF&gt;'), 'Material names are escaped');
    same(true, str_contains($lectureHtml, 'https://example.test/subsite/assets/files/shared.pdf'), 'Shared links respect site subdirectory');
    same(true, str_contains($lectureHtml, "goSettings('materials')"), 'Lecture links to course materials through the navigation guard');
    same(true, str_contains($lectureHtml, 'modalData.attachments.0.path'), 'Full lecture retains its own attachment editor');
    $readerHtml = $views->make('sLMS::workspace.course-materials', ['course' => $materialCourse, 'canWrite' => false])->render();
    same(true, str_contains($readerHtml, 'shared.pdf'), 'Read-only managers can read common links');
    same(false, str_contains($readerHtml, 'goSettings'), 'Read-only shared block has no edit action');
    if ($proofDirectory = getenv('SLMS_UI_PROOF_DIR')) {
        file_put_contents($proofDirectory . '/course-materials.html', $settingsHtml);
        file_put_contents($proofDirectory . '/lecture-materials.html', $lectureHtml);
    }
} finally { restore_error_handler(); $db->getConnection()->rollBack(); }
echo "PASS course materials Blade: compact course editor, lecture context, escaped titles, resolved links and read-only display\n";
