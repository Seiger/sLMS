---
id: developer-guide
title: "Developer guide"
sidebar_position: 5
---

# Developer guide

`Seiger\sLMS\sLMSServiceProvider` registers the migrations and the manager module. The `slms.module-panel` panel uses Evo UI components. The `slms.courses` preset defines the course table and form.

Package translations live in `lang/<locale>/global.php`. Update these documents alongside feature changes and verify the package on PHP 8.4, 8.5 and 8.6.

## Learner access

The `slms.assessment.entry` route takes the module ID as its `module` parameter. The package checks the Evo web session and requires a published course and module. Bind your own implementation of `Seiger\sLMS\Support\AssessmentAccess` in the container to add access rules. `slms.attempts.pass_percent` accepts an integer from 0 to 100 and applies to new assessment versions.

The course ID, parent context, selection type, record ID, and clean form snapshot use `#[Locked]`. The server checks that modules, lectures, and questions belong to the current course. Read access exposes the outline, question prompts, and option counts. Editing the answer key requires write access.

## Course workspace

`slms.course-workspace` uses `CourseWorkspace`, which extends `EvoUI\Livewire\ModuleTable` and renders standard Evo UI fields beside the course outline. It delegates saves to `CoursesTableData`, `CurriculumTableData`, and `AssessmentTableData`. Answer validation, question revisions, and attempt snapshots continue to use the existing providers and attempt service.


After adding the class to an installation with an authoritative Composer class map, run `composer dump-autoload --classmap-authoritative` from `core`.

## Structured lesson media (0.2.0)

The single migration `2026_11_22_000004_create_s_lms_schema.php` defines the complete schema and upgrades existing installations. Run package migrations after updating Composer. The new migration name ensures installations that already applied its predecessor run this upgrade.

`Module.kind` is `module` or `introduction`; introductions reject new test questions. `Lesson.video_url` is a nullable HTTP(S) URL; `duration_seconds` is a nullable integer number of seconds; `attachments` is a JSON list of `{title, path}`; `details` stores metadata including `image` and `list_image`. The form formats seconds as `min:ss`. `content` remains the HTML description.

`LessonMediaUpgrade` extracts unambiguous standalone video, duration, image and file-list blocks from existing HTML. Mixed or ambiguous blocks remain in the description. The byte-exact original is retained in `details.legacy_content` with SHA-256 in `details.legacy_content_sha256`. The `details.media_version = 1` marker prevents repeated conversion. Existing structured fields take precedence. Row locks protect updates; IDs, ordering, timestamps, questions and attempts are unchanged. Rollback over an older schema retains tables and source backups. The source backup is not sanitized HTML: apply appropriate output handling before displaying it.

`CourseWorkspace` checks course ownership and write permissions. Item, settings-section and language navigation share the dirty-form guard. Attachments extend Evo UI through its supported field `view`, file browser and list methods. Keep project data and legacy ID mappings outside this package.

Run `php tests/structured-media.php` with package dependencies and PDO SQLite. The regression uses only a disposable in-memory database.

```sh
# core/
php artisan migrate --path=vendor/seiger/slms/database/migrations
```

## Wide workspace sizing

The course outline, editor spacing, icons and maximum form width use the shared Evo UI sizing token. At Full HD the outline stays 320 px wide; on wide workspaces it grows to about 427 px. At 4K with OS/browser scaling, the effective iframe width controls sizing. Narrow navigation and the unsaved-form guard keep their existing behavior.

`--evo-ui-desktop-unit` is a shared length token from 1 px to 1.333333 px. Consumers can use `calc(320 * var(--evo-ui-desktop-unit, 1px))` for a 320 px sidebar that grows to about 427 px. Keep breakpoint conditions in CSS pixels; do not use this token in media queries. Do not apply a second zoom/transform to a consuming module.

## Active section

Internal form tabs (`.evo-ui-form-tab.is-active`) use the theme primary accent for their text, icon and underline. Mark the current navigation section with `aria-current="page"`; after navigation, only the selected item should retain that attribute.

## Course list covers

The cover comes from `details.general.image` and is passed as `cover.src` and `cover.alt` to the standard Evo UI `image` cell. Relative paths use the site base URL, including subdirectory installations; HTTP(S) and root-relative paths are preserved. Empty or unsupported paths use the standard placeholder. No module-specific preview JavaScript is required.

## Compact course outline

Icons use Evo UI’s standard `data-evo-dnd-handle`, without `reorder-rail`. The local context menu lives in `views/workspace/outline-menu.blade.php`. Navigation uses `go()` and its existing unsaved-change guard; sorting uses `sortOutline()` and `moveOutline()`. The menu is constrained to the viewport and closes on outside pointer input, scrolling or resize. The server checks write access, course scope and parent module. Checks: `node tests/outline-menu.js` and `php tests/structured-media.php`.
