<?php declare(strict_types=1);
// Regulamin sklepu. Dostęp: wszyscy.
// Długi tekst leży w content/regulamin.html (to treść, nie kod), tu tylko go wstawiamy.
require __DIR__ . '/../src/bootstrap.php';

$title = 'Regulamin';
require ROOT . '/templates/header.php';
readfile(ROOT . '/content/regulamin.html');
require ROOT . '/templates/footer.php';
