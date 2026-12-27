<?php declare(strict_types=1);
// Logowanie, wylogowanie i kontrola dostępu.
// W sesji trzymamy tylko id użytkownika; dane i rolę czytamy z bazy przy każdym żądaniu,
// więc zmiana roli albo dezaktywacja przez administratora działa od razu.

final class Auth {
    private static ?array $user = null;

    // Zalogowany i aktywny użytkownik albo null (gość).
    public static function user(): ?array {
        if (self::$user === null && isset($_SESSION['user_id'])) {
            self::$user = Db::one('SELECT id, email, role, first_name, last_name, phone, street, postal_code, city
                FROM users WHERE id = ? AND is_active = 1', [$_SESSION['user_id']]);
        }
        return self::$user;
    }

    // Zwraca null, gdy logowanie się udało, albo komunikat do pokazania.
    public static function login(string $email, string $password): ?string {
        // Jeden komunikat dla złego e-maila, złego hasła i blokady: nie zdradzamy, które konta istnieją.
        $failure = 'Nieprawidłowy e-mail lub hasło.';
        $user = Db::one('SELECT id, password_hash, is_active, locked_until > NOW() AS is_locked
            FROM users WHERE email = ?', [$email]);
        if ($user === null || $user['is_locked']) {
            return $failure;
        }
        if (!password_verify($password, $user['password_hash'])) {
            // Zliczamy błędy; piąty z rzędu blokuje konto na 15 minut (ochrona przed zgadywaniem haseł).
            Db::run('UPDATE users SET failed_logins = failed_logins + 1 WHERE id = ?', [$user['id']]);
            Db::run('UPDATE users SET failed_logins = 0, locked_until = NOW() + INTERVAL 15 MINUTE
                WHERE id = ? AND failed_logins >= 5', [$user['id']]);
            return $failure;
        }
        if (!$user['is_active']) {
            return 'Konto nie jest aktywne. Jeśli dopiero się rejestrujesz, kliknij link z maila aktywacyjnego.';
        }
        // Gdy PHP domyślnie haszuje już mocniej, przy okazji logowania zapisujemy nowy skrót.
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            Db::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        Db::run('UPDATE users SET failed_logins = 0, locked_until = NULL WHERE id = ?', [$user['id']]);
        // Nowy identyfikator sesji: identyfikator sprzed logowania (mógł zostać podrzucony) traci ważność.
        session_regenerate_id(true);
        // To samo z tokenem CSRF: stary nie przechodzi do zalogowanej sesji, csrf_token() wylosuje nowy.
        unset($_SESSION['csrf']);
        $_SESSION['user_id'] = $user['id'];
        return null;
    }

    // Pełne wylogowanie: dane sesji, plik sesji na serwerze i ciasteczko w przeglądarce.
    public static function logout(): void {
        $_SESSION = [];
        setcookie(session_name(), '', ['expires' => 1, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        session_destroy();
    }

    // Wywoływane na początku stron dla zalogowanych. Gość idzie do logowania, zła rola dostaje 403.
    // Bez argumentów wystarczy dowolny zalogowany użytkownik.
    public static function requireRole(string ...$roles): array {
        $user = self::user();
        if ($user === null) {
            redirect('/logowanie', 'Zaloguj się, aby przejść dalej.', 'error');
        }
        if ($roles !== [] && !in_array($user['role'], $roles, true)) {
            error_page(403);
        }
        return $user;
    }
}
