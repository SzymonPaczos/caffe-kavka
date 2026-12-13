<?php declare(strict_types=1);
// Koszyk w sesji: tablica [id produktu => ilość]. Ceny nie są tu zapisywane, zawsze czytamy je z bazy.

final class Cart {
    public const MAX_QTY = 20;

    public static function items(): array {
        return $_SESSION['cart'] ?? [];
    }

    // Ustawia ilość; 0 usuwa produkt z koszyka.
    public static function set(int $productId, int $quantity): void {
        if ($quantity <= 0) {
            unset($_SESSION['cart'][$productId]);
            return;
        }
        $_SESSION['cart'][$productId] = min($quantity, self::MAX_QTY);
    }

    public static function count(): int {
        return array_sum(self::items());
    }

    public static function clear(): void {
        unset($_SESSION['cart']);
    }

    // Pozycje koszyka z aktualną nazwą, ceną i stanem z bazy oraz wartością pozycji.
    public static function lines(): array {
        $items = self::items();
        if ($items === []) {
            return [];
        }
        // Tyle znaków ? ile produktów, np. "?,?,?"; same wartości idą osobno jako parametry.
        $placeholders = implode(',', array_fill(0, count($items), '?'));
        $products = Db::all("SELECT id, name, price_gr, stock, is_visible FROM products
            WHERE id IN ($placeholders) ORDER BY name", array_keys($items));
        $lines = [];
        foreach ($products as $product) {
            $product['quantity'] = $items[$product['id']];
            $product['subtotal_gr'] = $product['price_gr'] * $product['quantity'];
            $lines[] = $product;
        }
        return $lines;
    }

    // Suma koszyka w groszach: dodajemy kolumnę subtotal_gr ze wszystkich pozycji.
    public static function total(array $lines): int {
        return array_sum(array_column($lines, 'subtotal_gr'));
    }
}
