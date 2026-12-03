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

Die einzige Migration `2026_12_03_000001_create_s_lms_schema.php` erstellt die gesamte Struktur und aktualisiert bestehende Installationen. Nach dem Composer-Update die Paketmigration ausführen. Der neue Name sorgt dafür, dass bereits migrierte Installationen das Upgrade erhalten.

`Module.assessment_enabled` ist ein Boolean mit Standardwert false. Das Upgrade aktiviert Module mit gespeichertem Test, lässt andere deaktiviert und entfernt `kind`. Erneutes Ausführen erhält den gespeicherten Schalter. Deaktivieren löscht keine Testdaten. Frageneditor, CourseWorkspace und AssessmentAccess prüfen die Einstellung für alle Teilnehmeraktionen. `Lesson.video_url`: optionale HTTP(S)-URL; `duration_seconds`: ganze Sekunden; `attachments`: JSON-Liste `{title, path}`; `details`: Metadaten mit `image` und `list_image`. Die Eingabe zeigt `Min:Sek`; `content` bleibt HTML.

`LessonMediaUpgrade` extrahiert eindeutige einzelne Medienblöcke. Gemischte und mehrdeutige Inhalte bleiben erhalten. `details.legacy_content` speichert das Original bytegenau, `legacy_content_sha256` seine Prüfsumme, `media_version = 1` verhindert Wiederholung. Bestehende Medienfelder haben Vorrang. Zeilensperren schützen die Aktualisierung; IDs, Reihenfolge, Zeitstempel, Fragen und Versuche bleiben unverändert. Ein Upgrade-Rollback behält Daten und Sicherungen. Gesichertes HTML vor der Ausgabe angemessen behandeln.

CourseWorkspace prüft Kurszugehörigkeit und Schreibrechte. Abschnitts- und Sprachwechsel nutzen den Schutz vor ungespeicherten Änderungen. Anhänge verwenden die unterstützte Evo-UI-Feldansicht, den Dateibrowser und Listenmethoden. Projektdaten bleiben außerhalb des Pakets.

`php tests/structured-media.php` benötigt Paketabhängigkeiten und PDO SQLite und nutzt nur eine Datenbank im Speicher.

```sh
# core/
php artisan migrate --path=vendor/seiger/slms/database/migrations
```

## Große Arbeitsbereiche

Kursstruktur, Editorabstände, Symbole und Breitenbegrenzungen anderer Formulare verwenden das gemeinsame Evo-UI-Token. Bei Full HD bleibt die Struktur 320 px breit; in großen Arbeitsbereichen wächst sie auf etwa 427 px. Bei 4K mit System-/Browserskalierung entscheidet die effektive iframe-Breite. Schmale Navigation und Schutz ungespeicherter Formulare bleiben erhalten.

`--evo-ui-desktop-unit` ist ein gemeinsames Längen-Token von 1 px bis 1.333333 px. Mit `calc(320 * var(--evo-ui-desktop-unit, 1px))` wächst eine Seitenleiste von 320 auf etwa 427 px. Breakpoints bleiben in CSS-Pixeln; das Token darf nicht in Media Queries verwendet werden. Module benötigen keinen zusätzlichen zoom/transform.

## Aktiver Bereich

Interne Formular-Tabs (`.evo-ui-form-tab.is-active`) verwenden den primären Themenakzent für Text, Symbol und Unterstreichung. Kennzeichnen Sie den aktuellen Navigationsbereich mit `aria-current="page"`; nach dem Wechsel darf nur der ausgewählte Eintrag dieses Attribut behalten.

## Kursbilder in der Liste

Das Bild stammt aus `details.general.image` und wird als `cover.src` und `cover.alt` an die standardmäßige Evo-UI-Zelle `image` übergeben. Relative Pfade verwenden die Basis-URL der Website einschließlich Unterverzeichnissen; HTTP(S)- und wurzelrelative Pfade bleiben erhalten. Leere oder nicht unterstützte Pfade verwenden den Standardplatzhalter. Ein eigenes Vorschau-JavaScript ist nicht erforderlich.

## Kompakte Kursstruktur

Die Symbole nutzen Evo UIs standardmäßiges `data-evo-dnd-handle` ohne `reorder-rail`. Das lokale Kontextmenü liegt in `views/workspace/outline-menu.blade.php`. Navigation läuft über `go()` und den bestehenden Schutz ungespeicherter Änderungen; Sortierung über `sortOutline()` und `moveOutline()`. Das Menü bleibt im sichtbaren Fenster und schließt sich bei Klick außerhalb, Scrollen oder Größenänderung. Der Server prüft Schreibrechte, Kurs und übergeordnetes Modul. Prüfungen: `node tests/outline-menu.js` und `php tests/structured-media.php`.

## Ungespeicherte Änderungen und Lektionsbreite

Das Öffnen einer Lektion ohne Bearbeitung erfordert keine Bestätigung beim Wechsel. Bei Änderungen bietet eine kompakte Zeile über dem rechten Editor Speichern, Verwerfen oder Bleiben an. Das Lektionsformular füllt bei Full HD und 4K den rechten Bereich; die Kursstruktur bleibt links.

Der Adapter behält den ursprünglichen Text und die anfängliche HTML-Serialisierung jeder TinyMCE-Instanz. Automatische Formatierung beim Öffnen zählt nicht als Bearbeitung. `input`, `change`, `Undo`, `Redo` und `SetContent` synchronisieren den aktuellen Inhalt; ein durch TinyMCE `save()` zurückgesetztes `isDirty()` stellt keinen alten Text wieder her. Normale Felder werden bei Eingabe und Änderung ohne Warten auf blur synchronisiert. Prüfungen: `node tests/editor-dirty.js` und `php tests/structured-media.php`; ohne Projektdatenbank.

Der rechte Bereich beginnt mit der Überschrift oder dem Formular des ausgewählten Elements. Darüber steht keine separate Breadcrumb-Zeile; wechseln Sie über die Kursstruktur zwischen Modulen, Lektionen und Tests.

## Inline-Bearbeitung und Trainer

`Module::trainers()` liefert geordnete `ModuleTrainer`-Datensätze. `TrainersTableData` prüft Schreibrechte, Modulzugehörigkeit, Profildaten und sichere Bildpfade. Profile gehören einem Modul; ein globaler Trainerkatalog oder eine Benutzerverknüpfung wird nicht erstellt.

`lesson-inline` nutzt den bestehenden Provider mit vollständigem `modalData` und verkürzter Feldliste. Nur eine aktive Form wird gerendert. `enable-test`, `disable-test` und `remove-trainer` prüfen ungespeicherte Änderungen und Kurszugehörigkeit. Metadaten, Anhänge und Trainer werden nur für das ausgewählte Modul geladen.

Die einzige Migration `2026_12_03_000001_create_s_lms_schema.php` ergänzt bestehende Installationen um Trainer. Paketmigrationen nach dem Deployment ausführen; bei autoritativer Klassenliste zuerst `composer dump-autoload --classmap-authoritative` in `core` ausführen. Vorher ist das Hinzufügen von Trainern gesperrt. Projektdaten werden nicht importiert.

`php tests/structured-media.php` bindet `tests/module-workspace.php` ein und prüft Trainer-CRUD, Kursgrenzen, schnelle Änderungen, Medienerhalt, Versuche, Rechte und echtes Blade-Rendering in temporärem SQLite. JS: `node tests/outline-menu.js` und `node tests/editor-dirty.js`.

Das Layout `module-overview` hat keine Breitenbegrenzung: `width: 100%; max-width: none`. Medienmetadaten stehen in der Titelspalte. Der Publikationsstatus verwendet lokalisierte Attribute `aria-label` und `title`. Titel und Bearbeitungsschaltfläche nutzen den gemeinsamen geschützten Übergang `go()`. Der Schnelleditor nutzt die Zeilenbreite.

Die erweiterte Lektionsüberschrift wird ohne Schemaänderung in `Lesson.details.longtitle` gespeichert. Ein leerer String löscht sie; ältere Aufrufer ohne dieses Feld behalten den gespeicherten Wert. Andere Metadaten bleiben erhalten. Regressionstests stehen in `tests/module-workspace.php`.

Der reaktive Formularzustand aktualisiert `window.documentDirty` und die Klasse `changed` ausschließlich der eigenen, über `evo-tab-page-*` gefundenen Registerkarte. Das funktioniert auch ohne `evo:saved`-Listener. Nach `slms-workspace-saved` wartet der Adapter auf DOM-Updates und entfernt alte Markierungen nur ohne neuere Änderungen oder andere ungespeicherte Formulare im iframe. `evo:saved` bleibt zur Kompatibilität erhalten. Ein fehlender nativer Schließschutz wird ergänzt; Beobachter und eigener Schutz werden beim Verlassen entfernt.

## Auswahl des Lektionseditors

`Lesson.details.content_editor` speichert den Editornamen mit der Lektion, ohne neue Migration. `CourseWorkspace` prüft die verfügbaren Editoren über Evo UI: zuerst die gespeicherte Auswahl, dann den aktuellen Systemeditor, danach den ersten verfügbaren Editor oder `none`. Die Auswahl zeigt den tatsächlich verwendeten Editor. Beim Speichern wird ein nicht mehr verfügbarer Name ersetzt; ältere Clients ohne dieses Feld erhalten den gespeicherten Wert.

Das Feld `content` verwendet den unterstützten eigenen `view` `workspace.rich-editor`. Vor `selectModalEditor()` synchronisiert der Adapter den Text; der Server prüft Schreibrecht, Kurszugehörigkeit und aktives Feld. Eine Revision des Formularschlüssels und `id_suffix` erzwingen den Austausch des Editorbereichs außerhalb von `wire:ignore`. Die alte TinyMCE- oder dTuiEditor-Instanz wird entfernt, die neue erhält den aktuellen Text. Die Auswahl bleibt bis zum erfolgreichen Speichern ungespeichert. Der Adapter liest Inhalt und Ereignisse beider Editoren und hält den Arbeitsbereich für asynchrone Aufrufe nach dem Formularaustausch fest. Prüfungen: `tests/editor-selection.php` über `php tests/structured-media.php` sowie `node tests/editor-dirty.js`.

Für einen Paket-Checkout ohne eigene Abhängigkeiten setzen Sie `SLMS_TEST_AUTOLOAD` auf `core/vendor/autoload.php` der Website und starten `php tests/structured-media.php`. Der Test lädt ausdrücklich die Klassen dieses Checkouts, prüft den Modellpfad und verwendet eine separate SQLite-Datenbank statt der Website-Datenbank.
