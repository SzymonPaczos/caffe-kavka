<?php declare(strict_types=1);
// Panel: lista wszystkich produktów, także ukrytych. Dostęp: sprzedawca i admin.
require __DIR__ . '/../../src/bootstrap.php';

Auth::requireRole('sprzedawca', 'admin');
$products = Db::all('SELECT id, name, type, price_gr, stock, is_visible FROM products ORDER BY type, name');

$title = 'Panel: produkty';
require ROOT . '/templates/header.php';
?>
<p class="subnav"><a href="/panel/zamowienia">Zamówienia</a> · <strong>Produkty</strong></p>
<h1>Produkty</h1>
<p><a class="button" href="/panel/produkt">Dodaj produkt</a></p>
<div class="table-wrap"><table>
  <tr><th>Nazwa</th><th>Rodzaj</th><th>Cena</th><th>Stan</th><th>Widoczny</th></tr>
  <?php foreach ($products as $product): ?>
    <tr><td><a href="/panel/produkt?id=<?= e($product['id']) ?>"><?= e($product['name']) ?></a></td><td><?= e($product['type']) ?></td>
      <td><?= price($product['price_gr']) ?></td><td><?= e($product['stock']) ?></td><td><?= $product['is_visible'] ? 'tak' : 'ukryty' ?></td></tr>
  <?php endforeach ?>
</table></div>
<?php require ROOT . '/templates/footer.php';
