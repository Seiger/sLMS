---
id: developer-guide
title: "Przewodnik dla programistów"
sidebar_position: 5
---

# Przewodnik dla programistów

`Seiger\sLMS\sLMSServiceProvider` rejestruje migracje i moduł panelu. Panel `slms.module-panel` używa komponentów Evo UI. Preset `slms.courses` definiuje tabelę i formularz kursów.

Tłumaczenia pakietu znajdują się w `lang/<locale>/global.php`. Aktualizuj dokumentację razem z kodem i sprawdzaj pakiet na PHP 8.4, 8.5 i 8.6.

## Dostęp uczestników

Trasa `slms.assessment.entry` przyjmuje ID modułu w parametrze `module`. Pakiet sprawdza sesję webową Evo oraz publikację kursu i modułu. Aby dodać reguły dostępu, powiąż w kontenerze własną implementację `Seiger\sLMS\Support\AssessmentAccess`. `slms.attempts.pass_percent` przyjmuje liczbę całkowitą od 0 do 100 i dotyczy nowych wersji testu.

## Obszar roboczy kursu

`slms.course-workspace` używa `CourseWorkspace`, który rozszerza `EvoUI\Livewire\ModuleTable`. Pola Evo UI są wyświetlane obok struktury kursu. Zapis obsługują `CoursesTableData`, `CurriculumTableData` i `AssessmentTableData`. Walidacja odpowiedzi, rewizje pytań i migawki prób korzystają z dotychczasowych usług.

ID kursu, kontekst rodzica, typ wyboru, ID elementu i początkowy stan formularza są chronione przez `#[Locked]`. Serwer sprawdza przynależność do kursu. Odczyt pozwala widzieć strukturę, pytania i liczbę odpowiedzi. Klucz odpowiedzi wymaga prawa zapisu.

Przy autorytatywnej mapie klas Composer po dodaniu klasy uruchom `composer dump-autoload --classmap-authoritative` w katalogu `core`.

## Ustrukturyzowane multimedia (0.2.0)

Jedyna migracja `2026_11_22_000004_create_s_lms_schema.php` tworzy pełny schemat i aktualizuje istniejące instalacje. Uruchom migracje pakietu po aktualizacji Composer. Nowa nazwa zapewnia wykonanie aktualizacji po wcześniejszej migracji.

`Module.kind`: `module` lub `introduction` (bez nowych pytań). `Lesson.video_url`: opcjonalny adres HTTP(S); `duration_seconds`: całkowite sekundy; `attachments`: lista JSON `{title, path}`; `details`: metadane, w tym `image` i `list_image`. Formularz pokazuje `min:ss`; `content` pozostaje opisem HTML.

`LessonMediaUpgrade` wydziela jednoznaczne osobne bloki multimediów. Treść mieszana pozostaje. `details.legacy_content` zachowuje dokładne bajty oryginału, `legacy_content_sha256` sumę, a `media_version = 1` zapobiega powtórzeniu. Istniejące pola mają pierwszeństwo. Blokady wierszy chronią aktualizację; ID, kolejność, daty, pytania i próby nie zmieniają się. Cofnięcie aktualizacji zachowuje tabele i kopie. Oryginalny HTML wymaga właściwej obsługi przed wyświetleniem.

CourseWorkspace kontroluje przynależność i uprawnienia. Sekcje i języki korzystają z ochrony niezapisanych zmian. Załączniki używają obsługiwanego widoku pola, przeglądarki plików i metod list Evo UI. Dane projektu pozostają poza pakietem.

`php tests/structured-media.php` wymaga zależności i PDO SQLite; korzysta tylko z tymczasowej bazy w pamięci.

```sh
# core/
php artisan migrate --path=vendor/seiger/slms/database/migrations
```

## Rozmiary szerokiego obszaru roboczego

Struktura kursu, odstępy edytora, ikony i maksymalna szerokość formularza używają wspólnego tokenu Evo UI. W Full HD struktura ma 320 px szerokości; w szerokim obszarze rośnie do około 427 px. Przy 4K ze skalowaniem systemu/przeglądarki rozmiar zależy od efektywnej szerokości iframe. Wąska nawigacja i ochrona niezapisanych formularzy działają jak wcześniej.

`--evo-ui-desktop-unit` jest wspólnym tokenem długości od 1 px do 1.333333 px. `calc(320 * var(--evo-ui-desktop-unit, 1px))` powiększa panel boczny z 320 do około 427 px. Progi media queries pozostają w pikselach CSS; nie używaj w nich tego tokenu. Moduł nie powinien dodawać kolejnego zoom/transform.

## Aktywna sekcja

Wewnętrzne karty formularza (`.evo-ui-form-tab.is-active`) używają głównego akcentu motywu dla tekstu, ikony i podkreślenia. Oznacz bieżącą sekcję nawigacji atrybutem `aria-current="page"`; po przejściu powinien go zachować tylko wybrany element.

## Okładki na liście kursów

Obraz pochodzi z `details.general.image` i trafia jako `cover.src` oraz `cover.alt` do standardowej komórki Evo UI `image`. Ścieżki względne używają bazowego URL witryny, także przy instalacji w podkatalogu; adresy HTTP(S) i ścieżki od katalogu głównego pozostają bez zmian. Puste lub nieobsługiwane ścieżki używają standardowego symbolu zastępczego. Moduł nie wymaga własnego JavaScriptu podglądu.

## Zwarta struktura kursu

Ikony korzystają ze standardowego `data-evo-dnd-handle` Evo UI bez `reorder-rail`. Lokalne menu znajduje się w `views/workspace/outline-menu.blade.php`. Nawigacja używa `go()` i ochrony niezapisanych zmian; sortowanie używa `sortOutline()` i `moveOutline()`. Menu mieści się w oknie i zamyka po kliknięciu poza nim, przewinięciu lub zmianie rozmiaru. Serwer sprawdza uprawnienia, kurs i moduł nadrzędny. Kontrole: `node tests/outline-menu.js` oraz `php tests/structured-media.php`.
