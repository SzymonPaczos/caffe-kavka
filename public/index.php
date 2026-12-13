<?php declare(strict_types=1);
// Strona główna: powitanie i polecane kawy. Dostęp: wszyscy.
// Treść leży w content/home.html (to tekst, nie kod), tu tylko ją wstawiamy.
require __DIR__ . '/../src/bootstrap.php';

$title = 'Palarnia kawy';
require ROOT . '/templates/header.php';
readfile(ROOT . '/content/home.html');
require ROOT . '/templates/footer.php';
