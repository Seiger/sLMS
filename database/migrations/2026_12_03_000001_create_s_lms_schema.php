<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Seiger\sLMS\Support\LessonMediaUpgrade;

/**
 * Defines course order, module trainers and optional tests while preserving learning data.
 *
 * @since 0.2.0
 */
return new class extends Migration
{
    private const PREVIOUS_PERMISSIONS_SCHEMA = '2026_12_03_000008_create_s_lms_schema';

    private const PREVIOUS_ORDER_SCHEMA = '2026_12_02_000007_create_s_lms_schema';

    private const PREVIOUS_COURSE_SCHEMA = '2026_12_01_000006_create_s_lms_schema';

    private const MEDIA_PREDECESSOR = '2026_11_17_000003_create_s_lms_schema';

    private const PREVIOUS_WORKSPACE_SCHEMA = '2026_11_22_000004_create_s_lms_schema';

    private const PREVIOUS_MODULE_SCHEMA = '2026_12_01_000005_create_s_lms_schema';

    private const PREVIOUS_SCHEMA = '2026_11_17_000001_create_s_lms_schema';

    private const PREVIOUS_ATTEMPTS_SCHEMA = '2026_11_17_000002_create_s_lms_schema';

    private const PREVIOUS_MIGRATIONS = [
        's_lms_courses' => '2026_11_16_000001_create_s_lms_courses_table',
        's_lms_modules' => '2026_11_16_000002_create_s_lms_modules_table',
        's_lms_lessons' => '2026_11_16_000003_create_s_lms_lessons_table',
        's_lms_assessments' => '2026_11_16_000004_create_s_lms_assessments_table',
        's_lms_assessment_questions' => '2026_11_16_000005_create_s_lms_assessment_questions_table',
        's_lms_assessment_options' => '2026_11_16_000006_create_s_lms_assessment_options_table',
    ];

    /**
     * Create missing trainer and learning tables without importing project data.
     *
     * @since 0.2.0
     */
    public function up(): void
    {
        foreach ($this->tables() as $table => $definition) {
            if (!Schema::hasTable($table)) {
                Schema::create($table, $definition);
            }
        }

        if (!Schema::hasColumn('s_lms_courses', 'details')) {
            Schema::table('s_lms_courses', static function (Blueprint $table): void {
                $table->json('details')->nullable();
            });
        }
        if (!Schema::hasColumn('s_lms_courses', 'position')) {
            Schema::table('s_lms_courses', static function (Blueprint $table): void {
                $table->unsignedInteger('position')->default(0);
                $table->index(['position', 'id']);
            });
            // Existing catalogues retain their ID order; never seed project-specific positions.
            $position = 0;
            DB::table('s_lms_courses')->select('id')->orderBy('id')->chunkById(100, static function ($courses) use (&$position): void {
                foreach ($courses as $course) {
                    DB::table('s_lms_courses')->where('id', $course->id)->update(['position' => $position++]);
                }
            });
        }
        $addingAssessmentSetting = !Schema::hasColumn('s_lms_modules', 'assessment_enabled');
        $hasLegacyKind = Schema::hasColumn('s_lms_modules', 'kind');
        if ($addingAssessmentSetting) {
            Schema::table('s_lms_modules', static function (Blueprint $table): void {
                $table->boolean('assessment_enabled')->default(false);
            });
        }
        if ($addingAssessmentSetting || $hasLegacyKind) {
            DB::table('s_lms_modules')->whereIn('id', DB::table('s_lms_assessments')->select('module_id'))
                ->update(['assessment_enabled' => true]);
        }
        if ($hasLegacyKind) {
            Schema::table('s_lms_modules', static function (Blueprint $table): void {
                $table->dropColumn('kind');
            });
        }
        foreach (['video_url', 'duration_seconds', 'attachments', 'details'] as $column) {
            if (!Schema::hasColumn('s_lms_lessons', $column)) {
                Schema::table('s_lms_lessons', static function (Blueprint $table) use ($column): void {
                    match ($column) {
                        'video_url' => $table->text($column)->nullable(),
                        'duration_seconds' => $table->unsignedInteger($column)->nullable(),
                        default => $table->json($column)->nullable(),
                    };
                });
            }
        }
        LessonMediaUpgrade::run();
        $this->permissions();
    }

    /**
     * Reverse this migration without dropping tables installed by earlier sLMS migrations.
     *
     * @since 0.2.0
     */
    public function down(): void
    {
        $repository = app('migration.repository');
        $previous = $repository->repositoryExists() ? $repository->getRan() : [];
        // An upgrade rollback must not discard source backups or existing learning data.
        if (array_intersect($previous, [self::PREVIOUS_PERMISSIONS_SCHEMA, self::PREVIOUS_ORDER_SCHEMA, self::PREVIOUS_COURSE_SCHEMA, self::PREVIOUS_MODULE_SCHEMA, self::PREVIOUS_WORKSPACE_SCHEMA, self::MEDIA_PREDECESSOR, self::PREVIOUS_ATTEMPTS_SCHEMA, self::PREVIOUS_SCHEMA, ...array_values(self::PREVIOUS_MIGRATIONS)])) {
            return;
        }
        $this->removePermissions();
        foreach (array_reverse(array_keys($this->tables())) as $table) {
            Schema::dropIfExists($table);
        }
    }

    /**
     * Register the shared role flags idempotently without granting access to non-administrator roles.
     *
     * @since 0.2.0
     */
    private function permissions(): void
    {
        if (!Schema::hasTable('permissions_groups') || !Schema::hasTable('permissions')) return;
        $group = DB::table('permissions_groups')->where('name', 'Seiger packages')->first();
        $groupId = $group?->id ?? DB::table('permissions_groups')->insertGetId([
            'name' => 'Seiger packages', 'lang_key' => 'seiger_packages', 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach (['slms' => ['Access sLMS Interface', 'permission_access'], 'slms_settings' => ['Configure sLMS', 'permission_settings']] as $key => [$name, $label]) {
            $values = ['name' => $name, 'lang_key' => 'sLMS::configuration.' . $label, 'group_id' => $groupId, 'disabled' => 0, 'updated_at' => now()];
            if (DB::table('permissions')->where('key', $key)->exists()) {
                DB::table('permissions')->where('key', $key)->update($values);
            } else {
                DB::table('permissions')->insert(['key' => $key, 'created_at' => now()] + $values);
            }
            if (Schema::hasTable('role_permissions') && !DB::table('role_permissions')->where('role_id', 1)->where('permission', $key)->exists()) {
                DB::table('role_permissions')->insert(['role_id' => 1, 'permission' => $key, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    /**
     * Remove only sLMS role flags on a fresh rollback, retaining other packages and their shared group.
     *
     * @since 0.2.0
     */
    private function removePermissions(): void
    {
        if (Schema::hasTable('role_permissions')) DB::table('role_permissions')->whereIn('permission', ['slms', 'slms_settings'])->delete();
        if (!Schema::hasTable('permissions')) return;
        DB::table('permissions')->whereIn('key', ['slms', 'slms_settings'])->delete();
        if (Schema::hasTable('permissions_groups')) {
            $group = DB::table('permissions_groups')->where('name', 'Seiger packages')->first();
            if ($group && !DB::table('permissions')->where('group_id', $group->id)->exists()) {
                DB::table('permissions_groups')->where('id', $group->id)->delete();
            }
        }
    }

    /**
     * Define the complete package schema in creation order.
     *
     * @return array<string, Closure(Blueprint): void>
     * @since 0.2.0
     */
    private function tables(): array
    {
        return [
            's_lms_courses' => static function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('resource_id')->nullable()->index();
                $table->string('slug', 191)->unique();
                $table->string('title');
                $table->text('description')->nullable();
                $table->boolean('published')->default(false);
                $table->unsignedInteger('position')->default(0);
                $table->json('details')->nullable();
                $table->timestamps();
                $table->index(['position', 'id']);
            },
            's_lms_modules' => static function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('course_id')->constrained('s_lms_courses')->restrictOnDelete();
                $table->string('slug', 191);
                $table->string('title');
                $table->text('description')->nullable();
                $table->boolean('assessment_enabled')->default(false);
                $table->unsignedInteger('position')->default(0);
                $table->boolean('published')->default(false);
                $table->timestamps();

                $table->unique(['course_id', 'slug']);
                $table->index(['course_id', 'position', 'id']);
            },
            's_lms_module_trainers' => static function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('module_id')->constrained('s_lms_modules')->cascadeOnDelete();
                $table->string('name');
                $table->string('role')->nullable();
                $table->text('description')->nullable();
                $table->text('image')->nullable();
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();
                $table->index(['module_id', 'position', 'id']);
            },
            's_lms_lessons' => static function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('module_id')->constrained('s_lms_modules')->restrictOnDelete();
                $table->string('slug', 191);
                $table->string('title');
                $table->longText('content')->nullable();
                $table->text('video_url')->nullable();
                $table->unsignedInteger('duration_seconds')->nullable();
                $table->json('attachments')->nullable();
                $table->json('details')->nullable();
                $table->unsignedInteger('position')->default(0);
                $table->boolean('published')->default(false);
                $table->timestamps();

                $table->unique(['module_id', 'slug']);
                $table->index(['module_id', 'position', 'id']);
            },
            's_lms_assessments' => static function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('module_id')->unique()->constrained('s_lms_modules')->restrictOnDelete();
                $table->timestamps();
            },
            's_lms_assessment_questions' => static function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('assessment_id')->constrained('s_lms_assessments')->cascadeOnDelete();
                $table->text('prompt');
                $table->unsignedInteger('position');
                $table->unsignedInteger('revision')->default(1);
                $table->index(['assessment_id', 'position', 'id']);
                $table->timestamps();
            },
            's_lms_assessment_options' => static function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('question_id')->constrained('s_lms_assessment_questions')->cascadeOnDelete();
                $table->text('text');
                $table->boolean('is_correct')->default(false);
                $table->unsignedInteger('position');
                $table->index(['question_id', 'position', 'id']);
                $table->timestamps();
            },
            's_lms_assessment_versions' => static function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('assessment_id')->constrained('s_lms_assessments')->restrictOnDelete();
                $table->char('fingerprint', 64);
                $table->json('definition');
                $table->unsignedTinyInteger('pass_percent');
                $table->unique(['assessment_id', 'fingerprint'], 'slms_assessment_version_hash_unique');
                $table->timestamps();
            },
            's_lms_assessment_attempts' => static function (Blueprint $table): void {
                $table->engine = 'InnoDB';
                $table->id();
                $table->foreignId('version_id')->constrained('s_lms_assessment_versions')->restrictOnDelete();
                $table->unsignedBigInteger('web_user_id');
                $table->json('answers');
                $table->unsignedInteger('total_questions');
                $table->unsignedInteger('score')->nullable();
                $table->unsignedTinyInteger('score_percent')->nullable();
                $table->boolean('is_successful')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->index(['web_user_id', 'submitted_at', 'id'], 'slms_attempt_user_submission_index');
                $table->timestamps();
            },
        ];
    }
};
