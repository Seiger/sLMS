---
id: configuration
title: "Konfiguration"
sidebar_position: 4
---

# Konfiguration

sLMS übernimmt Sprache und Design des Evo-Managers. Übersetzungen gibt es für `uk`, `en`, `de`, `fr`, `pl` und `ru`.

Die Rollengruppe Seiger-Pakete enthält `slms` (Zugriff auf sLMS) und `slms_settings` (sLMS konfigurieren). Administratoren behalten Zugriff; andere Rollen benötigen ausdrückliche Berechtigungen. Zusätzlich gelten `exec_module` und die Modul-ACL; Änderungen benötigen `save_document`. Konfigurationsreiter und Serveraktionen prüfen zusätzlich `slms_settings`. Die aktualisierte gemeinsame Migration registriert beide Rechte und vergibt sie nur an die Administratorrolle.

## Öffentliche Kurslinks

Der Reiter Konfiguration enthält gemeinsame Einstellungen für Kurslinks. Standardwerte werden aus `core/vendor/seiger/slms/config/sLMSSettings.php` gelesen. Das Öffnen und unveränderte Speichern erstellt keine Dateien. Erst geänderte Einstellungen erzeugen `core/custom/config/seiger/settings/sLMS.php`; weitere Änderungen aktualisieren diese Datei. Die Paketdatei bleibt unverändert. Unbekannte Konfigurationsschlüssel bleiben erhalten und der Website-Cache wird aktualisiert.

```php
<?php
return [
    'courses' => [
        'base_path' => 'courses',
    ],
];
```

`base_path` ist relativ zum Installationsverzeichnis: `courses`, `/courses/` oder leer für das Stammverzeichnis. Das Suffix stammt immer aus `friendly_url_suffix` von Evolution. Basis `courses` mit `.html` ergibt `/courses/{slug}.html`. Separate Einstellungen für Basisressource und Suffix entfallen; alte Schlüssel `base_resource_id` und `suffix` in der benutzerdefinierten Datei beeinflussen Links nicht mehr.

Kurstitel in Tabelle und Liste öffnen `$course->link` in einem neuen Tab. Ungültige Basen erzeugen keinen aktiven Link. Die Konfiguration erzeugt URLs; öffentliche Kursroute und Vorlage müssen auf der Website bereitgestellt werden. Diese Änderung erstellt sie nicht.
