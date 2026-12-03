<?php
/** Runs within configuration.php's disposable transaction. */
$db->schema()->create('permissions_groups', static function ($table): void {
    $table->increments('id'); $table->string('name'); $table->string('lang_key'); $table->timestamps();
});
$db->schema()->create('permissions', static function ($table): void {
    $table->increments('id'); $table->string('key')->unique(); $table->string('name'); $table->string('lang_key');
    $table->unsignedInteger('group_id'); $table->boolean('disabled'); $table->timestamps();
});
$db->schema()->create('role_permissions', static function ($table): void {
    $table->increments('id'); $table->integer('role_id'); $table->string('permission'); $table->timestamps();
});
$groupId = $db->table('permissions_groups')->insertGetId(['name' => 'Seiger packages', 'lang_key' => 'seiger_packages']);
$db->table('permissions')->insert(['key' => 'stask', 'name' => 'sTask', 'lang_key' => 'sTask::global.permission_access', 'group_id' => $groupId, 'disabled' => 0]);
$db->table('role_permissions')->insert(['role_id' => 2, 'permission' => 'stask']);
$staskBefore = json_encode($db->table('permissions')->where('key', 'stask')->first());
$learningBefore = json_encode([$db->table('s_lms_courses')->get(), $db->table('s_lms_lessons')->get()]);
$repository->log('2026_12_02_000007_create_s_lms_schema', 99);
$migration->up(); $migration->up();
same(1, $db->table('permissions_groups')->where('name', 'Seiger packages')->count(), 'Role migration reuses the shared Seiger group');
same(2, $db->table('permissions')->whereIn('key', ['slms', 'slms_settings'])->count(), 'Role migration installs exactly two sLMS flags');
same(2, $db->table('role_permissions')->where('role_id', 1)->whereIn('permission', ['slms', 'slms_settings'])->count(), 'Administrator receives both role flags once');
same(0, $db->table('role_permissions')->where('role_id', 2)->whereIn('permission', ['slms', 'slms_settings'])->count(), 'Other roles receive no implicit grant');
$db->table('role_permissions')->insert(['role_id' => 2, 'permission' => 'slms']);
$migration->up();
same(1, $db->table('role_permissions')->where('role_id', 2)->where('permission', 'slms')->count(), 'Repeated migration retains explicitly assigned access');
same($staskBefore, json_encode($db->table('permissions')->where('key', 'stask')->first()), 'Other packages retain their permission metadata');
same($learningBefore, json_encode([$db->table('s_lms_courses')->get(), $db->table('s_lms_lessons')->get()]), 'Permission upgrade preserves all learning data');
$migration->down();
same(true, $db->schema()->hasTable('s_lms_courses'), 'Upgrade rollback retains existing learning tables');
$db->table('migrations')->delete();
$repository->log('2026_12_03_000008_create_s_lms_schema', 100);
$migration->down();
same(true, $db->schema()->hasTable('s_lms_courses'), 'Consolidated rollback retains the already-applied 000008 schema');
$db->table('migrations')->delete();
$migration->down();
same(0, $db->table('permissions')->whereIn('key', ['slms', 'slms_settings'])->count(), 'Fresh rollback removes sLMS flags');
same(0, $db->table('role_permissions')->whereIn('permission', ['slms', 'slms_settings'])->count(), 'Fresh rollback removes only sLMS role grants');
same(1, $db->table('permissions')->where('key', 'stask')->count(), 'Shared group remains for sTask');
same(1, $db->table('permissions_groups')->where('id', $groupId)->count(), 'Shared group is not removed while other permissions use it');
$theme = new class { public array $lexicon = []; public function setLexicon($key, $value): void { $this->lexicon[$key] = $value; } };
$permissionApp = new Illuminate\Container\Container();
$permissionApp->bind('ManagerTheme', static fn () => $theme);
$provider = new Seiger\sLMS\sLMSServiceProvider($permissionApp);
(new ReflectionMethod($provider, 'registerManagerPermissionLexicon'))->invoke($provider);
$permissionApp->make('ManagerTheme');
same('Пакети Seiger', $theme->lexicon['seiger_packages'], 'Legacy role screen receives the translated shared group label');
same('Зміна конфігурації sLMS', $theme->lexicon['sLMS::configuration.permission_settings'], 'Legacy role screen receives the configuration permission label');
echo "PASS sLMS role flags: prior-schema upgrade, group reuse, explicit grants, translations, data retention and safe rollback\n";
