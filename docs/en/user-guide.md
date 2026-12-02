---
id: user-guide
title: "Manage courses"
sidebar_position: 3
---

# Manage courses

**Overview** shows the number of courses, modules and lessons, the share of published courses and drafts, and the number of courses created today, in the last 7 days and in the last 30 days. Both periods include today.

In **Courses**, search by title or slug, filter by publication status, and switch between table and list views. Click a course row to open its workspace. The only row action is **Edit**, which opens **Course settings**. Creating a course opens its programme.

Enter a title on the **General** tab. A new course gets a slug from its title. You can edit it on the **SEO** tab. Renaming a saved course keeps its current slug.

Use the **UA** and **EN** tabs to edit headings and summaries and to add and reorder header, video, and topic blocks. Certificate settings and notification templates have their own tabs. The editor saves these settings; issuing certificates and sending notifications require separate integrations. Use **Publication** to publish the course.

## Modules and lessons

On **Course programme**, the outline stays on the left and the selected item editor appears on the right. Select a module to edit its title, description, and publication status. The plus button above the outline creates a module. In the module editor, select **Add lecture** or **Module test**.

Select a lecture in the outline to edit its content with the configured Evo rich text editor. New modules and lectures start as drafts. Saving keeps the current item open.

Drag modules by their folder icons and lectures by their document icons, or use Move up/down in the context menu. Order changes are saved immediately. Modules are ordered within the course and lectures within their own module. Each module can have one test, shown after its lectures, with its own question list.

Before moving to another item, settings, or the catalogue, the editor offers to save or discard unsaved changes or cancel navigation. **Course settings** contains course fields, translated content, certificate settings, notifications, and SEO.

## Module test

Select **Test** under a module to open its question list on the right. **Create question** and the pencil action open the question editor in the same area. **Back to test questions** returns to the list.

Enter the question and at least two answer options. Tick **Correct answer** for every correct option. You can add, remove, and move options in the question form. Save the question to apply your changes.

Managers with read-only access can view questions and option counts. The editor and answer key require write access.

## Taking a module test

An Evo web user opens the published module’s test at `/slms/modules/{module}/test`. Select **Start or resume test** to continue an open attempt.

Select one or more options for each question. **Save draft** saves your choices. **Submit test** closes the attempt and shows the score. You can start another attempt once it is complete.

## Course programme editor

The workspace uses the available manager width, with the course outline on the left and the selected item on the right. All modules share the same type. Drag modules by their folder icons and lectures by their document icons, or use Move up/down in the context menu.

A module opens its lecture list with duration and publication status. Module settings contains its title, description and test setting. Lectures have separate video URL, duration, rich description and attachment fields. Enter duration in minutes (`22`, `9.5`) or `min:ss` (`22:00`, `9:30`). Give each attachment a title and select its file using the Evo UI file browser, or enter an HTTP(S) URL. Removing an attachment removes the reference only; the disk file remains. Images and the editable alias are under Additional settings.

Tests open on the first question. Use the question selector, previous/next buttons or All questions table. Save applies to the current item. Navigation from a changed form offers save, discard or stay.

Course settings has six sections: General, Course page, Certificate, Notifications, SEO and Publication. Course page, Notifications and SEO switch between UA/EN inside the section. On narrow screens a navigation button opens the outline.

## Wide workspace sizing

The course outline, editor spacing, icons and width limits of other forms use the shared Evo UI sizing token. At Full HD the outline stays 320 px wide; on wide workspaces it grows to about 427 px. At 4K with OS/browser scaling, the effective iframe width controls sizing. Narrow navigation and the unsaved-form guard keep their existing behavior.

## Course list covers

The table and list views show the main course image from the general settings. In the table, hover over its thumbnail to see a large preview, as in sArticles. The preview disappears when the pointer leaves. Courses without a cover display an icon.

## Compact course outline

Nesting uses indentation without a vertical guide, following Evolution’s native tree.

Modules and tests show their title and count on one row. Lecture duration appears on the right; long lecture titles wrap. A truncated module title is available in its tooltip. The outline and settings menu use compact spacing while retaining their font size.

The tree has no separate reorder arrows or grip. Drag modules by their folder icons and lectures by their document icons. Modules stay within the course, lectures within their module; the test has a fixed position. Open the context menu with a right-click, an icon click, Shift+F10 or the context-menu key. Module actions are settings, add lecture, test (when enabled), and move up/down. Lectures offer edit and move; tests offer edit. Read-only managers can only open items. Arrow keys, Home/End and Escape are supported; closing restores keyboard focus to the tree.

## Optional module test

All modules share the same type. Check Enable test in module settings to add one test. New modules start with it disabled. After saving, an enabled test appears in the outline and context menu. Disabling hides it and blocks learner access while retaining questions, options and attempts; re-enabling restores them.

## Unsaved changes and lecture width

Opening a lecture without editing needs no navigation confirmation. When changes exist, a compact row above the right editor offers save, discard or stay. The lecture form fills the right area at Full HD and 4K; the course outline remains on the left.

The right area starts with the selected item's heading or form. There is no separate breadcrumb row above it; use the course outline to navigate between modules, lectures and tests.

## Inline editing and trainers

Open a module and select a lecture title to expand its headings, main image, video URL, duration and publication fields in the row. A compact image preview sits to the right of the headings, or above them on narrow screens. Select the preview to choose a file or the cross to remove the image from the lecture; the file stays on disk. Saving keeps the row expanded. Full editor opens its description and attachments; quick saves retain hidden fields. Leaving or closing a changed row offers save, discard or cancel.

Add offers a trainer, lecture or test. A module can have any number of trainers, including none. Profiles contain a name, position or caption, photo and description. Select a name to edit; Remove from module requires confirmation and removes only that module-owned profile. User accounts and disk files are unchanged.

Each module supports one optional test. Adding is disabled while it is enabled. Disabling hides the test and blocks learners while retaining questions, options and attempts. Adding it again re-enables the saved test. Missing trainers and tests produce no placeholder blocks.

The module overview uses compact rows across the full available width of the right pane. The lecture number, title with media links, duration, status icon and edit button use aligned columns. The status has a text tooltip. Select the title or edit button to expand the inline form.

The quick and full lecture editors label the main field “Heading”. An optional “Extended heading”, up to 255 characters, follows it. It is stored separately and does not replace the heading in the course outline. Labels remain above their fields.

The text editor selector sits to the right of the “Lecture content” label. Switching initializes the selected editor while retaining the current text. A successful lecture save remembers the choice for that lecture; validation errors leave the saved choice unchanged. If the editor becomes unavailable, the current system editor is used and the selector displays its name. With no available editor, the content remains editable in a plain text area.

Hold the pointer over the image for half a second to open an enlarged preview without changing the form layout. It closes on pointer leave, scrolling, window resizing or Escape. Keyboard focus opens the enlarged preview immediately.
