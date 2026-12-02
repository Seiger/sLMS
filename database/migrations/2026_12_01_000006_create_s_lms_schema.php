<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Seiger\sLMS\Support\LessonMediaUpgrade;

/**
 * Defines module trainers and optional tests while preserving existing learning data.
 *
 * @since 0.2.0
 */
return new class extends Migration
{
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
        if (array_intersect($previous, [self::PREVIOUS_MODULE_SCHEMA, self::PREVIOUS_WORKSPACE_SCHEMA, self::MEDIA_PREDECESSOR, self::PREVIOUS_ATTEMPTS_SCHEMA, self::PREVIOUS_SCHEMA, ...array_values(self::PREVIOUS_MIGRATIONS)])) {
            return;
        }
        foreach (array_reverse(array_keys($this->tables())) as $table) {
            Schema::dropIfExists($table);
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
                $table->json('details')->nullable();
                $table->timestamps();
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
