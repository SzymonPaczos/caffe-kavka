<?php declare(strict_types=1);
// Składanie zamówienia: adres dostawy (podpowiedziany z profilu) i zapis w transakcji. Dostęp: zalogowani.
require __DIR__ . '/../src/bootstrap.php';

$me = Auth::requireRole();
$lines = Cart::lines();
if ($lines === []) {
    redirect('/koszyk', 'Koszyk jest pusty.', 'error');
}

$form = $me;
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = form_values(['first_name', 'last_name', 'street', 'postal_code', 'city']);
    $errors = validate_person($form, true);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errors === []) {
    // Wszystko albo nic: jeśli czegoś zabraknie, rollBack cofa nagłówek zamówienia i wszystkie zmiany stanów.
    // (Gdyby poleciał wyjątek, transakcja bez commit też zostanie wycofana przy zamknięciu połączenia).
    $pdo = Db::pdo();
    $pdo->beginTransaction();
    Db::run('INSERT INTO orders (user_id, total_gr, ship_name, ship_street, ship_postal_code, ship_city)
        VALUES (?, ?, ?, ?, ?, ?)', [$me['id'], Cart::total($lines), $form['first_name'] . ' ' . $form['last_name'],
        $form['street'], $form['postal_code'], $form['city']]);
    $orderId = (int) $pdo->lastInsertId();
    $missing = null;
    foreach ($lines as $line) {
        // Stan zmniejszamy warunkowo: gdy towaru jest mniej niż trzeba, UPDATE nie zmieni żadnego wiersza.
        // Ceny i nazwy pochodzą z bazy (Cart::lines), nigdy z formularza.
        $changed = Db::run('UPDATE products SET stock = stock - ? WHERE id = ? AND is_visible = 1 AND stock >= ?',
            [$line['quantity'], $line['id'], $line['quantity']])->rowCount();
        if ($changed !== 1) {
            $missing = $line['name'];
            break;
        }
        Db::run('INSERT INTO order_items (order_id, product_id, product_name, unit_price_gr, quantity) VALUES (?, ?, ?, ?, ?)',
            [$orderId, $line['id'], $line['name'], $line['price_gr'], $line['quantity']]);
    }
    if ($missing !== null) {
        $pdo->rollBack();
        redirect('/koszyk', "Zabrakło towaru: $missing. Zamówienie nie zostało złożone, zmień ilość w koszyku.", 'error');
    }
    $pdo->commit();
    Cart::clear();
    Mailer::send($me['email'], "Zamówienie nr $orderId przyjęte", "Dziękujemy za zamówienie nr $orderId na kwotę "
        . price(Cart::total($lines)) . ".\nO każdej zmianie statusu napiszemy osobno.\nSzczegóły: " . CONFIG['base_url'] . "/zamowienie?id=$orderId");
    redirect("/zamowienie?id=$orderId", "Dziękujemy! Zamówienie nr $orderId zostało przyjęte.");
}

$title = 'Zamówienie';
require ROOT . '/templates/header.php';
?>
<h1>Zamówienie</h1>
<div class="columns">
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <h2>Adres dostawy</h2>
    <?= field('Imię', 'first_name', $form, $errors) ?>
    <?= field('Nazwisko', 'last_name', $form, $errors) ?>
    <?= field('Ulica i numer', 'street', $form, $errors) ?>
    <?= field('Kod pocztowy', 'postal_code', $form, $errors) ?>
    <?= field('Miasto', 'city', $form, $errors) ?>
    <button>Zamawiam i płacę przy odbiorze</button>
  </form>
  <section class="summary">
    <h2>Do zapłaty: <?= price(Cart::total($lines)) ?></h2>
    <p><?= e(Cart::count()) ?> szt. w koszyku · <a href="/koszyk">zmień koszyk</a></p>
  </section>
</div>
<?php require ROOT . '/templates/footer.php';
