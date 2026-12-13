<?php declare(strict_types=1);
// Panel: szczegóły zamówienia i zmiana statusu (z mailem do klienta). Dostęp: sprzedawca i admin.
require __DIR__ . '/../../src/bootstrap.php';

Auth::requireRole('sprzedawca', 'admin');

$order = find_or_404('SELECT o.*, u.email FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?', [to_int(get('id')) ?? 0]);
$id = $order['id'];
$items = Db::all('SELECT product_id, product_name, unit_price_gr, quantity FROM order_items WHERE order_id = ?', [$id]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newStatus = post('status');
    // "zrealizowane" i "anulowane" są końcowe; nowy status tylko z białej listy.
    if (in_array($order['status'], FINAL_STATUSES, true) || !in_array($newStatus, ORDER_STATUSES, true)) {
        redirect("/panel/zamowienie?id=$id", 'Tego zamówienia nie można już zmienić albo wybrano nieznany status.', 'error');
    }
    $pdo = Db::pdo();
    $pdo->beginTransaction();
    // Warunek na stary status: gdy ktoś zmienił go w międzyczasie (np. dwa kliknięcia „anuluj”), nic się nie stanie.
    $changed = Db::run('UPDATE orders SET status = ? WHERE id = ? AND status = ?', [$newStatus, $id, $order['status']])->rowCount();
    if ($changed === 1 && $newStatus === 'anulowane') {
        // Anulowanie zwraca towar na stan, w tej samej transakcji co zmiana statusu.
        foreach ($items as $item) {
            Db::run('UPDATE products SET stock = stock + ? WHERE id = ?', [$item['quantity'], $item['product_id']]);
        }
    }
    $pdo->commit();
    if ($changed !== 1) {
        redirect("/panel/zamowienie?id=$id", 'Status bez zmian.', 'error');
    }
    $sent = Mailer::send($order['email'], "Zamówienie nr $id: $newStatus", "Twoje zamówienie nr $id ma nowy status: $newStatus.\n"
        . 'Szczegóły: ' . CONFIG['base_url'] . "/zamowienie?id=$id");
    redirect("/panel/zamowienie?id=$id", "Status zmieniony na „{$newStatus}”." . ($sent ? ' Klient dostał maila.' : ' Nie udało się wysłać maila do klienta.'));
}

$title = 'Panel: zamówienie nr ' . $id;
require ROOT . '/templates/header.php';
?>
<p class="subnav"><a href="/panel/zamowienia">Zamówienia</a> · <a href="/panel/produkty">Produkty</a></p>
<h1>Zamówienie nr <?= e($id) ?></h1>
<p>Klient: <?= e($order['email']) ?></p>
<?php require ROOT . '/templates/order-details.php' ?>
<?php if (in_array($order['status'], FINAL_STATUSES, true)): ?>
  <p class="muted">Status „<?= e($order['status']) ?>” jest końcowy, nie można go już zmienić.</p>
<?php else: ?>
  <form method="post" class="inline-form">
    <?= csrf_field() ?>
    <?= select('Nowy status', 'status', array_combine(ORDER_STATUSES, ORDER_STATUSES), $order['status']) ?>
    <button>Zmień status</button>
  </form>
  <p class="muted">Anulowanie zwraca towar na stan magazynu. Klient dostaje maila o każdej zmianie.</p>
<?php endif ?>
<?php require ROOT . '/templates/footer.php';
