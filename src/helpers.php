<?php declare(strict_types=1);
// Funkcje pomocnicze używane na wielu stronach: konfiguracja, wypisywanie, formularze i walidacja.

const ROLES = ['klient', 'sprzedawca', 'admin'];
const PRODUCT_TYPES = ['kawa', 'akcesoria'];
const ORDER_STATUSES = ['przyjęte', 'w realizacji', 'wysłane', 'zrealizowane', 'anulowane'];
// Dozwolone przejścia statusów: tylko do przodu (można przeskoczyć etap), anulowanie tylko przed wysłaniem.
// Pusta lista oznacza status końcowy.
const ORDER_NEXT = [
    'przyjęte' => ['w realizacji', 'wysłane', 'zrealizowane', 'anulowane'],
    'w realizacji' => ['wysłane', 'zrealizowane', 'anulowane'],
    'wysłane' => ['zrealizowane'],
    'zrealizowane' => [],
    'anulowane' => [],
];
const PERSON_FIELDS = ['first_name', 'last_name', 'phone', 'street', 'postal_code', 'city'];

// Jedyna droga danych do HTML: znaki < > " ' & zamieniają się w encje, więc tekst nie stanie się kodem (XSS).
function e(string|int|null $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Grosze na tekst, np. 4990 -> "49,90 zł". Tylko liczby całkowite (intdiv i reszta z dzielenia).
function price(int $gr, string $suffix = ' zł'): string {
    return sprintf('%d,%02d', intdiv($gr, 100), $gr % 100) . $suffix;
}

// Cena wpisana w panelu ("49,90", "49.9", "49") na grosze; null, gdy format jest zły.
function parse_price(string $text): ?int {
    if (!preg_match('/^(\d{1,6})(?:[.,](\d{1,2}))?$/', $text, $m)) {
        return null;
    }
    return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
}

// Pole tekstowe z formularza. Gdy ktoś wyśle tablicę (pole[]=...) albo nic, dostajemy pusty napis.
function post(string $name, bool $trim = true): string {
    $value = is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
    return $trim ? trim($value) : $value;
}

// To samo dla parametru z adresu strony.
function get(string $name): string {
    return is_string($_GET[$name] ?? null) ? trim($_GET[$name]) : '';
}

// Kilka pól z POST naraz, np. do walidacji i ponownego wypełnienia formularza. Telefon wychodzi stąd już oczyszczony.
function form_values(array $names): array {
    $values = [];
    foreach ($names as $name) {
        $value = post($name);
        // Telefon sprowadzamy do postaci +48600100200, bo numery wklejane z telefonu mają twarde spacje, myślniki i nawiasy.
        // Kolejno: usuwamy niemieckie (0), potem wszystko poza cyframi i plusem, na koniec 00 na początku zamieniamy na plus.
        $values[$name] = $name === 'phone' ? preg_replace(['/\(0\)/', '/[^0-9+]/', '/^00/'], ['', '', '+'], $value) : $value;
    }
    return $values;
}

// Liczba całkowita z podanego zakresu albo null (id z adresu, ilość, stan magazynu).
function to_int(string $text, int $min = 1, int $max = PHP_INT_MAX): ?int {
    $number = filter_var($text, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    return $number === false ? null : $number;
}

// Przekierowanie 303 po udanym POST (wzorzec PRG): odświeżenie strony nie wyśle formularza drugi raz.
// Opcjonalny komunikat czeka w sesji i pokaże się na następnej stronie.
function redirect(string $path, string $message = '', string $type = 'ok'): never {
    if ($message !== '') {
        flash($message, $type);
    }
    header('Location: ' . $path, true, 303);
    exit;
}

// Komunikat jednorazowy: czeka w sesji, nagłówek strony wyświetla go raz i usuwa.
function flash(string $text, string $type = 'ok'): void {
    $_SESSION['flash'][] = ['type' => $type, 'text' => $text];
}

// Token CSRF: losowy, jeden na sesję. Obca strona go nie zna, więc nie podrobi naszego formularza.
function csrf_token(): string {
    if (!isset($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

// Własna strona błędu 403 albo 404 (treść w content/) i koniec skryptu.
function error_page(int $code): never {
    http_response_code($code);
    $title = $code === 403 ? 'Brak dostępu' : 'Nie znaleziono';
    require ROOT . '/templates/header.php';
    readfile(ROOT . "/content/$code.html");
    require ROOT . '/templates/footer.php';
    exit;
}

// Jeden wiersz z bazy albo strona 404, gdy takiego nie ma (np. ktoś wpisał w adres cudze lub zmyślone id).
function find_or_404(string $sql, array $params): array {
    $row = Db::one($sql, $params);
    if ($row === null) {
        error_page(404);
    }
    return $row;
}

// Adres zdjęcia produktu; bez zdjęcia pokazujemy rysunek kawki.
function product_image(?string $image): string {
    return $image === null ? '/img/kavka.svg' : '/uploads/' . $image;
}

// Komunikat błędu walidacji pod polem formularza (pusty napis, gdy pole jest poprawne).
function field_error(array $errors, string $name): string {
    return isset($errors[$name]) ? '<span class="error">' . e($errors[$name]) . '</span>' : '';
}

// Pole formularza z etykietą i błędem. $data to wartości formularza, $errors to błędy walidacji.
function field(string $label, string $name, array $data, array $errors, string $type = 'text'): string {
    return '<label>' . e($label) . ' <input type="' . $type . '" name="' . $name . '" value="' . e($data[$name] ?? '')
        . '">' . field_error($errors, $name) . '</label>';
}

// Lista rozwijana z etykietą. $options to tablica [wartość => opis], $selected to wybrana wartość.
function select(string $label, string $name, array $options, string $selected, array $errors = []): string {
    $html = '<label>' . e($label) . ' <select name="' . $name . '">';
    foreach ($options as $value => $text) {
        $mark = (string) $value === $selected ? ' selected' : '';
        $html .= '<option value="' . e($value) . '"' . $mark . '>' . e($text) . '</option>';
    }
    return $html . '</select>' . field_error($errors, $name) . '</label>';
}

// Walidacja danych osobowych (rejestracja, konto, panel admina, zamówienie).
// Zwraca tablicę błędów [pole => komunikat]; pusta tablica znaczy, że wszystko jest w porządku.
function validate_person(array $data, bool $addressRequired): array {
    $nameRegex = '/^\p{L}[\p{L} \'-]{1,59}$/u'; // litery (także polskie), spacja, apostrof, myślnik
    $rules = [
        'first_name' => [$nameRegex, 'Imię: same litery, od 2 do 60 znaków.', true],
        'last_name' => [$nameRegex, 'Nazwisko: same litery, od 2 do 60 znaków.', true],
        // telefon oczyszczony już w form_values(): 9 do 15 cyfr, opcjonalny plus na początku (najwyżej 16 znaków)
        'phone' => ['/^\+?[0-9]{9,15}$/', 'Telefon: 9 do 15 cyfr, np. +48 600 100 200.', false],
        'street' => ['/^[\p{L}0-9 .,\/\'-]{3,120}$/u', 'Ulica i numer: od 3 do 120 znaków.', $addressRequired],
        'postal_code' => ['/^[0-9]{2}-[0-9]{3}$/u', 'Kod pocztowy w formacie 00-000.', $addressRequired],
        'city' => ['/^\p{L}[\p{L} -]{1,79}$/u', 'Miasto: same litery, od 2 do 80 znaków.', $addressRequired],
    ];
    $errors = [];
    foreach ($rules as $name => [$regex, $message, $required]) {
        $value = $data[$name] ?? '';
        // Pole nieobowiązkowe może zostać puste, ale jeśli je wypełniono, musi pasować do wzorca.
        if (($required || $value !== '') && !preg_match($regex, $value)) {
            $errors[$name] = $message;
        }
    }
    if (isset($data['email']) && (strlen($data['email']) > 190 || !filter_var($data['email'], FILTER_VALIDATE_EMAIL))) {
        $errors['email'] = 'Podaj poprawny adres e-mail.';
    }
    return $errors;
}

// Hasło: co najmniej 10 znaków i najwyżej 72 bajty (dłuższe bcrypt i tak by uciął), bez znaku NUL
// (password_hash() rzuciłby wtedy ValueError), oba pola zgodne.
function password_error(string $password, string $repeat): ?string {
    if (mb_strlen($password) < 10 || strlen($password) > 72 || str_contains($password, "\0")) {
        return 'Hasło musi mieć co najmniej 10 znaków (i najwyżej 72 bajty).';
    }
    if ($password !== $repeat) {
        return 'Hasła w obu polach nie są takie same.';
    }
    return null;
}
