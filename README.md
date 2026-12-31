# Caffè Kavka

Sklep internetowy fikcyjnej palarni kawy. Projekt zaliczeniowy z przedmiotu „Języki programowania - PHP”:
czysty PHP 8.4 i MariaDB, bez frameworka, bez Composera, bez JavaScriptu.

Klient przegląda katalog, zakłada konto (z aktywacją mailem), składa zamówienie i śledzi jego status.
Sprzedawca prowadzi produkty i zamówienia, administrator zarządza użytkownikami.
Palarnia, osoby, adresy i ceny są wymyślone; nazwa nawiązuje do kawki z szyldu ojca Franza Kafki (więcej na stronie „O nas”).

## Uruchomienie lokalne

Potrzebny jest Docker z Docker Compose.

```sh
git clone <adres repozytorium> caffe-kavka
cd caffe-kavka
cp .env.example .env
cp config/config.example.php config/config.php
docker compose up -d --build
```

- sklep: <http://127.0.0.1:8080>
- poczta testowa (Mailpit, tu trafiają wszystkie maile, np. link aktywacyjny): <http://127.0.0.1:8025>;
  port ustawia `MAILPIT_PORT` w `.env` (domyślnie 8025)

Przy pierwszym starcie baza wczytuje `db/schema.sql`, `db/seed-produkty.sql` i `db/seed-konta-testowe.sql`.
Kod jest podpięty do kontenera, więc zmiany w plikach widać od razu po odświeżeniu strony.

- zatrzymanie: `docker compose down`
- baza od nowa (kasuje wszystkie dane): `docker compose down -v`, potem `docker compose up -d`
- test całości: `tools/smoke-test.sh` (przy działającym Dockerze)

**Test dymny uruchamia się tylko lokalnie.** Zmienia bazę (zakłada konta i zamówienia, na chwilę zmienia stany,
ceny i widoczność produktów), zapisuje i kasuje pliki w `public/uploads/` i przestawia czas w plikach sesji
w kontenerze. Na serwerze z prawdziwymi danymi nie wolno go uruchamiać.

## Konta testowe

**Tylko lokalnie.** Konta i przykładowe zamówienia są w `db/seed-konta-testowe.sql`, którego nie wgrywa się na serwer.

| Rola | E-mail | Hasło |
|---|---|---|
| klient | `klient@kavka.test` | `klient-kavka-1` |
| sprzedawca | `sprzedawca@kavka.test` | `sprzedawca-kavka-1` |
| administrator | `admin@kavka.test` | `admin-kavka-1` |

## Struktura

| Katalog | Zawartość |
|---|---|
| `public/` | jedyny katalog widoczny z sieci: jeden plik `.php` na stronę, CSS, logo, `uploads/` na zdjęcia |
| `src/` | plik startowy, funkcje pomocnicze i klasy `Db`, `Auth`, `Cart`, `Mailer` |
| `templates/` | wspólny nagłówek, stopka i fragmenty formularzy |
| `content/` | długie teksty stron statycznych i stron błędów (HTML, nie kod) |
| `config/` | konfiguracja aplikacji (w repo tylko `config.example.php`) |
| `db/` | schemat bazy i dane testowe |
| `lib/PHPMailer/` | biblioteka do wysyłki maili |
| `docs/MAPA_KODU.md` | opis każdego pliku PHP |

## Bezpieczeństwo

| Zagrożenie | Zabezpieczenie | Plik |
|---|---|---|
| SQL injection | tylko zapytania przygotowane PDO, `ATTR_EMULATE_PREPARES` wyłączone, wyjątki przy błędach; sortowanie i statusy z białej listy | `src/Db.php`, `public/katalog.php`, `public/panel/zamowienia.php` |
| XSS | każde wypisanie danych przez `e()` (`htmlspecialchars`, `ENT_QUOTES`, UTF-8); CSP bez skryptów i stylów inline | `src/helpers.php`, `src/bootstrap.php` |
| CSRF | token w sesji sprawdzany `hash_equals` przy każdym POST w jednym miejscu; zmiany danych (też wylogowanie, usuwanie, aktywacja) tylko przez POST | `src/bootstrap.php`, `src/helpers.php` |
| Hasła | `password_hash`, `password_verify`, `password_needs_rehash` przy logowaniu; min. 10 znaków | `src/Auth.php`, `src/helpers.php` |
| Sesja | ciasteczko HttpOnly i SameSite=Lax, `use_strict_mode`, nowy identyfikator po zalogowaniu, wygaśnięcie po 30 min bezczynności, pełne zniszczenie przy wylogowaniu | `src/bootstrap.php`, `src/Auth.php` |
| Zgadywanie haseł | 5 błędnych prób blokuje konto na 15 min; ten sam komunikat dla złego e-maila, hasła i blokady | `src/Auth.php` |
| Dostęp | rola sprawdzana na serwerze na początku każdej strony panelu (403, gość do logowania); zamówienie klienta pobierane z warunkiem na `user_id` | `src/Auth.php`, `public/zamowienie.php` |
| Manipulacja formularzem | ceny, sumy i stany tylko z bazy; ilości to liczby całkowite 1-20; stan zmniejszany warunkowo w transakcji | `src/Cart.php`, `public/koszyk.php`, `public/zamow.php` |
| Upload | do 2 MB, typ z zawartości (`finfo`) i `getimagesize`, losowa nazwa z rozszerzeniem z typu; w `uploads/` serwer wydaje tylko obrazy, bez listowania; stary plik usuwany | `public/panel/produkt.php`, `public/uploads/.htaccess` |
| Tokeny aktywacji | `random_bytes`, w bazie tylko skrót SHA-256, ważność 24 h, jednorazowe (kasowane przy użyciu) | `public/rejestracja.php`, `public/aktywacja.php` |
| Konfiguracja | sekrety w `.env` i `config/config.php` poza repo; `debug` false: błędy tylko do logu, użytkownik widzi stronę 500 | `config/config.example.php`, `src/bootstrap.php` |
| Nagłówki | `Content-Security-Policy` z `frame-ancestors 'none'`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`; bez wersji PHP i Apache | `src/bootstrap.php`, `public/.htaccess`, `docker/` |

## Wersje

- PHP 8.4 (`php:8.4.28-apache`), MariaDB 11.4 (`mariadb:11.4.14`), Mailpit (`axllent/mailpit:v1.35.1`)
- PHPMailer **7.5.0** (pliki `PHPMailer.php`, `SMTP.php`, `Exception.php` i `LICENSE` z wydania na GitHubie).
  Seria 6.x (ostatnia 6.12.0) ma niezałatane zgłoszenia bezpieczeństwa z grudnia 2026, poprawione dopiero w 7.4.0;
  wersja 7 ma to samo API, którego używa `src/Mailer.php`.

## Rozmiar kodu

Linie kodu w plikach `.php` poza `lib/` (bez pustych i bez samych komentarzy):

```sh
find . -name '*.php' -not -path './lib/*' -print0 | xargs -0 cat | grep -cvE '^\s*($|//|#|/\*|\*)'
```

Wynik: **1121** (z lokalnym `config/config.php`), sufit sprawdzany w teście dymnym: **1122**.

## Na hosting (alwaysdata)

Krótka procedura wdrożenia. Hasła do bazy i poczty są tylko w panelu hostingu i w `config/config.php` na serwerze,
nigdy w repozytorium.

1. **Strona.** W panelu alwaysdata dodać stronę typu PHP, wersja **PHP 8.4**. Katalog główny strony ustawić
   na `public/` projektu (np. `/www/caffe-kavka/public/`), żeby `src/`, `config/`, `db/` i `lib/` nie były
   dostępne z sieci. Włączyć HTTPS (certyfikat Let's Encrypt z panelu).
2. **Rozszerzenia PHP:** `pdo_mysql`, `mbstring`, `fileinfo`, `openssl` (połączenie SMTP z TLS). Na alwaysdata
   są zwykle włączone; sprawdzić to w `phpinfo()` albo `php -m` przez SSH.
3. **Pliki.** Wgrać projekt przez SSH (`git clone`) albo SFTP, razem z `lib/` i z ukrytymi plikami
   `public/.htaccess` oraz `public/uploads/.htaccess` (część klientów SFTP pomija pliki z kropką).
   Pierwszy daje adresy bez `.php` i strony błędów, drugi blokuje w `uploads/` wszystko poza zdjęciami.
4. **Konfiguracja.** Na serwerze `cp config/config.example.php config/config.php` i wpisać:
   `'debug' => false`, `'base_url' => 'https://<adres sklepu>'` (bez ukośnika na końcu), dane bazy z panelu
   (host w rodzaju `mysql-<konto>.alwaysdata.net`) i ustawienia SMTP hostingu (np. `smtp-<konto>.alwaysdata.net`,
   port 465 z `'secure' => 'ssl'`, login i hasło skrzynki, `from` z adresem tej skrzynki).
5. **Baza.** Utworzyć bazę MariaDB w panelu i zaimportować (phpMyAdmin albo `mysql` przez SSH) najpierw
   `db/schema.sql`, potem `db/seed-produkty.sql`. Pliku `db/seed-konta-testowe.sql` nie importować.
6. **Pierwszy administrator.** Założyć konto przez formularz rejestracji, aktywować je linkiem z maila,
   a potem nadać mu rolę w bazie: `UPDATE users SET role = 'admin' WHERE email = '<adres>';`.
   Dalszych użytkowników i role ustawia już ten administrator w panelu.
7. **Prawa zapisu.** `public/uploads/` musi być zapisywalny dla PHP. Na alwaysdata PHP działa jako użytkownik
   konta, więc wystarczą prawa 755 dla katalogu (pliki 644). Nigdy 0777.

Sprawdzenie po wdrożeniu:

- rejestracja nowego konta: mail z linkiem aktywacyjnym dochodzi, link aktywuje konto;
- zamówienie: zapis, zmniejszony stan produktu, mail z potwierdzeniem;
- zmiana statusu w panelu sprzedawcy: komunikat „Wysłano powiadomienie do klienta.” i mail u klienta;
- dodanie zdjęcia produktu w panelu: zdjęcie widać w katalogu, a adres `/uploads/` daje 403;
- nieistniejący adres pokazuje stronę 404 sklepu, a błąd nie pokazuje szczegółów (`debug` wyłączony).
