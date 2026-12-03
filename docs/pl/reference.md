---
id: reference
title: "Dokumentacja referencyjna"
sidebar_position: 6
---

# Dokumentacja referencyjna

Katalog ma trzy poziomy. `Course` (`s_lms_courses`) zawiera rekordy `Module` (`s_lms_modules`), które zawierają rekordy `Lesson` (`s_lms_lessons`). Moduły i lekcje są porządkowane według pozycji i ID.

Kursy mają edytowalne pole `position` (od 0). Katalog jest sortowany według pozycji, a następnie ID. Kolejność można zmienić w ustawieniach kursu, strzałkami lub przeciągając wiersz. Nowe kursy są domyślnie dodawane na końcu. Migracja przypisuje pozycje według ID bez zmiany treści ani znaczników czasu; kolejne uruchomienia zachowują zapisane pozycje.

Tytuł jest wymagany. Slug jest unikalny wśród kursów i składa się z małych liter łacińskich, cyfr i łączników między słowami. Nowy kurs jest domyślnie szkicem.

Edytor zapisuje ustawienia ogólne i certyfikatu, treści, powiadomienia i SEO w `s_lms_courses.details`. Klucze języków to `uk` i `en`. Kolumna `resource_id` zachowuje istniejące powiązania. Formularz jej nie pokazuje ani nie zmienia.

Slug modułu jest unikalny w obrębie kursu, a slug lekcji w obrębie modułu. Zmiana kolejności zachowuje identyfikatory i powiązania pozycji.

Każdy moduł może mieć jeden edytowalny test `Assessment` (`s_lms_assessments`). Zapis pierwszego pytania tworzy test. Pytania (`AssessmentQuestion`, `s_lms_assessment_questions`) i warianty (`AssessmentOption`, `s_lms_assessment_options`) zachowują kolejność. Poprawność jest zapisywana osobno dla każdego wariantu.

`AssessmentVersion` (`s_lms_assessment_versions`) przechowuje pytania, warianty, klucz i próg zaliczenia. `AssessmentAttempt` (`s_lms_assessment_attempts`) zapisuje użytkownika webowego, wybrane odpowiedzi, czas przesłania i wynik. Za pytanie przyznawany jest punkt, jeśli wybrane odpowiedzi dokładnie odpowiadają zestawowi poprawnych. Procent zaokrągla się w górę. Domyślny próg zaliczenia to 70%.

## Edycja w liście i trenerzy

`s_lms_module_trainers`: `module_id`, `name`, opcjonalne `role`, `description`, `image`, `position`, znaczniki czasu. Moduł ma 0..N profili trenerów i 0..1 test. Usunięcie profilu nie usuwa plików ani użytkowników.

## Materiały kursu

W Ustawieniach kursu → Materiały kursu można dodać wspólne pliki raz dla wszystkich lekcji. Uporządkowana lista `{title, path}` jest zapisywana w `s_lms_courses.details.attachments`. Własne pliki lekcji pozostają w `s_lms_lessons.attachments`. `$course->materials()` zwraca wspólne pliki; `$lesson->materials()` łączy obie listy i usuwa powtórzone adresy URL po uwzględnieniu bazowego adresu witryny. Pliki kursu są pierwsze. Istniejące załączniki nie są automatycznie przenoszone. Usunięcie pozycji nie usuwa pliku z dysku. Nowa migracja nie jest potrzebna.
