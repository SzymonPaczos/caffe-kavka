<?php declare(strict_types=1);
// Szczegóły jednego zamówienia klienta. Dostęp: zalogowani, tylko właściciel zamówienia.
require __DIR__ . '/../src/bootstrap.php';

$me = Auth::requireRole();
// Warunek user_id = ? sprawia, że cudze zamówienie wygląda jak nieistniejące (404), nawet gdy ktoś zgadnie numer.
$order = find_or_404('SELECT * FROM orders WHERE id = ? AND user_id = ?', [to_int(get('id')) ?? 0, $me['id']]);
$items = Db::all('SELECT product_name, unit_price_gr, quantity FROM order_items WHERE order_id = ?', [$order['id']]);

$title = 'Zamówienie nr ' . $order['id'];
require ROOT . '/templates/header.php';
?>
<h1>Zamówienie nr <?= e($order['id']) ?></h1>
<?php require ROOT . '/templates/order-details.php' ?>
<p><a href="/zamowienia">Wszystkie zamówienia</a></p>
<?php require ROOT . '/templates/footer.php';
