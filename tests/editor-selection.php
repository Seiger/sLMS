<?php
/** Editor preference checks use structured-media.php's isolated SQLite and actual Blade renderer. */
$originalEditorDetails = Seiger\sLMS\Models\Lesson::findOrFail(8)->details;
$editorHost = $GLOBALS['mediaTestEvo'];
$editorHost->editors = ['eTinyMCE', 'dTuiEditor'];
$editorHost->systemEditor = 'eTinyMCE';
$author->requestOpen('lesson', 8);
$contentField = ['name' => 'content', 'type' => 'editor'];
$editorFieldId = static function ($component): string {
    $field = collect($component->modalFields())->firstWhere('name', 'content');
    return 'evo-modal-slms-lessons-content-' . $field['id_suffix'];
};
$renderLecture = static function ($component) use ($views, $errors): string {
    return $views->make('sLMS::workspace.editor', $component->render()->getData() + get_object_vars($component) + ['errors' => $errors])->render();
};
same('eTinyMCE', $author->modalEditorValue($contentField, ''), 'New preference uses the current system editor');
$initialEditorId = $editorFieldId($author);
$initialEditorHtml = $renderLecture($author);
same(true, str_contains($initialEditorHtml, 'for="' . $initialEditorId . '"'), 'Field label targets the actual remounted textarea');
same(true, str_contains($initialEditorHtml, 'data-test-editor="eTinyMCE"'), 'Initializer and selection agree');
$beforeEditorContent = $author->modalData['content'];
$author->selectModalEditor($initialEditorId, 'dTuiEditor');
same($beforeEditorContent, $author->modalData['content'], 'Selection does not overwrite synchronized content');
same('dTuiEditor', $author->modalData['details']['content_editor'], 'Preference becomes part of the editable payload');
same(true, $author->isDirty(), 'An unsaved preference participates in navigation protection');
same(false, isset(Seiger\sLMS\Models\Lesson::findOrFail(8)->details['content_editor']), 'Selecting does not persist before saving');
$selectedEditorId = $editorFieldId($author);
same(false, $selectedEditorId === $initialEditorId, 'Selection changes the ID of the editor instance');
$selectedEditorHtml = $renderLecture($author);
same(true, str_contains($selectedEditorHtml, 'lecture-editor-mount-' . $selectedEditorId), 'Replacement key belongs to the wrapper outside wire:ignore');
same(true, str_contains($selectedEditorHtml, 'data-test-editor="dTuiEditor"'), 'Selected editor supplies the initializer');
$author->saveModal();
same('dTuiEditor', Seiger\sLMS\Models\Lesson::findOrFail(8)->details['content_editor'], 'Save persists the lecture editor');
$freshEditorWorkspace = new Seiger\sLMS\Components\CourseWorkspace();
$freshEditorWorkspace->mount(context: ['course_id' => 1]);
$freshEditorWorkspace->requestOpen('lesson', 8);
same('dTuiEditor', $freshEditorWorkspace->modalEditorValue($contentField, ''), 'Fresh workspace restores the saved choice');
$author->selectModalEditor($editorFieldId($author), 'eTinyMCE');
$returnEditorHtml = $renderLecture($author);
$author->modalData['duration'] = 'invalid';
try { $author->saveModal(); throw new RuntimeException('Invalid lecture save accepted'); }
catch (Illuminate\Validation\ValidationException) {}
same('dTuiEditor', Seiger\sLMS\Models\Lesson::findOrFail(8)->details['content_editor'], 'Rejected save cannot persist a pending editor preference');

$editorHost->editors = ['eTinyMCE'];
same('eTinyMCE', $freshEditorWorkspace->modalEditorValue($contentField, ''), 'Removed editor falls back to the system editor');
same([['value' => 'eTinyMCE', 'label' => 'eTinyMCE']], $freshEditorWorkspace->modalEditorOptions($contentField), 'Only the available editor remains in the selector');
$fallbackHtml = $renderLecture($freshEditorWorkspace);
same(true, str_contains($fallbackHtml, 'data-test-editor="eTinyMCE"'), 'Fallback initializer uses the effective editor');
same(false, str_contains($fallbackHtml, 'value="dTuiEditor"'), 'Selector never displays the removed editor');
$freshEditorWorkspace->saveModal();
same('eTinyMCE', Seiger\sLMS\Models\Lesson::findOrFail(8)->details['content_editor'], 'Saving canonicalizes a stale preference');
$legacyEditorPayload = (new Seiger\sLMS\Tables\CurriculumTableData(['parent_id' => 1], ['key' => 'slms.lessons']))->modalData(8);
unset($legacyEditorPayload['details']['content_editor']);
(new Seiger\sLMS\Tables\CurriculumTableData(['parent_id' => 1], ['key' => 'slms.lessons']))->saveModal($legacyEditorPayload, 8, 'edit');
same('eTinyMCE', Seiger\sLMS\Models\Lesson::findOrFail(8)->details['content_editor'], 'Older payloads preserve the editor preference');

$editorHost->editors = ['dTuiEditor', 'eTinyMCE'];
$freshEditorWorkspace->modalData['details']['content_editor'] = 'Unavailable';
same('eTinyMCE', $freshEditorWorkspace->modalEditorValue($contentField, ''), 'Fallback prefers system over registration order');
$editorHost->systemEditor = 'none';
same('none', $freshEditorWorkspace->modalEditorValue($contentField, ''), 'System plain-text mode is honored even with registered plugins');
same('none', $freshEditorWorkspace->modalEditorOptions($contentField)[0]['value'], 'Selector displays the effective system plain-text option');
$editorHost->systemEditor = 'eTinyMCE';
$editorHost->editors = [];
same('none', $freshEditorWorkspace->modalEditorValue($contentField, ''), 'No active editor leaves a usable plain textarea');
same('none', $freshEditorWorkspace->modalEditorOptions($contentField)[0]['value'], 'Plain-text fallback remains visibly selected');
$editorHost->editors = ['eTinyMCE', 'dTuiEditor'];
$GLOBALS['mediaTestEvo']->write = false;
try { $freshEditorWorkspace->selectModalEditor($editorFieldId($freshEditorWorkspace), 'dTuiEditor'); throw new RuntimeException('Read-only selection accepted'); }
catch (Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException) {}
$GLOBALS['mediaTestEvo']->write = true;
try { $freshEditorWorkspace->selectModalEditor('foreign-field', 'dTuiEditor'); throw new RuntimeException('Foreign field selection accepted'); }
catch (Symfony\Component\HttpKernel\Exception\HttpException $error) { same(422, $error->getStatusCode(), 'Editor selection validates its field context'); }

if ($editorProof = getenv('SLMS_UI_PROOF_DIR')) {
    file_put_contents($editorProof . '/editor-initial.html', $initialEditorHtml);
    file_put_contents($editorProof . '/editor-selected.html', $selectedEditorHtml);
    file_put_contents($editorProof . '/editor-return.html', $returnEditorHtml);
    file_put_contents($editorProof . '/editor-fallback.html', $fallbackHtml);
}
Seiger\sLMS\Models\Lesson::findOrFail(8)->update(['details' => $originalEditorDetails]);
$author->modalData = $author->cleanData;
$author->requestOpen('module', 1);
echo "PASS editor selection: scoped switch, keyed remount, preference persistence, fresh workspace and current-system fallback\n";
