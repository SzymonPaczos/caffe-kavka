<?php declare(strict_types=1);
// Strona „O nas”: historia nazwy palarni. Dostęp: wszyscy.
// Długi tekst leży w content/o-nas.html (to treść, nie kod), tu tylko go wstawiamy.
require __DIR__ . '/../src/bootstrap.php';

$title = 'O nas';
require ROOT . '/templates/header.php';
readfile(ROOT . '/content/o-nas.html');
require ROOT . '/templates/footer.php';
