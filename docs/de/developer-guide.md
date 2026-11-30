---
id: developer-guide
title: "Entwicklerleitfaden"
sidebar_position: 5
---

# Entwicklerleitfaden

`Seiger\sLMS\sLMSServiceProvider` registriert Migrationen und Manager-Modul. Das Panel `slms.module-panel` nutzt Evo-UI-Komponenten. Das Preset `slms.courses` definiert Kurstabelle und Formular.

Die Paketübersetzungen liegen in `lang/<locale>/global.php`. Pflegen Sie diese Seiten mit den Funktionen und prüfen Sie das Paket mit PHP 8.4, 8.5 und 8.6.

## Zugriff für Lernende

Die Route `slms.assessment.entry` erwartet die Modul-ID im Parameter `module`. Das Paket prüft die Evo-Websitzung und setzt einen veröffentlichten Kurs und ein veröffentlichtes Modul voraus. Für zusätzliche Zugriffsregeln binden Sie Ihre Implementierung von `Seiger\sLMS\Support\AssessmentAccess` im Container. `slms.attempts.pass_percent` erwartet eine Ganzzahl zwischen 0 und 100 und gilt für neue Testversionen.

Kurs-ID, Elternkontext, Auswahltyp, Datensatz-ID und sauberer Formularzustand sind mit `#[Locked]` geschützt. Der Server prüft die Zugehörigkeit zum Kurs. Leseberechtigte sehen die Struktur, Fragen und Antwortanzahl. Der Lösungsschlüssel erfordert Schreibrechte.

## Kursarbeitsbereich

`slms.course-workspace` verwendet `CourseWorkspace`, eine Erweiterung von `EvoUI\Livewire\ModuleTable`. Die Komponente zeigt Evo-UI-Felder neben der Kursstruktur und delegiert das Speichern an `CoursesTableData`, `CurriculumTableData` und `AssessmentTableData`. Antwortprüfung, Fragenrevisionen und Versuchsschnappschüsse verwenden weiterhin die bestehenden Dienste.


Bei einer autoritativen Composer-Klassenkarte führen Sie nach dem Hinzufügen der Klasse `composer dump-autoload --classmap-authoritative` im Verzeichnis `core` aus.

## Strukturierte Medien (0.2.0)

Die einzige Migration `2026_11_22_000004_create_s_lms_schema.php` erstellt die gesamte Struktur und aktualisiert bestehende Installationen. Nach dem Composer-Update die Paketmigration ausführen. Der neue Name sorgt dafür, dass bereits migrierte Installationen das Upgrade erhalten.

`Module.kind`: `module` oder `introduction` (ohne neue Testfragen). `Lesson.video_url`: optionale HTTP(S)-URL; `duration_seconds`: ganze Sekunden; `attachments`: JSON-Liste `{title, path}`; `details`: Metadaten mit `image` und `list_image`. Die Eingabe zeigt `Min:Sek`; `content` bleibt HTML.

`LessonMediaUpgrade` extrahiert eindeutige einzelne Medienblöcke. Gemischte und mehrdeutige Inhalte bleiben erhalten. `details.legacy_content` speichert das Original bytegenau, `legacy_content_sha256` seine Prüfsumme, `media_version = 1` verhindert Wiederholung. Bestehende Medienfelder haben Vorrang. Zeilensperren schützen die Aktualisierung; IDs, Reihenfolge, Zeitstempel, Fragen und Versuche bleiben unverändert. Ein Upgrade-Rollback behält Daten und Sicherungen. Gesichertes HTML vor der Ausgabe angemessen behandeln.

CourseWorkspace prüft Kurszugehörigkeit und Schreibrechte. Abschnitts- und Sprachwechsel nutzen den Schutz vor ungespeicherten Änderungen. Anhänge verwenden die unterstützte Evo-UI-Feldansicht, den Dateibrowser und Listenmethoden. Projektdaten bleiben außerhalb des Pakets.

`php tests/structured-media.php` benötigt Paketabhängigkeiten und PDO SQLite und nutzt nur eine Datenbank im Speicher.

```sh
# core/
php artisan migrate --path=vendor/seiger/slms/database/migrations
```

## Große Arbeitsbereiche

Kursstruktur, Editorabstände, Symbole und maximale Formularbreite verwenden das gemeinsame Evo-UI-Token. Bei Full HD bleibt die Struktur 320 px breit; in großen Arbeitsbereichen wächst sie auf etwa 427 px. Bei 4K mit System-/Browserskalierung entscheidet die effektive iframe-Breite. Schmale Navigation und Schutz ungespeicherter Formulare bleiben erhalten.

`--evo-ui-desktop-unit` ist ein gemeinsames Längen-Token von 1 px bis 1.333333 px. Mit `calc(320 * var(--evo-ui-desktop-unit, 1px))` wächst eine Seitenleiste von 320 auf etwa 427 px. Breakpoints bleiben in CSS-Pixeln; das Token darf nicht in Media Queries verwendet werden. Module benötigen keinen zusätzlichen zoom/transform.

## Aktiver Bereich

Interne Formular-Tabs (`.evo-ui-form-tab.is-active`) verwenden den primären Themenakzent für Text, Symbol und Unterstreichung. Kennzeichnen Sie den aktuellen Navigationsbereich mit `aria-current="page"`; nach dem Wechsel darf nur der ausgewählte Eintrag dieses Attribut behalten.

## Kursbilder in der Liste

Das Bild stammt aus `details.general.image` und wird als `cover.src` und `cover.alt` an die standardmäßige Evo-UI-Zelle `image` übergeben. Relative Pfade verwenden die Basis-URL der Website einschließlich Unterverzeichnissen; HTTP(S)- und wurzelrelative Pfade bleiben erhalten. Leere oder nicht unterstützte Pfade verwenden den Standardplatzhalter. Ein eigenes Vorschau-JavaScript ist nicht erforderlich.

## Kompakte Kursstruktur

Die Symbole nutzen Evo UIs standardmäßiges `data-evo-dnd-handle` ohne `reorder-rail`. Das lokale Kontextmenü liegt in `views/workspace/outline-menu.blade.php`. Navigation läuft über `go()` und den bestehenden Schutz ungespeicherter Änderungen; Sortierung über `sortOutline()` und `moveOutline()`. Das Menü bleibt im sichtbaren Fenster und schließt sich bei Klick außerhalb, Scrollen oder Größenänderung. Der Server prüft Schreibrechte, Kurs und übergeordnetes Modul. Prüfungen: `node tests/outline-menu.js` und `php tests/structured-media.php`.
