<?php declare(strict_types=1);
// Historia zamówień zalogowanego użytkownika. Dostęp: zalogowani, każdy widzi tylko swoje zamówienia.
require __DIR__ . '/../src/bootstrap.php';

$me = Auth::requireRole();
$orders = Db::all('SELECT id, status, total_gr, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC', [$me['id']]);

$title = 'Moje zamówienia';
require ROOT . '/templates/header.php';
?>
<h1>Moje zamówienia</h1>
<?php if ($orders === []): ?>
  <p class="empty">Nie masz jeszcze zamówień. <a href="/katalog">Zajrzyj do sklepu</a>.</p>
<?php else: ?>
  <div class="table-wrap"><table>
    <tr><th>Nr</th><th>Data</th><th>Status</th><th>Kwota</th></tr>
    <?php foreach ($orders as $order): ?>
      <tr><td><a href="/zamowienie?id=<?= e($order['id']) ?>">nr <?= e($order['id']) ?></a></td><td><?= e(substr($order['created_at'], 0, 16)) ?></td>
        <td><?= e($order['status']) ?></td><td><?= price($order['total_gr']) ?></td></tr>
    <?php endforeach ?>
  </table></div>
<?php endif ?>
<?php require ROOT . '/templates/footer.php';
