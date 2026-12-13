<?php declare(strict_types=1);
// Konto: edycja danych i adresu oraz zmiana hasła (z podaniem obecnego). Dostęp: zalogowani.
require __DIR__ . '/../src/bootstrap.php';

$me = Auth::requireRole();
$form = $me;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'profile') {
    $form = form_values(PERSON_FIELDS);
    $errors = validate_person($form, false);
    if ($errors === []) {
        Db::run('UPDATE users SET first_name = ?, last_name = ?, phone = ?, street = ?, postal_code = ?, city = ? WHERE id = ?',
            [$form['first_name'], $form['last_name'], $form['phone'], $form['street'], $form['postal_code'], $form['city'], $me['id']]);
        redirect('/konto', 'Dane zapisane.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'password') {
    $hash = Db::one('SELECT password_hash FROM users WHERE id = ?', [$me['id']])['password_hash'];
    // Obecne hasło chroni przed zmianą hasła przez kogoś, kto dorwał się do otwartej sesji.
    $error = password_error(post('new_password', false), post('new_password2', false));
    if (!password_verify(post('current_password', false), $hash)) {
        $error = 'Obecne hasło jest nieprawidłowe.';
    }
    if ($error === null) {
        Db::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash(post('new_password', false), PASSWORD_DEFAULT), $me['id']]);
        session_regenerate_id(true);
        redirect('/konto', 'Hasło zmienione.');
    }
    $errors['new_password'] = $error;
}

$title = 'Konto';
require ROOT . '/templates/header.php';
?>
<h1>Konto</h1>
<p class="muted">Zalogowano jako <?= e($me['email']) ?> (<?= e($me['role']) ?>).</p>
<div class="columns">
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <h2>Dane i adres</h2>
    <?php require ROOT . '/templates/person-fields.php' ?>
    <button name="action" value="profile">Zapisz dane</button>
  </form>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <h2>Zmiana hasła</h2>
    <?= field('Obecne hasło', 'current_password', [], [], 'password') ?>
    <?= field('Nowe hasło (co najmniej 10 znaków)', 'new_password', [], $errors, 'password') ?>
    <?= field('Powtórz nowe hasło', 'new_password2', [], [], 'password') ?>
    <button name="action" value="password">Zmień hasło</button>
  </form>
</div>
<?php require ROOT . '/templates/footer.php';
