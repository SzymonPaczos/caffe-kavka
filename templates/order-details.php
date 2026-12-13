<?php declare(strict_types=1);
// Szczegóły zamówienia: status, adres dostawy i pozycje z cenami z chwili zakupu.
// Wymaga zmiennych $order i $items (klient i panel sprzedawcy pokazują to samo).
?>
<p>Status: <strong class="status"><?= e($order['status']) ?></strong> · złożone <?= e(substr($order['created_at'], 0, 16)) ?></p>
<p>Dostawa: <?= e($order['ship_name']) ?>, <?= e($order['ship_street']) ?>, <?= e($order['ship_postal_code']) ?> <?= e($order['ship_city']) ?></p>
<div class="table-wrap"><table>
  <tr><th>Produkt</th><th>Cena</th><th>Ilość</th><th>Razem</th></tr>
  <?php foreach ($items as $item): ?>
    <tr><td><?= e($item['product_name']) ?></td><td><?= price($item['unit_price_gr']) ?></td><td><?= e($item['quantity']) ?></td><td><?= price($item['unit_price_gr'] * $item['quantity']) ?></td></tr>
  <?php endforeach ?>
  <tr><th colspan="3">Suma</th><th><?= price($order['total_gr']) ?></th></tr>
</table></div>
