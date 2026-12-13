<?php declare(strict_types=1);
// Plik startowy: dołączany na początku każdej strony z public/.
// Ładuje kod, ustawia obsługę błędów, nagłówki bezpieczeństwa, sesję i sprawdza token CSRF.

define('ROOT', dirname(__DIR__));
// Ustawienia z config/config.php jako stała tablica, np. CONFIG['debug'], CONFIG['db']['host'].
define('CONFIG', require ROOT . '/config/config.php');

require ROOT . '/src/helpers.php';
require ROOT . '/src/Db.php';
require ROOT . '/src/Auth.php';
require ROOT . '/src/Cart.php';
require ROOT . '/src/Mailer.php';

// Błędy: lokalnie (debug) widać je na ekranie; produkcyjnie idą tylko do logu,
// a użytkownik dostaje ogólną stronę 500 bez szczegółów (ścieżek, zapytań SQL).
error_reporting(E_ALL);
ini_set('display_errors', CONFIG['debug'] ? '1' : '0');
ini_set('log_errors', '1');
set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    http_response_code(500);
    if (CONFIG['debug']) {
        echo '<pre>' . e((string) $e) . '</pre>';
        return;
    }
    readfile(ROOT . '/content/500.html');
});

// CSP: tylko pliki z naszej domeny, żadnych skryptów i stylów inline (wstrzyknięty <script> się nie wykona),
// frame-ancestors 'none' blokuje osadzanie sklepu w cudzej ramce (clickjacking).
header("Content-Security-Policy: default-src 'self'; script-src 'none'; object-src 'none'; "
    . "base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

// Sesja: ciasteczko niedostępne dla JavaScriptu (HttpOnly), niewysyłane przy POST z obcych stron (SameSite=Lax),
// a strict_mode odrzuca identyfikatory, których serwer sam nie wydał.
session_start([
    'name' => 'kavka_sesja',
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']),
    'use_strict_mode' => true,
    'use_only_cookies' => true,
    'gc_maxlifetime' => 1800,
]);

// Wylogowanie po 30 minutach bezczynności: czyścimy dane sesji i zmieniamy jej identyfikator.
if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 1800) {
    $_SESSION = [];
    session_regenerate_id(true);
    flash('Sesja wygasła po 30 minutach bezczynności.', 'error');
}
$_SESSION['last_activity'] = time();

// Każdy POST musi odesłać token CSRF z sesji. Sprawdzamy tu, więc żadna strona o tym nie zapomni.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals(csrf_token(), post('csrf'))) {
    flash('Formularz wygasł albo nie pochodzi z tej strony. Odśwież stronę i spróbuj ponownie.', 'error');
    error_page(403);
}
