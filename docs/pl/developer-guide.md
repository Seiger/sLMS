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

Jedyna migracja `2026_12_03_000001_create_s_lms_schema.php` tworzy pełny schemat i aktualizuje istniejące instalacje. Uruchom migracje pakietu po aktualizacji Composer. Nowa nazwa zapewnia wykonanie aktualizacji po wcześniejszej migracji.

`Module.assessment_enabled` jest wartością boolean, domyślnie false. Aktualizacja włącza moduły z zapisanym testem, pozostałe pozostawia wyłączone i usuwa `kind`. Ponowne wykonanie zachowuje zapisany przełącznik. Wyłączenie nie usuwa danych testu. Edytor pytań, CourseWorkspace i AssessmentAccess sprawdzają ustawienie dla wszystkich działań ucznia. `Lesson.video_url`: opcjonalny adres HTTP(S); `duration_seconds`: całkowite sekundy; `attachments`: lista JSON `{title, path}`; `details`: metadane, w tym `image` i `list_image`. Formularz pokazuje `min:ss`; `content` pozostaje opisem HTML.

`LessonMediaUpgrade` wydziela jednoznaczne osobne bloki multimediów. Treść mieszana pozostaje. `details.legacy_content` zachowuje dokładne bajty oryginału, `legacy_content_sha256` sumę, a `media_version = 1` zapobiega powtórzeniu. Istniejące pola mają pierwszeństwo. Blokady wierszy chronią aktualizację; ID, kolejność, daty, pytania i próby nie zmieniają się. Cofnięcie aktualizacji zachowuje tabele i kopie. Oryginalny HTML wymaga właściwej obsługi przed wyświetleniem.

CourseWorkspace kontroluje przynależność i uprawnienia. Sekcje i języki korzystają z ochrony niezapisanych zmian. Załączniki używają obsługiwanego widoku pola, przeglądarki plików i metod list Evo UI. Dane projektu pozostają poza pakietem.

`php tests/structured-media.php` wymaga zależności i PDO SQLite; korzysta tylko z tymczasowej bazy w pamięci.

```sh
# core/
php artisan migrate --path=vendor/seiger/slms/database/migrations
```

## Rozmiary szerokiego obszaru roboczego

Struktura kursu, odstępy edytora, ikony i ograniczenia szerokości innych formularzy używają wspólnego tokenu Evo UI. W Full HD struktura ma 320 px szerokości; w szerokim obszarze rośnie do około 427 px. Przy 4K ze skalowaniem systemu/przeglądarki rozmiar zależy od efektywnej szerokości iframe. Wąska nawigacja i ochrona niezapisanych formularzy działają jak wcześniej.

`--evo-ui-desktop-unit` jest wspólnym tokenem długości od 1 px do 1.333333 px. `calc(320 * var(--evo-ui-desktop-unit, 1px))` powiększa panel boczny z 320 do około 427 px. Progi media queries pozostają w pikselach CSS; nie używaj w nich tego tokenu. Moduł nie powinien dodawać kolejnego zoom/transform.

## Aktywna sekcja

Wewnętrzne karty formularza (`.evo-ui-form-tab.is-active`) używają głównego akcentu motywu dla tekstu, ikony i podkreślenia. Oznacz bieżącą sekcję nawigacji atrybutem `aria-current="page"`; po przejściu powinien go zachować tylko wybrany element.

## Okładki na liście kursów

Obraz pochodzi z `details.general.image` i trafia jako `cover.src` oraz `cover.alt` do standardowej komórki Evo UI `image`. Ścieżki względne używają bazowego URL witryny, także przy instalacji w podkatalogu; adresy HTTP(S) i ścieżki od katalogu głównego pozostają bez zmian. Puste lub nieobsługiwane ścieżki używają standardowego symbolu zastępczego. Moduł nie wymaga własnego JavaScriptu podglądu.

## Zwarta struktura kursu

Ikony korzystają ze standardowego `data-evo-dnd-handle` Evo UI bez `reorder-rail`. Lokalne menu znajduje się w `views/workspace/outline-menu.blade.php`. Nawigacja używa `go()` i ochrony niezapisanych zmian; sortowanie używa `sortOutline()` i `moveOutline()`. Menu mieści się w oknie i zamyka po kliknięciu poza nim, przewinięciu lub zmianie rozmiaru. Serwer sprawdza uprawnienia, kurs i moduł nadrzędny. Kontrole: `node tests/outline-menu.js` oraz `php tests/structured-media.php`.

## Niezapisane zmiany i szerokość lekcji

Otwarcie lekcji bez edycji nie wymaga potwierdzenia przy przejściu. Po zmianach zwarty wiersz nad prawym edytorem oferuje zapisanie, odrzucenie lub pozostanie. Formularz lekcji zajmuje całą prawą część w Full HD i 4K; struktura kursu pozostaje po lewej.

Adapter zachowuje pierwotny tekst i początkową serializację HTML każdej instancji TinyMCE. Automatyczne formatowanie przy otwarciu nie jest edycją. Zdarzenia `input`, `change`, `Undo`, `Redo` i `SetContent` synchronizują treść; reset `isDirty()` przez TinyMCE `save()` nie przywraca starego tekstu. Zwykłe pola synchronizują się przy wprowadzaniu wartości bez czekania na blur. Testy: `node tests/editor-dirty.js` i `php tests/structured-media.php`, bez bazy projektu.

Prawy obszar zaczyna się od nagłówka lub formularza wybranego elementu. Nie ma nad nim osobnego wiersza ścieżki nawigacji; między modułami, lekcjami i testami przechodź przez strukturę kursu.

## Edycja w liście i trenerzy

`Module::trainers()` zwraca uporządkowane rekordy `ModuleTrainer`. `TrainersTableData` sprawdza prawa, moduł nadrzędny, pola i bezpieczne ścieżki zdjęć. Profile należą do modułu; globalny katalog i powiązanie z kontami menedżera nie są tworzone.

`lesson-inline` używa istniejącego dostawcy z pełnym `modalData` i skróconą listą pól. Renderowany jest tylko jeden aktywny formularz. `enable-test`, `disable-test` i `remove-trainer` przechodzą przez ochronę zmian i sprawdzenie kursu. Metadane lekcji, załączniki i trenerzy są ładowani tylko dla wybranego modułu.

Jedyna migracja `2026_12_03_000001_create_s_lms_schema.php` dodaje trenerów do istniejących instalacji. Po wdrożeniu uruchom migracje pakietu; przy autorytatywnej mapie klas najpierw wykonaj `composer dump-autoload --classmap-authoritative` w `core`. Wcześniej dodawanie trenerów jest niedostępne. Dane projektu nie są importowane.

`php tests/structured-media.php` włącza `tests/module-workspace.php` i sprawdza CRUD, izolację kursów, szybki zapis, zachowanie mediów i podejść, prawa i rzeczywisty render Blade w tymczasowym SQLite. JS: `node tests/outline-menu.js` oraz `node tests/editor-dirty.js`.

Układ `module-overview` nie ogranicza szerokości: `width: 100%; max-width: none`. Metadane multimediów znajdują się w kolumnie tytułu. Stan publikacji ma przetłumaczone atrybuty `aria-label` i `title`. Przyciski tytułu i edycji używają wspólnego, chronionego przejścia `go()`. Szybki edytor zajmuje szerokość wiersza.

Rozszerzony nagłówek lekcji jest zapisany w `Lesson.details.longtitle`, bez zmiany schematu bazy. Pusty ciąg usuwa wartość; pominięcie pola przez starszego klienta zachowuje zapisany nagłówek. Pozostałe metadane pozostają bez zmian. Testy są w `tests/module-workspace.php`.

Reaktywny stan formularza aktualizuje `window.documentDirty` i klasę `changed` wyłącznie własnej karty, znalezionej przez kontener iframe `evo-tab-page-*`. Działa to również bez obsługi `evo:saved`. Po `slms-workspace-saved` adapter czeka na aktualizację DOM i usuwa stare znaczniki tylko wtedy, gdy nie ma nowszych zmian ani innych niezapisanych formularzy w iframe. Zdarzenie `evo:saved` pozostaje dla zgodności. Brakująca ochrona zamknięcia jest dodawana; obserwator i własna ochrona są usuwane przy opuszczaniu obszaru roboczego.

## Wybór edytora lekcji

`Lesson.details.content_editor` zapisuje nazwę edytora razem z lekcją, bez nowej migracji. `CourseWorkspace` sprawdza dostępność przez Evo UI: zapisany wybór, aktualny edytor systemowy, następnie pierwszy dostępny edytor lub `none`. Lista pokazuje faktycznie używany wariant. Zapis zastępuje niedostępną nazwę; starsze klienty bez tego pola zachowują zapisaną wartość.

Pole `content` używa obsługiwanego własnego widoku `workspace.rich-editor`. Przed `selectModalEditor()` adapter synchronizuje treść; serwer sprawdza prawo zapisu, kurs i aktywne pole. Rewizja klucza formularza i `id_suffix` wymuszają wymianę edytora poza `wire:ignore`. Poprzednia instancja TinyMCE lub dTuiEditor jest usuwana, a nowa otrzymuje bieżący tekst. Wybór pozostaje niezapisany do udanego zapisu lekcji. Adapter odczytuje treść i zdarzenia obu edytorów oraz zachowuje korzeń obszaru roboczego dla asynchronicznych wywołań po wymianie formularza. Kontrole: `tests/editor-selection.php` przez `php tests/structured-media.php` oraz `node tests/editor-dirty.js`.

Aby sprawdzić repozytorium pakietu bez własnych zależności, ustaw `SLMS_TEST_AUTOLOAD` na plik `core/vendor/autoload.php` witryny i uruchom `php tests/structured-media.php`. Test jawnie ładuje klasy badanego repozytorium, sprawdza ścieżkę modelu i używa osobnej bazy SQLite zamiast bazy witryny.
