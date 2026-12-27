<?php declare(strict_types=1);
// Składanie zamówienia: adres dostawy (podpowiedziany z profilu) i zapis w transakcji. Dostęp: zalogowani.
require __DIR__ . '/../src/bootstrap.php';

$me = Auth::requireRole();
$lines = Cart::lines();
if ($lines === []) {
    redirect('/koszyk', 'Koszyk jest pusty.', 'error');
}
// Podsumowanie, które klient widzi w formularzu: id, ilość i cena każdej pozycji, np. "2x2@6200,4x1@4200".
// Wraca w ukrytym polu; przy zapisie musi się zgadzać z tym, co jest teraz w koszyku i w bazie.
$summary = implode(',', array_map(fn(array $line): string => "{$line['id']}x{$line['quantity']}@{$line['price_gr']}", $lines));

$form = $me;
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = form_values(['first_name', 'last_name', 'street', 'postal_code', 'city']);
    $errors = validate_person($form, true);
    if (post('summary') !== $summary) {
        $errors['summary'] = 'Ceny lub koszyk zmieniły się, sprawdź podsumowanie.';
    }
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
<?php if (isset($errors['summary'])): ?><p class="flash flash-error"><?= e($errors['summary']) ?></p><?php endif ?>
<div class="columns">
  <section class="summary">
    <h2>Do zapłaty: <?= price(Cart::total($lines)) ?></h2>
    <ul>
      <?php foreach ($lines as $line): ?>
        <li><?= e($line['name']) ?>: <?= e($line['quantity']) ?> × <?= price($line['price_gr']) ?></li>
      <?php endforeach ?>
    </ul>
    <p><a href="/koszyk">Zmień koszyk</a></p>
  </section>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <input type="hidden" name="summary" value="<?= e($summary) ?>">
    <h2>Adres dostawy</h2>
    <?= field('Imię', 'first_name', $form, $errors) ?>
    <?= field('Nazwisko', 'last_name', $form, $errors) ?>
    <?= field('Ulica i numer', 'street', $form, $errors) ?>
    <?= field('Kod pocztowy', 'postal_code', $form, $errors) ?>
    <?= field('Miasto', 'city', $form, $errors) ?>
    <button>Zamawiam i płacę przy odbiorze</button>
  </form>
</div>
<?php require ROOT . '/templates/footer.php';
