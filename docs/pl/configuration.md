---
id: configuration
title: "Konfiguracja"
sidebar_position: 4
---

# Konfiguracja

sLMS korzysta z języka i motywu panelu Evo. Pakiet zawiera tłumaczenia dla `uk`, `en`, `de`, `fr`, `pl` i `ru`.

Grupa ról Pakiety Seiger zawiera `slms` (dostęp do sLMS) i `slms_settings` (konfiguracja sLMS). Administrator zachowuje dostęp; pozostałe role wymagają jawnego nadania uprawnień. Nadal wymagane są `exec_module` i ACL modułu, a zmiany wymagają `save_document`. Karta konfiguracji i jej akcje serwerowe sprawdzają dodatkowo `slms_settings`. Zaktualizowana migracja zbiorcza rejestruje oba prawa i nadaje je wyłącznie roli administratora.

## Publiczne odnośniki kursów

Karta Konfiguracja zawiera wspólne ustawienia odnośników kursów. Wartości domyślne pochodzą z `core/vendor/seiger/slms/config/sLMSSettings.php`. Otwarcie formularza i zapis bez zmian nie tworzą plików. Pierwszy zapis zmienionych ustawień tworzy `core/custom/config/seiger/settings/sLMS.php`; kolejne zapisy aktualizują ten plik. Plik pakietu pozostaje bez zmian. Nieznane klucze konfiguracji są zachowywane, a pamięć podręczna witryny jest odświeżana.

```php
<?php
return [
    'courses' => [
        'base_path' => 'courses',
    ],
];
```

`base_path` jest ścieżką względem katalogu instalacji: `courses`, `/courses/` lub pusty ciąg dla katalogu głównego. Sufiks zawsze pochodzi z `friendly_url_suffix` Evolution. Baza `courses` z `.html` daje `/courses/{slug}.html`. Osobne ustawienia zasobu bazowego i sufiksu zostały usunięte; stare klucze `base_resource_id` i `suffix` w pliku niestandardowym nie wpływają na odnośniki.

Tytuły w tabeli i na liście otwierają `$course->link` w nowej karcie. Nieprawidłowa baza nie tworzy aktywnego linku. Konfiguracja generuje adresy URL; strona musi udostępniać trasę publiczną i szablon kursu. Ta zmiana ich nie tworzy.
