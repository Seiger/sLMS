---
id: reference
title: "Reference"
sidebar_position: 6
---

# Reference

The catalogue has three levels. `Course` (`s_lms_courses`) contains `Module` records (`s_lms_modules`), which contain `Lesson` records (`s_lms_lessons`). Modules and lessons are ordered by position and ID.

Courses have an editable `position` (0 or greater). The catalogue sorts by position and then ID. Use the Order field in course settings, arrow controls or drag a row to change it. New courses append by default. The upgrade assigns consecutive positions in ID order without changing course content or timestamps; subsequent runs preserve saved positions.

A course title is required. The slug is unique across courses and uses lowercase Latin letters, digits, and hyphens between words. A new course starts as a draft.

The editor saves general settings, certificate settings, content, notifications, and SEO in `s_lms_courses.details`. The locale keys are `uk` and `en`. The `resource_id` column remains in the schema for existing associations. The form neither shows nor changes it.

Module slugs are unique within a course, and lesson slugs are unique within a module. Reordering preserves record IDs and parent relationships.

Each module can have one editable `Assessment` (`s_lms_assessments`). Saving the first question creates the assessment. Questions (`AssessmentQuestion`, `s_lms_assessment_questions`) and options (`AssessmentOption`, `s_lms_assessment_options`) store their order. Correctness is set on each option.

`AssessmentVersion` (`s_lms_assessment_versions`) captures questions, options, the answer key, and the passing threshold. `AssessmentAttempt` (`s_lms_assessment_attempts`) stores the web user, selected answers, submission time, and score. A question earns one point when the selected set exactly matches the correct options. The percentage rounds up. The default passing score is 70%.

## Inline editing and trainers

`s_lms_module_trainers`: `module_id`, `name`, nullable `role`, `description`, `image`, `position`, timestamps. A module has 0..N trainer profiles and 0..1 test. Removing a trainer profile deletes no files or users.

## Course materials

In Course settings → Course materials, add shared files once for every lecture. They are stored as an ordered `{title, path}` list in `s_lms_courses.details.attachments`. A lecture retains its own files in `s_lms_lessons.attachments`. `$course->materials()` returns shared files; `$lesson->materials()` combines shared and lecture files, deduplicating URLs resolved against the site base URL. Shared files come first. Existing duplicate lecture attachments are not moved automatically. Removing a list entry does not delete its file from disk. This feature needs no new migration.
