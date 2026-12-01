---
id: user-guide
title: "Zarządzanie kursami"
sidebar_position: 3
---

# Zarządzanie kursami

**Przegląd** pokazuje liczbę kursów, modułów i lekcji, udział kursów opublikowanych i szkiców oraz liczbę kursów utworzonych dziś, w ciągu ostatnich 7 i 30 dni. Oba okresy obejmują dzisiejszy dzień.

W zakładce **Kursy** wyszukuj według tytułu lub slugu, filtruj publikację i wybieraj widok tabeli lub listy. Kliknij wiersz kursu, aby otworzyć obszar roboczy. Jedyna akcja wiersza, **Edytuj**, otwiera **Ustawienia kursu**. Utworzenie kursu otwiera jego program.

Podaj tytuł w zakładce **Ogólne**. Slug nowego kursu powstaje z tytułu i można go edytować w zakładce **SEO**. Zmiana tytułu zapisanego kursu nie zmienia slugu.

W zakładkach **UA** i **EN** edytuj nagłówki i streszczenia oraz dodawaj i porządkuj bloki wprowadzające, filmy i tematy. Ustawienia certyfikatu i szablony powiadomień mają własne zakładki. Edytor je zapisuje; wystawianie certyfikatów i wysyłanie powiadomień wymagają osobnych integracji. Kurs możesz opublikować w zakładce **Publikacja**.

## Moduły i lekcje

W zakładce **Program kursu** struktura jest po lewej, a edytor wybranego elementu po prawej. Wybierz moduł, aby zmienić tytuł, opis i publikację. Plus nad strukturą tworzy moduł. W edytorze modułu wybierz **Dodaj lekcję** lub **Test modułu**.

Wybierz lekcję, aby edytować jej treść w skonfigurowanym edytorze Evo. Nowe moduły i lekcje są szkicami. Zapis pozostawia bieżący element otwarty.

Przeciągaj moduły za ikonę folderu, a lekcje za ikonę dokumentu lub użyj przesunięcia wyżej/niżej w menu kontekstowym. Kolejność zapisuje się od razu. Moduły pozostają w kursie, a lekcje we własnym module. Każdy moduł ma jeden test, wyświetlany po lekcjach.

Przed zmianą elementu, otwarciem ustawień lub listy kursów możesz zapisać albo odrzucić zmiany, lub anulować przejście. **Ustawienia kursu** zawierają pola kursu, tłumaczenia, certyfikat, powiadomienia i SEO.

## Test modułu

Wybierz **Test** pod modułem. Po prawej otworzy się lista pytań. **Utwórz pytanie** i ołówek otwierają edytor w tym samym miejscu. **Wróć do pytań testu** otwiera listę.

Wpisz pytanie i dodaj co najmniej dwa warianty odpowiedzi. Zaznacz **Poprawna odpowiedź** przy każdej prawidłowej pozycji. W formularzu możesz dodawać, usuwać i przesuwać warianty. Zapisz pytanie, aby zastosować zmiany.

Użytkownicy z dostępem tylko do odczytu widzą pytania i liczbę wariantów. Edycja i klucz odpowiedzi wymagają uprawnień do zapisu.

## Rozwiązywanie testu modułu

Użytkownik webowy Evo otwiera test opublikowanego modułu pod adresem `/slms/modules/{module}/test`. Wybierz **Rozpocznij lub wznów test**, aby kontynuować otwartą próbę.

Zaznacz jedną lub kilka odpowiedzi na każde pytanie. **Zapisz szkic** zachowuje wybór. **Zakończ test** zamyka próbę i pokazuje wynik. Następnie możesz rozpocząć kolejną próbę.

## Edytor programu kursu

Obszar roboczy wykorzystuje dostępną szerokość menedżera. Po lewej jest struktura kursu, po prawej wybrany element. Wprowadzenie nie ma testu; moduł szkoleniowy ma jeden test. Przeciągaj moduły za ikonę folderu, a lekcje za ikonę dokumentu lub użyj przesunięcia wyżej/niżej w menu kontekstowym.

Widok modułu pokazuje lekcje, czas i stan publikacji. Ustawienia modułu zawierają tytuł, opis i typ sekcji. Lekcja ma osobne pola filmu, czasu, formatowanej treści i załączników. Czas można podać w minutach (`22`, `9,5`) lub jako `min:ss` (`22:00`). Załącznik zawiera nazwę i plik wybrany w przeglądarce Evo UI lub adres HTTP(S). Usunięcie załącznika usuwa odwołanie, a nie plik. Obrazy i alias są w Dodatkowych ustawieniach.

Test otwiera pierwsze pytanie. Nawigację zapewniają lista wyboru, przyciski poprzednie/następne oraz Wszystkie pytania. Zapis dotyczy bieżącego elementu. Przy niezapisanych zmianach dostępne są zapisanie, odrzucenie lub pozostanie.

Ustawienia kursu obejmują Ogólne, Stronę kursu, Certyfikat, Powiadomienia, SEO i Publikację. Strona, Powiadomienia i SEO mają przełącznik UA/EN wewnątrz sekcji. Na wąskim ekranie przycisk otwiera nawigację.

## Rozmiary szerokiego obszaru roboczego

Struktura kursu, odstępy edytora, ikony i maksymalna szerokość formularza używają wspólnego tokenu Evo UI. W Full HD struktura ma 320 px szerokości; w szerokim obszarze rośnie do około 427 px. Przy 4K ze skalowaniem systemu/przeglądarki rozmiar zależy od efektywnej szerokości iframe. Wąska nawigacja i ochrona niezapisanych formularzy działają jak wcześniej.

## Okładki na liście kursów

Widoki tabeli i listy pokazują główny obraz z ogólnych ustawień kursu. W tabeli najedź na miniaturę, aby zobaczyć duży podgląd, jak w sArticles. Podgląd znika po odsunięciu wskaźnika. Kurs bez obrazu pokazuje ikonę.

## Zwarta struktura kursu

Zagnieżdżenie jest oznaczone wcięciem bez pionowej linii, zgodnie z natywnym drzewem Evolution.

Moduły i testy pokazują tytuł oraz licznik w jednym wierszu. Czas lekcji znajduje się po prawej, a długie tytuły lekcji są zawijane. Pełny skrócony tytuł modułu jest dostępny w podpowiedzi. Struktura i menu ustawień mają mniejsze odstępy przy zachowaniu rozmiaru czcionki.

Drzewo nie ma osobnych strzałek ani uchwytu sortowania. Przeciągaj moduły za ikonę folderu, a lekcje za ikonę dokumentu. Moduły pozostają w kursie, lekcje w swoim module; test ma stałe miejsce. Menu kontekstowe otwiera się prawym przyciskiem, kliknięciem ikony, Shift+F10 lub klawiszem menu kontekstowego. Dla modułu: ustawienia, nowa lekcja, test (poza wstępem) oraz przesunięcie wyżej/niżej. Dla lekcji: edycja i przesuwanie. Dla testu: edycja. Bez prawa zapisu dostępne jest tylko otwieranie. Obsługiwane są strzałki, Home/End i Escape; fokus wraca do drzewa.
