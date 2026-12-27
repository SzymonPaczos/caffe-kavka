<?php declare(strict_types=1);
// Panel administratora: podgląd, dodanie, edycja i usunięcie użytkownika. Dostęp: tylko admin.
// Bez ?id= w adresie strona dodaje nowe konto.
require __DIR__ . '/../../src/bootstrap.php';

$me = Auth::requireRole('admin');

$id = to_int(get('id'));
$form = ['email' => '', 'role' => 'klient', 'is_active' => 1];
if ($id !== null) {
    $form = find_or_404('SELECT id, email, role, first_name, last_name, phone, street, postal_code, city, is_active, created_at,
        (SELECT COUNT(*) FROM orders WHERE user_id = users.id) AS order_count FROM users WHERE id = ?', [$id]);
}
// Admin nie usuwa, nie degraduje i nie dezaktywuje samego siebie. Dzięki temu zawsze zostaje
// co najmniej jeden aktywny administrator: ten, który właśnie jest zalogowany.
$isMe = $id === $me['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id !== null && post('action') === 'delete') {
    if ($isMe) {
        redirect("/admin/uzytkownik?id=$id", 'Nie możesz usunąć własnego konta.', 'error');
    }
    if ($form['order_count'] > 0) {
        // Zamówienia muszą zostać w historii, więc takie konto tylko wyłączamy.
        Db::run('UPDATE users SET is_active = 0 WHERE id = ?', [$id]);
        redirect("/admin/uzytkownik?id=$id", 'Użytkownik ma zamówienia, więc nie został usunięty, tylko dezaktywowany.');
    }
    Db::run('DELETE FROM users WHERE id = ?', [$id]);
    redirect('/admin/uzytkownicy', 'Użytkownik usunięty.');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'save') {
    $form = array_merge($form, form_values(['email', 'role', ...PERSON_FIELDS]));
    $form['is_active'] = post('is_active') === '1' ? 1 : 0;
    $password = post('password', false);
    $errors = validate_person($form, false);
    if (!in_array($form['role'], ROLES, true)) {
        $errors['role'] = 'Wybierz rolę z listy.';
    }
    if ($isMe && ($form['role'] !== 'admin' || $form['is_active'] !== 1)) {
        $errors['role'] = 'Nie możesz odebrać sobie roli administratora ani wyłączyć własnego konta.';
    }
    // Nowe konto musi mieć hasło; przy edycji puste pole znaczy „bez zmiany”.
    // Własne hasło admin zmienia na stronie „Konto”, podając obecne, więc tu każde przesłane hasło jest błędem.
    $passwordError = $isMe ? 'Własne hasło zmienisz na stronie „Konto”, podając obecne.' : password_error($password, post('password2', false));
    if (($id === null || $password !== '') && $passwordError !== null) {
        $errors['password'] = $passwordError;
    }
    if (!isset($errors['email']) && Db::one('SELECT id FROM users WHERE email = ? AND id <> ?', [$form['email'], $id ?? 0]) !== null) {
        $errors['email'] = 'Ten adres ma już inne konto.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'save' && $errors === []) {
    // Skrót hasła liczymy raz i zapisujemy w tym samym INSERT albo UPDATE (ostatni parametr). Puste pole przy edycji
    // daje null, a COALESCE w UPDATE zostawia wtedy dotychczasowy skrót.
    $params = [$form['email'], $form['role'], $form['first_name'], $form['last_name'], $form['phone'], $form['street'],
        $form['postal_code'], $form['city'], $form['is_active'], $password === '' ? null : password_hash($password, PASSWORD_DEFAULT)];
    if ($id === null) {
        Db::run('INSERT INTO users (email, role, first_name, last_name, phone, street, postal_code, city, is_active, password_hash)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', $params);
        $id = (int) Db::pdo()->lastInsertId();
    } else {
        // Zapis przez admina zdejmuje blokadę logowania i unieważnia link aktywacyjny:
        // o aktywności konta decyduje odtąd administrator.
        Db::run('UPDATE users SET email = ?, role = ?, first_name = ?, last_name = ?, phone = ?, street = ?, postal_code = ?, city = ?,
            is_active = ?, password_hash = COALESCE(?, password_hash), failed_logins = 0, locked_until = NULL,
            activation_token_hash = NULL, activation_expires_at = NULL WHERE id = ?', [...$params, $id]);
    }
    redirect("/admin/uzytkownik?id=$id", 'Zapisano.');
}

$title = $id === null ? 'Nowy użytkownik' : 'Użytkownik: ' . $form['email'];
require ROOT . '/templates/header.php';
?>
<p class="subnav"><a href="/admin/uzytkownicy">Wszyscy użytkownicy</a></p>
<h1><?= e($title) ?></h1>
<?php if ($id !== null): ?>
  <p class="muted">Konto od <?= e(substr($form['created_at'], 0, 10)) ?>, zamówień: <?= e($form['order_count']) ?>.</p>
<?php endif ?>
<div class="columns">
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <?= field('E-mail', 'email', $form, $errors, 'email') ?>
    <?= select('Rola', 'role', array_combine(ROLES, ROLES), $form['role'], $errors) ?>
    <?php require ROOT . '/templates/person-fields.php' ?>
    <label class="check"><input type="checkbox" name="is_active" value="1"<?= $form['is_active'] ? ' checked' : '' ?>> Konto aktywne</label>
    <?php if ($isMe): ?>
      <p class="muted">Własne hasło zmienisz na stronie <a href="/konto">Konto</a>, podając obecne.<?= field_error($errors, 'password') ?></p>
    <?php else: ?>
      <?= field($id === null ? 'Hasło (co najmniej 10 znaków)' : 'Nowe hasło (puste = bez zmiany)', 'password', [], $errors, 'password') ?>
      <?= field('Powtórz hasło', 'password2', [], [], 'password') ?>
    <?php endif ?>
    <button name="action" value="save">Zapisz</button>
  </form>
  <?php if ($id !== null && !$isMe): ?>
    <section>
      <form method="post"><?= csrf_field() ?><button name="action" value="delete" class="danger">Usuń użytkownika</button></form>
      <p class="muted">Konto z zamówieniami zostanie tylko dezaktywowane.</p>
    </section>
  <?php endif ?>
</div>
<?php require ROOT . '/templates/footer.php';
