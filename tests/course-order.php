<?php
/** Runs within structured-media.php's disposable database and rolls back its fixtures. */
$db->getConnection()->beginTransaction();
try {
    $db->table('s_lms_courses')->insert([
        ['id' => 20, 'slug' => 'order_zulu', 'title' => 'Zulu order', 'created_at' => '2026-01-01 00:00:00', 'updated_at' => '2026-01-02 00:00:00'],
        ['id' => 40, 'slug' => 'order-alpha', 'title' => 'Alpha order', 'created_at' => '2026-01-03 00:00:00', 'updated_at' => '2026-01-04 00:00:00'],
    ]);
    $before = $db->table('s_lms_courses')->orderBy('id')->get()->map(static function ($row): array {
        $data = (array) $row;
        unset($data['position']);
        return $data;
    })->all();
    $db->schema()->table('s_lms_courses', static function ($table): void {
        $table->dropIndex(['position', 'id']);
        $table->dropColumn('position');
    });
    $repository->log('2026_12_01_000006_create_s_lms_schema', 3);
    $migration->up();
    same([0, 1, 2], $db->table('s_lms_courses')->orderBy('id')->pluck('position')->all(), 'Previous schema receives consecutive course positions in ID order');
    $after = $db->table('s_lms_courses')->orderBy('id')->get()->map(static function ($row): array {
        $data = (array) $row;
        unset($data['position']);
        return $data;
    })->all();
    same($before, $after, 'Course upgrade preserves content, IDs and timestamps');
    $db->table('s_lms_courses')->where('id', 1)->update(['position' => 5]);
    $db->table('s_lms_courses')->whereIn('id', [20, 40])->update(['position' => 1]);
    $migration->up();
    same([5, 1, 1], $db->table('s_lms_courses')->orderBy('id')->pluck('position')->all(), 'Repeated upgrade preserves manually assigned course order');
    $migration->down();
    same(true, $db->schema()->hasColumn('s_lms_courses', 'position'), 'Rollback over previous schema preserves course data and positions');
    same(1, count(glob(dirname(__DIR__) . '/database/migrations/*.php')), 'Package keeps one consolidated migration');

    $ordered = new Seiger\sLMS\Tables\CoursesTableData();
    $ids = static fn ($provider, $page = 1, $size = 30): array => array_column($provider->rows($page, $size), 'id');
    same([20, 40, 1], $ids($ordered), 'Default course sort uses position with ID ties');
    same([40], $ids($ordered, 2, 1), 'Course order spans pagination');
    same([40, 20, 1], $ids(new Seiger\sLMS\Tables\CoursesTableData(['sort' => 'id', 'direction' => 'desc'])), 'Explicit ID sorting remains available');
    same([1, 20, 40], $ids(new Seiger\sLMS\Tables\CoursesTableData(['sort' => 'position', 'direction' => 'desc'])), 'Descending position sort retains ID tie breaker');
    same([20, 40], $ids(new Seiger\sLMS\Tables\CoursesTableData(['search' => 'order'])), 'Search uses saved course positions');
    same(6, $ordered->modalDefaults()['position'], 'New course defaults to the end of the complete catalogue');
    $form = $ordered->modalData(20);
    same(1, $form['position'], 'Settings load the saved position');
    $form['position'] = 7;
    $ordered->saveModal($form, 20, 'edit');
    same(7, Seiger\sLMS\Models\Course::findOrFail(20)->position, 'Settings save an integer course position');
    same('order_zulu', Seiger\sLMS\Models\Course::findOrFail(20)->slug, 'Saving order retains an unchanged imported slug');
    $badSlug = $form;
    $badSlug['slug'] = 'changed_slug';
    try { $ordered->saveModal($badSlug, 20, 'edit'); throw new RuntimeException('New legacy-style slug accepted'); }
    catch (Illuminate\Validation\ValidationException $exception) {
        same(true, array_key_exists('modalData.slug', $exception->errors()), 'Changed slugs still use canonical format');
    }
    foreach ([-1, 1.5, 'bad', 2147483648, ''] as $badPosition) {
        $bad = $form;
        $bad['position'] = $badPosition;
        try { $ordered->saveModal($bad, 20, 'edit'); throw new RuntimeException('Invalid course order accepted'); }
        catch (Illuminate\Validation\ValidationException $exception) {
            same(true, array_key_exists('modalData.position', $exception->errors()), 'Position error belongs to the visible field');
        }
    }
    same(7, Seiger\sLMS\Models\Course::findOrFail(20)->position, 'Invalid order leaves the course unchanged');
    $oldForm = $form;
    unset($oldForm['position']);
    $ordered->saveModal($oldForm, 20, 'edit');
    same(7, Seiger\sLMS\Models\Course::findOrFail(20)->position, 'Omitting position in an older form preserves its value');
    $newForm = $ordered->modalDefaults();
    $newForm['title'] = 'New course';
    $newForm['slug'] = 'order-new';
    unset($newForm['position']);
    $created = $ordered->saveModal($newForm);
    same(8, Seiger\sLMS\Models\Course::findOrFail($created)->position, 'New courses append even when an older form omits position');

    // Reordering from a filtered/page view still updates the complete catalogue.
    $filtered = new Seiger\sLMS\Tables\CoursesTableData(['search' => 'order']);
    $filtered->moveRow(20, 'up');
    same([40, 20, 1, $created], $ids($ordered), 'Arrow move uses complete course order');
    $filtered->reorderRow($created, 40, 'before');
    same([$created, 40, 20, 1], $ids($ordered), 'Drag can move a course across pages');
    $ordered->reorderRow($created, 20, 'after');
    same([40, 20, $created, 1], $ids($ordered), 'Drag supports placement after a target');
    $positions = $db->table('s_lms_courses')->orderBy('id')->pluck('position', 'id')->all();
    try { $ordered->reorderRow(40, 99999, 'before'); throw new RuntimeException('Missing target accepted'); }
    catch (Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {}
    same($positions, $db->table('s_lms_courses')->orderBy('id')->pluck('position', 'id')->all(), 'Invalid drag target is atomic');
    try { $ordered->moveRow(40, 'sideways'); throw new RuntimeException('Invalid movement accepted'); }
    catch (Symfony\Component\HttpKernel\Exception\HttpException $exception) { same(422, $exception->getStatusCode(), 'Invalid move rejected'); }
    $GLOBALS['mediaTestEvo']->write = false;
    try {
        try { $ordered->moveRow(40, 'down'); throw new RuntimeException('Reader moved a course'); }
        catch (Symfony\Component\HttpKernel\Exception\HttpException $exception) { same(403, $exception->getStatusCode(), 'Reader cannot change course order'); }
        $columns = $ordered->columns(config('slms.courses.table.columns'));
        same('text', $columns[0]['type'], 'Reader sees positions without drag handles or arrow controls');
    } finally {
        $GLOBALS['mediaTestEvo']->write = true;
    }
    same($positions, $db->table('s_lms_courses')->orderBy('id')->pluck('position', 'id')->all(), 'Rejected movement leaves positions unchanged');
} finally {
    $db->getConnection()->rollBack();
}
echo "PASS course order: schema upgrade, retained data, settings, validation, stable sorting, pagination, creation, drag, arrows and write access\n";
