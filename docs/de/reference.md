---
id: reference
title: "Referenz"
sidebar_position: 6
---

# Referenz

Der Katalog hat drei Ebenen. Ein `Course` (`s_lms_courses`) enthält `Module` (`s_lms_modules`), die `Lesson`-Datensätze (`s_lms_lessons`) enthalten. Position und ID bestimmen die Reihenfolge der Module und Lektionen.

Kurse haben ein bearbeitbares Feld `position` (ab 0). Der Katalog wird nach Position und anschließend nach ID sortiert. Die Reihenfolge lässt sich in den Kurseinstellungen, mit den Pfeilen oder durch Ziehen einer Zeile ändern. Neue Kurse werden standardmäßig angehängt. Das Upgrade vergibt Positionen in ID-Reihenfolge, ohne Inhalte oder Zeitstempel zu ändern; weitere Ausführungen erhalten die gespeicherten Positionen.

Der Titel ist erforderlich. Der Slug ist im gesamten Katalog eindeutig und verwendet lateinische Kleinbuchstaben, Ziffern und Bindestriche zwischen Wörtern. Neue Kurse sind standardmäßig Entwürfe.

Der Editor speichert allgemeine Einstellungen, Zertifikateinstellungen, Inhalte, Benachrichtigungen und SEO in `s_lms_courses.details`. Die Sprachschlüssel lauten `uk` und `en`. `resource_id` bleibt für bestehende Zuordnungen im Schema; das Formular zeigt und ändert es nicht.

Modul-Slugs sind innerhalb eines Kurses eindeutig, Lektions-Slugs innerhalb eines Moduls. Beim Umsortieren bleiben IDs und Zuordnungen erhalten.

Jedes Modul kann einen bearbeitbaren Test `Assessment` (`s_lms_assessments`) haben. Der Test wird beim Speichern der ersten Frage angelegt. Fragen (`AssessmentQuestion`, `s_lms_assessment_questions`) und Antwortoptionen (`AssessmentOption`, `s_lms_assessment_options`) speichern ihre Reihenfolge. Jede Option hat eine Kennzeichnung für die richtige Antwort.

`AssessmentVersion` (`s_lms_assessment_versions`) speichert Fragen, Optionen, Lösungsschlüssel und Bestehensgrenze. `AssessmentAttempt` (`s_lms_assessment_attempts`) enthält den Webnutzer, die gewählten Antworten, die Abgabezeit und das Ergebnis. Für eine Frage gibt es einen Punkt, wenn die Auswahl genau den richtigen Optionen entspricht. Der Prozentwert wird aufgerundet. Standardmäßig liegt die Bestehensgrenze bei 70%.

## Inline-Bearbeitung und Trainer

`s_lms_module_trainers`: `module_id`, `name`, nullable `role`, `description`, `image`, `position`, Zeitstempel. Ein Modul hat 0..N Trainerprofile und 0..1 Test. Das Entfernen eines Trainerprofils löscht keine Dateien oder Benutzer.

## Kursmaterialien

Unter Kurseinstellungen → Kursmaterialien lassen sich gemeinsame Dateien einmal für alle Lektionen hinzufügen. Die geordnete Liste `{title, path}` liegt in `s_lms_courses.details.attachments`. Eigene Dateien einer Lektion bleiben in `s_lms_lessons.attachments`. `$course->materials()` liefert gemeinsame Dateien; `$lesson->materials()` kombiniert beide Listen und entfernt doppelte URLs nach Auflösung gegen die Basis-URL der Website. Kursdateien stehen zuerst. Vorhandene doppelte Anhänge werden nicht automatisch verschoben. Das Entfernen eines Eintrags löscht keine Datei vom Datenträger. Eine neue Migration ist nicht erforderlich.
