<?php declare(strict_types=1);
// Wylogowanie. Dostęp: zalogowani, tylko POST (token CSRF sprawdza src/bootstrap.php),
// więc obca strona nie wyloguje nikogo zwykłym linkiem ani obrazkiem.
require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_page(404);
}
Auth::logout();
// Stara sesja już nie istnieje, więc komunikat trafia do nowej, pustej sesji z nowym identyfikatorem.
session_start();
redirect('/', 'Wylogowano.');
