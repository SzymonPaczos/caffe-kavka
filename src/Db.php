<?php declare(strict_types=1);
// Połączenie z bazą (PDO) i trzy skróty do zapytań przygotowanych.

final class Db {
    private static ?PDO $pdo = null;

    // Jedno połączenie na całe żądanie, tworzone przy pierwszym użyciu.
    public static function pdo(): PDO {
        if (self::$pdo === null) {
            $db = CONFIG['db'];
            $dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4";
            self::$pdo = new PDO($dsn, $db['user'], $db['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,       // błąd SQL rzuca wyjątek, nie przechodzi po cichu
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,  // wiersze jako tablice z nazwami kolumn
                PDO::ATTR_EMULATE_PREPARES => false,               // prawdziwe zapytania przygotowane po stronie MariaDB
                // rowCount() po UPDATE liczy wiersze spełniające WHERE, także gdy zapis niczego nie zmienił
                // (np. produkt zapisany bez zmian); bez tego takie wiersze dawałyby 0.
                Pdo\Mysql::ATTR_FOUND_ROWS => true,
            ]);
        }
        return self::$pdo;
    }

    // Zapytanie przygotowane: SQL ze znakami ? idzie do bazy osobno od wartości,
    // więc wartość od użytkownika nigdy nie stanie się częścią polecenia SQL (ochrona przed SQL injection).
    public static function run(string $sql, array $params = []): PDOStatement {
        $statement = self::pdo()->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    // Jeden wiersz albo null, gdy nic nie znaleziono.
    public static function one(string $sql, array $params = []): ?array {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    // Wszystkie wiersze wyniku.
    public static function all(string $sql, array $params = []): array {
        return self::run($sql, $params)->fetchAll();
    }
}
