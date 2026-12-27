# Mapa kodu

Każdy plik PHP w jednym, dwóch zdaniach: co robi i z czego korzysta. Kolejność: od fundamentów do stron.

## Jak przebiega jedno żądanie

1. Apache dostaje adres, np. `/katalog`. Reguła w `public/.htaccess` uruchamia `public/katalog.php`.
2. Strona zaczyna się od `require` pliku `src/bootstrap.php`: konfiguracja, klasy, nagłówki, sesja, kontrola CSRF.
3. Strona sprawdza dostęp (`Auth::requireRole`), obsługuje ewentualny POST (walidacja, zapis, `redirect` 303),
   a potem ustawia `$title`, dołącza `templates/header.php`, wypisuje swój HTML i dołącza `templates/footer.php`.

## Konfiguracja

- `config/config.example.php`: wzór konfiguracji (debug, adres sklepu, baza, SMTP) z wartościami dla lokalnego Dockera.
  Kopiuje się go do `config/config.php`.
- `config/config.php`: prawdziwa konfiguracja danej instalacji, poza repozytorium. Wczytuje ją `src/bootstrap.php` do stałej `CONFIG`.

## src/ (wspólna logika, niewidoczna z sieci)

- `src/bootstrap.php`: plik startowy każdej strony. Wczytuje konfigurację i klasy, ustawia obsługę błędów
  (lokalnie na ekran, produkcyjnie do logu i strona 500), nagłówki bezpieczeństwa, sesję z wygaśnięciem
  po 30 minutach i odrzuca każdy POST bez poprawnego tokenu CSRF.
- `src/helpers.php`: zwykłe funkcje używane wszędzie: `e()` (bezpieczne wypisywanie), `price()` i `parse_price()`
  (grosze), `post()`, `get()`, `form_values()` (kilka pól naraz; telefon od razu oczyszcza do postaci +48600100200),
  `to_int()`, `redirect()` z komunikatem, `flash()`, token CSRF, `error_page()`,
  `find_or_404()`, generatory pól formularza `field()` i `select()` oraz walidacja `validate_person()` i `password_error()`.
  Na górze stałe: role, rodzaje produktów, statusy zamówień.
- `src/Db.php`: klasa `Db` z jednym połączeniem PDO (wyjątki, prawdziwe zapytania przygotowane, `rowCount()` liczy
  wiersze spełniające `WHERE`, nawet gdy `UPDATE` niczego nie zmienił) i trzema skrótami:
  `run()` wykonuje zapytanie z parametrami `?`, `one()` zwraca jeden wiersz albo null, `all()` wszystkie wiersze.
- `src/Auth.php`: klasa `Auth`: `user()` czyta zalogowanego użytkownika z bazy po id z sesji, `login()` sprawdza hasło,
  blokadę po 5 błędach i aktywność konta, a po udanym logowaniu zmienia identyfikator sesji i token CSRF,
  `logout()` niszczy sesję, `requireRole()` pilnuje dostępu na początku strony.
- `src/Cart.php`: klasa `Cart`: koszyk w sesji jako tablica `[id produktu => ilość]`; `lines()` dociąga z bazy
  nazwy, ceny i stany widocznych produktów, a produkt usunięty albo ukryty wyrzuca z sesji z komunikatem dla klienta;
  `total()` liczy sumę w groszach.
- `src/Mailer.php`: klasa `Mailer` z jedną metodą `send()`, która wysyła mail tekstowy przez SMTP biblioteką PHPMailer
  (lokalnie do Mailpita). Błąd wysyłki zapisuje w logu i zwraca false.

## templates/ (fragmenty HTML dołączane przez strony)

- `templates/header.php`: początek dokumentu, logo, menu zależne od roli (z formularzem POST do wylogowania)
  i komunikaty jednorazowe z sesji. Korzysta z `Auth::user()` i `Cart::count()`.
- `templates/footer.php`: stopka i zamknięcie dokumentu.
- `templates/person-fields.php`: pola imię, nazwisko, telefon, adres; wspólne dla rejestracji, konta i panelu admina.
- `templates/order-details.php`: status, adres i pozycje zamówienia z cenami z chwili zakupu; używają go klient i sprzedawca.

## public/ (strony)

Strony dostępne dla wszystkich:

- `public/index.php`: strona główna, wstawia treść z `content/home.html`.
- `public/o-nas.php`, `public/kontakt.php`, `public/regulamin.php`: strony statyczne, każda wstawia swój plik z `content/`.
- `public/403.php`, `public/404.php`: własne strony błędów dla adresów obsługiwanych przez Apache (np. zablokowany plik
  w `uploads/`); te same strony pokazuje `error_page()` w PHP.
- `public/katalog.php`: katalog widocznych produktów z filtrem rodzaju, wyszukiwaniem `LIKE`, sortowaniem z białej listy
  (zapamiętanym w ciasteczku) i paginacją `LIMIT/OFFSET`.
- `public/produkt.php`: karta jednego widocznego produktu i formularz „Do koszyka” (POST do `koszyk.php`).
- `public/koszyk.php`: dodawanie, zmiana ilości i usuwanie pozycji koszyka (POST), potem tabela koszyka.
  Do koszyka trafia tylko produkt widoczny i dostępny, w ilości nie większej niż stan.

Konto:

- `public/rejestracja.php`: formularz rejestracji z walidacją, zapis konta nieaktywnego ze skrótem tokenu
  i mail z linkiem aktywacyjnym (`Mailer`).
- `public/aktywacja.php`: strona z linku: GET pokazuje przycisk, POST jednym `UPDATE` aktywuje konto, jeśli skrót tokenu
  się zgadza i nie minęły 24 godziny, i od razu kasuje token.
- `public/logowanie.php`: formularz logowania, całą logikę robi `Auth::login()`. Zalogowanego przekierowuje na `/konto`.
- `public/wyloguj.php`: tylko POST, wywołuje `Auth::logout()`, potem zakłada nową, pustą sesję tylko po to,
  żeby przeniosła komunikat „Wylogowano.” na stronę główną.
- `public/konto.php`: dwa formularze: dane i adres (`validate_person`) oraz zmiana hasła z podaniem obecnego.

Zamówienia klienta (zalogowani):

- `public/zamow.php`: podsumowanie (produkty z ilością i ceną, suma), adres dostawy podpowiedziany z profilu i zapis
  zamówienia w transakcji: nagłówek, pozycje i warunkowe zmniejszenie stanu; gdy czegoś zabraknie, `rollBack` cofa całość.
  Formularz odsyła w ukrytym polu podsumowanie, które klient widział; jeśli skład, ilości albo ceny są już inne,
  zamówienie nie jest zapisywane, tylko strona pokazuje nowe podsumowanie. Wysyła mail z potwierdzeniem.
- `public/zamowienia.php`: lista zamówień zalogowanego użytkownika.
- `public/zamowienie.php`: szczegóły jednego zamówienia, pobierane z warunkiem `user_id`, więc cudze daje 404.

Panel sprzedawcy (sprzedawca i admin):

- `public/panel/produkty.php`: tabela wszystkich produktów, także ukrytych.
- `public/panel/produkt.php`: dodawanie i edycja produktu ze zdjęciem (sprawdzanie typu przez `finfo`
  i `getimagesize`, losowa nazwa pliku, usuwanie starego), ukrywanie i usuwanie tylko produktów bez zamówień.
  Zapis edycji ma w `UPDATE` warunek na stan z chwili otwarcia formularza (ukryte pole), więc nie nadpisze
  sprzedaży z międzyczasu; przy odrzuconym zapisie nowe zdjęcie jest usuwane.
- `public/panel/zamowienia.php`: lista zamówień wszystkich klientów z filtrem statusu (biała lista).
- `public/panel/zamowienie.php`: szczegóły zamówienia i zmiana statusu w transakcji. Dozwolone przejścia są w stałej
  `ORDER_NEXT` (`src/helpers.php`): status idzie tylko do przodu, anulować można tylko przed wysłaniem, a anulowanie
  zwraca towar na stan; „zrealizowane” i „anulowane” są końcowe. Po zmianie wysyła klientowi powiadomienie mailem.

Panel administratora (tylko admin):

- `public/admin/uzytkownicy.php`: lista użytkowników.
- `public/admin/uzytkownik.php`: podgląd, dodanie (z rolą i hasłem), edycja (rola, dane, aktywność, opcjonalnie hasło)
  i usunięcie użytkownika. Skrót hasła trafia do tego samego `INSERT` albo `UPDATE` (`COALESCE` zostawia stare hasło).
  Admin nie usunie, nie zdegraduje i nie wyłączy samego siebie, a własne hasło zmienia tylko na stronie „Konto”
  (z podaniem obecnego); użytkownik z zamówieniami jest tylko dezaktywowany.

## Pliki, które nie są PHP, a warto je znać

- `public/.htaccess`: adresy bez `.php`, strony błędów, `nosniff` dla plików statycznych.
- `public/uploads/.htaccess`: w katalogu zdjęć serwer wydaje tylko pliki `.jpg`, `.png`, `.webp` o losowej nazwie.
- `db/schema.sql`: tabele z kluczami obcymi i indeksami. `db/seed-produkty.sql`: fikcyjne produkty (można je wgrać
  na serwer). `db/seed-konta-testowe.sql`: konta i zamówienia testowe, tylko lokalnie.
- `tools/smoke-test.sh`: test całego sklepu curlem (rejestracja, zamówienia, panele, zabezpieczenia).
