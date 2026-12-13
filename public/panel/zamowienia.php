<?php declare(strict_types=1);
// Panel: lista zamówień wszystkich klientów z filtrem po statusie. Dostęp: sprzedawca i admin.
require __DIR__ . '/../../src/bootstrap.php';

Auth::requireRole('sprzedawca', 'admin');

$status = get('status');
$sql = 'SELECT o.id, o.status, o.total_gr, o.created_at, u.email FROM orders o JOIN users u ON u.id = o.user_id';
$params = [];
// Status tylko z białej listy; nieznana wartość znaczy "wszystkie".
if (in_array($status, ORDER_STATUSES, true)) {
    $sql .= ' WHERE o.status = ?';
    $params[] = $status;
} else {
    $status = '';
}
$orders = Db::all($sql . ' ORDER BY o.created_at DESC', $params);

$title = 'Panel: zamówienia';
require ROOT . '/templates/header.php';
?>
<p class="subnav"><strong>Zamówienia</strong> · <a href="/panel/produkty">Produkty</a></p>
<h1>Zamówienia</h1>
<nav class="tabs" aria-label="Filtr statusu">
  <a href="/panel/zamowienia"<?= $status === '' ? ' aria-current="page"' : '' ?>>wszystkie</a>
  <?php foreach (ORDER_STATUSES as $option): ?>
    <a href="/panel/zamowienia?status=<?= e(urlencode($option)) ?>"<?= $option === $status ? ' aria-current="page"' : '' ?>><?= e($option) ?></a>
  <?php endforeach ?>
</nav>
<div class="table-wrap"><table>
  <tr><th>Nr</th><th>Data</th><th>Klient</th><th>Status</th><th>Kwota</th></tr>
  <?php foreach ($orders as $order): ?>
    <tr><td><a href="/panel/zamowienie?id=<?= e($order['id']) ?>">nr <?= e($order['id']) ?></a></td><td><?= e(substr($order['created_at'], 0, 16)) ?></td>
      <td><?= e($order['email']) ?></td><td><?= e($order['status']) ?></td><td><?= price($order['total_gr']) ?></td></tr>
  <?php endforeach ?>
</table></div>
<?php require ROOT . '/templates/footer.php';
