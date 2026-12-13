<?php declare(strict_types=1);
// Koszyk: dodawanie (z karty produktu), zmiana ilości i usuwanie pozycji. Dostęp: wszyscy, także goście.
require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = to_int(post('id')) ?? 0;
    if (post('action') === 'remove') {
        Cart::set($id, 0);
        redirect('/koszyk', 'Usunięto produkt z koszyka.');
    }
    // Do koszyka trafia tylko produkt widoczny i dostępny, w ilości od 1 do 20.
    $quantity = to_int(post('qty'), 1, Cart::MAX_QTY);
    $product = Db::one('SELECT name, stock FROM products WHERE id = ? AND is_visible = 1 AND stock > 0', [$id]);
    if ($quantity === null || $product === null) {
        redirect('/koszyk', 'Nie można dodać: produkt jest niedostępny albo ilość jest spoza zakresu 1-' . Cart::MAX_QTY . '.', 'error');
    }
    if (post('action') === 'add') {
        $quantity += Cart::items()[$id] ?? 0;
    }
    // Nie więcej niż jest w magazynie i niż limit koszyka.
    $quantity = min($quantity, $product['stock'], Cart::MAX_QTY);
    Cart::set($id, $quantity);
    redirect('/koszyk', "W koszyku: {$product['name']}, $quantity szt.");
}

$lines = Cart::lines();
$title = 'Koszyk';
require ROOT . '/templates/header.php';
?>
<h1>Koszyk</h1>
<?php if ($lines === []): ?>
  <p class="empty">Koszyk jest pusty. <a href="/katalog">Zajrzyj do sklepu</a>.</p>
<?php else: ?>
  <div class="table-wrap"><table>
    <tr><th>Produkt</th><th>Cena</th><th>Ilość</th><th>Razem</th><th></th></tr>
    <?php foreach ($lines as $line): ?>
      <tr>
        <td><a href="/produkt?id=<?= e($line['id']) ?>"><?= e($line['name']) ?></a>
          <?php if (!$line['is_visible'] || $line['stock'] < $line['quantity']): ?><span class="badge">brak tylu sztuk</span><?php endif ?></td>
        <td><?= price($line['price_gr']) ?></td>
        <td><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($line['id']) ?>">
            <input type="number" name="qty" value="<?= e($line['quantity']) ?>" min="1" max="<?= e(Cart::MAX_QTY) ?>" aria-label="Ilość">
            <button name="action" value="update" class="small">Zmień</button></form></td>
        <td><?= price($line['subtotal_gr']) ?></td>
        <td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($line['id']) ?>"><button name="action" value="remove" class="link">Usuń</button></form></td>
      </tr>
    <?php endforeach ?>
    <tr><th colspan="3">Suma</th><th><?= price(Cart::total($lines)) ?></th><th></th></tr>
  </table></div>
  <p><a class="button" href="/zamow">Przejdź do zamówienia</a></p>
<?php endif ?>
<?php require ROOT . '/templates/footer.php';
