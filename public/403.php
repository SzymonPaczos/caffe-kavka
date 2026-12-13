<?php declare(strict_types=1);
// Strona 403 dla błędów zgłoszonych przez Apache (np. zablokowany plik w uploads). Dostęp: wszyscy.
require __DIR__ . '/../src/bootstrap.php';

error_page(403);
