<?php declare(strict_types=1);
// Strona „Kontakt”: adres i godziny palarni, bez formularza. Dostęp: wszyscy.
// Długi tekst leży w content/kontakt.html (to treść, nie kod), tu tylko go wstawiamy.
require __DIR__ . '/../src/bootstrap.php';

$title = 'Kontakt';
require ROOT . '/templates/header.php';
readfile(ROOT . '/content/kontakt.html');
require ROOT . '/templates/footer.php';
