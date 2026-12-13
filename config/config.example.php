<?php declare(strict_types=1);
// Konfiguracja aplikacji. Skopiuj do config/config.php (ten plik nie trafia do repo) i uzupełnij.
// Wartości poniżej pasują do lokalnego Dockera z .env.example; na hostingu wpisuje się tam inne.

return [
    // true: błędy widoczne na ekranie (tylko lokalnie). false: błędy do logu, użytkownik widzi stronę 500.
    'debug' => true,
    // Adres sklepu do linków w mailach. Nie bierzemy go z nagłówka Host, bo ten ustawia przeglądarka.
    'base_url' => 'http://127.0.0.1:8080',
    'db' => ['host' => 'db', 'port' => 3306, 'name' => 'kavka', 'user' => 'kavka', 'pass' => 'zmien-mnie-lokalnie'],
    // secure: '' bez szyfrowania (Mailpit), 'tls' dla STARTTLS (port 587), 'ssl' dla portu 465.
    'smtp' => ['host' => 'mailpit', 'port' => 1025, 'user' => '', 'pass' => '', 'secure' => '', 'from' => 'sklep@caffe-kavka.test'],
];
