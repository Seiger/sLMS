---
id: user-guide
title: "Kurse verwalten"
sidebar_position: 3
---

# Kurse verwalten

Die **Übersicht** zeigt die Anzahl der Kurse, Module und Lektionen, den Anteil veröffentlichter Kurse und Entwürfe sowie die heute und in den letzten 7 bzw. 30 Tagen erstellten Kurse. Beide Zeiträume schließen den heutigen Tag ein.

Unter **Kurse** können Sie nach Titel oder Slug suchen, nach Veröffentlichungsstatus filtern und zwischen Tabelle und Liste wechseln. Klicken Sie auf eine Kurszeile, um den Arbeitsbereich zu öffnen. Die einzige Zeilenaktion **Bearbeiten** öffnet **Kurseinstellungen**. Nach dem Anlegen öffnet sich das Kursprogramm.

Geben Sie unter **Allgemein** einen Titel ein. Der Slug eines neuen Kurses entsteht aus dem Titel und kann unter **SEO** bearbeitet werden. Eine spätere Titeländerung ändert den Slug nicht.

Unter **UA** und **EN** können Sie Überschriften und Zusammenfassungen bearbeiten sowie Kopfbereiche, Videos und Themen hinzufügen und sortieren. Zertifikateinstellungen und Benachrichtigungsvorlagen haben eigene Registerkarten. Der Editor speichert die Einstellungen; Zertifikatsausgabe und Versand benötigen separate Integrationen. Unter **Veröffentlichung** können Sie den Kurs veröffentlichen.

## Module und Lektionen

Unter **Kursprogramm** bleibt die Struktur links sichtbar und der Editor des ausgewählten Elements erscheint rechts. Wählen Sie ein Modul, um Titel, Beschreibung und Veröffentlichungsstatus zu bearbeiten. Das Plus über der Struktur erstellt ein Modul. Im Moduleditor stehen **Lektion hinzufügen** und **Modultest** zur Verfügung.

Wählen Sie eine Lektion, um ihren Inhalt im konfigurierten Evo-Texteditor zu bearbeiten. Neue Module und Lektionen sind Entwürfe. Nach dem Speichern bleibt das Element geöffnet.

Ziehen Sie Module am Ordnersymbol und Lektionen am Dokumentsymbol oder nutzen Sie Nach oben/unten im Kontextmenü. Die Reihenfolge wird sofort gespeichert. Module bleiben innerhalb des Kurses, Lektionen innerhalb ihres Moduls. Jedes Modul hat einen Test, der nach seinen Lektionen angezeigt wird.

Vor einem Wechsel zu einem anderen Element, den Einstellungen oder der Kursliste können Sie Änderungen speichern, verwerfen oder den Wechsel abbrechen. **Kurseinstellungen** enthält Kursfelder, übersetzte Inhalte, Zertifikat, Benachrichtigungen und SEO.

## Modultest

Wählen Sie **Test** unter dem Modul. Rechts erscheint die Fragenliste. **Frage erstellen** und der Stift öffnen den Frageneditor im selben Bereich. **Zurück zu den Testfragen** öffnet wieder die Liste.

Gib die Frage und mindestens zwei Antwortoptionen ein. Markiere jede richtige Option mit **Richtige Antwort**. Im Formular kannst du Optionen hinzufügen, entfernen und verschieben. Speichere die Frage, um die Änderungen zu übernehmen.

Mit Leserechten sind Fragen und die Anzahl der Optionen sichtbar. Der Editor und die richtigen Antworten erfordern Schreibrechte.

## Einen Modultest absolvieren

Ein Evo-Webnutzer öffnet den Test des veröffentlichten Moduls unter `/slms/modules/{module}/test`. Wählen Sie **Test beginnen oder fortsetzen**, um einen offenen Versuch fortzusetzen.

Wählen Sie pro Frage eine oder mehrere Optionen. **Entwurf speichern** speichert Ihre Auswahl. **Test abgeben** schließt den Versuch ab und zeigt das Ergebnis. Danach können Sie einen neuen Versuch beginnen.

## Kursprogramm bearbeiten

Der Arbeitsbereich nutzt die verfügbare Managerbreite. Links steht die Kursstruktur, rechts das ausgewählte Element. Eine Einführung hat keinen Test; ein Lernmodul hat einen Test. Ziehen Sie Module am Ordnersymbol und Lektionen am Dokumentsymbol oder nutzen Sie Nach oben/unten im Kontextmenü.

Die Modulansicht zeigt Vorlesungen, Dauer und Veröffentlichungsstatus. Moduleinstellungen enthält Titel, Beschreibung und Abschnittstyp. Vorlesungen haben getrennte Felder für Video-URL, Dauer, formatierten Inhalt und Anhänge. Die Dauer akzeptiert Minuten (`22`, `9,5`) oder `Min:Sek` (`22:00`). Anhänge enthalten Titel und Dateipfad aus dem Evo-UI-Dateibrowser oder eine HTTP(S)-URL. Entfernen löscht nur den Verweis, nicht die Datei. Bilder und Alias liegen unter Weitere Einstellungen.

Tests öffnen die erste Frage. Auswahl, Vorherige/Nächste und Alle Fragen ermöglichen die Navigation. Gespeichert wird das aktuelle Element. Bei ungespeicherten Änderungen stehen Speichern, Verwerfen und Bleiben zur Wahl.

Kurseinstellungen enthält Allgemein, Kursseite, Zertifikat, Benachrichtigungen, SEO und Veröffentlichung. Kursseite, Benachrichtigungen und SEO bieten UA/EN innerhalb des Abschnitts. Auf schmalen Bildschirmen öffnet eine Schaltfläche die Navigation.

## Große Arbeitsbereiche

Kursstruktur, Editorabstände, Symbole und maximale Formularbreite verwenden das gemeinsame Evo-UI-Token. Bei Full HD bleibt die Struktur 320 px breit; in großen Arbeitsbereichen wächst sie auf etwa 427 px. Bei 4K mit System-/Browserskalierung entscheidet die effektive iframe-Breite. Schmale Navigation und Schutz ungespeicherter Formulare bleiben erhalten.

## Kursbilder in der Liste

Tabellen- und Listenansicht zeigen das Hauptbild aus den allgemeinen Kurseinstellungen. In der Tabellenansicht erscheint beim Bewegen des Mauszeigers über das Vorschaubild eine große Vorschau wie in sArticles. Sie verschwindet beim Verlassen des Bildes. Ohne Bild erscheint ein Symbol.

## Kompakte Kursstruktur

Die Verschachtelung wird wie im nativen Evolution-Baum durch Einrückung ohne vertikale Linie dargestellt.

Module und Tests zeigen Titel und Anzahl in einer Zeile. Die Lektionsdauer steht rechts; lange Lektionstitel werden umgebrochen. Ein gekürzter Modultitel ist vollständig im Tooltip verfügbar. Kursstruktur und Einstellungsmenü verwenden kompakte Abstände bei gleicher Schriftgröße.

Der Baum hat keine separaten Sortierpfeile oder Ziehgriffe. Module werden am Ordnersymbol, Lektionen am Dokumentsymbol gezogen. Module bleiben im Kurs, Lektionen in ihrem Modul; der Test hat einen festen Platz. Das Kontextmenü öffnet sich per Rechtsklick, Symbolklick, Shift+F10 oder Kontextmenütaste. Module bieten Einstellungen, neue Lektion, Test (außer Einführungen) und Verschieben nach oben/unten. Lektionen bieten Bearbeiten und Verschieben, Tests nur Bearbeiten. Ohne Schreibrechte ist nur Öffnen verfügbar. Pfeiltasten, Home/End und Escape werden unterstützt; danach kehrt der Tastaturfokus zum Baum zurück.
