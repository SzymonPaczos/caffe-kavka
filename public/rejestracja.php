<?php declare(strict_types=1);
// Rejestracja klienta z walidacją i aktywacją konta przez link w mailu. Dostęp: goście.
require __DIR__ . '/../src/bootstrap.php';

if (Auth::user() !== null) {
    redirect('/konto');
}

$form = ['email' => ''];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = form_values(['email', ...PERSON_FIELDS]);
    $errors = validate_person($form, false);
    $passwordError = password_error(post('password', false), post('password2', false));
    if ($passwordError !== null) {
        $errors['password'] = $passwordError;
    }
    if (!isset($errors['email']) && Db::one('SELECT id FROM users WHERE email = ?', [$form['email']]) !== null) {
        $errors['email'] = 'Konto z tym adresem już istnieje. Zaloguj się.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errors === []) {
    // Token z random_bytes trafia tylko do maila; w bazie zapisujemy jego skrót SHA-256.
    // Kto wykradnie bazę, nie dostanie działającego linku.
    $token = bin2hex(random_bytes(32));
    Db::run('INSERT INTO users (email, password_hash, first_name, last_name, phone, street, postal_code, city,
        activation_token_hash, activation_expires_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW() + INTERVAL 24 HOUR)',
        [$form['email'], password_hash(post('password', false), PASSWORD_DEFAULT), $form['first_name'], $form['last_name'],
        $form['phone'], $form['street'], $form['postal_code'], $form['city'], hash('sha256', $token)]);
    $link = CONFIG['base_url'] . '/aktywacja?token=' . $token;
    $sent = Mailer::send($form['email'], 'Aktywuj konto w Caffè Kavka',
        "Dziękujemy za założenie konta. Aby je aktywować, otwórz link:\n$link\n\nLink jest ważny 24 godziny i działa jeden raz.");
    if (!$sent) {
        redirect('/logowanie', 'Konto założone, ale nie udało się wysłać maila. Napisz do nas, aktywujemy je ręcznie.', 'error');
    }
    redirect('/logowanie', 'Konto założone. Sprawdź pocztę i kliknij link aktywacyjny (ważny 24 godziny).');
}

$title = 'Załóż konto';
require ROOT . '/templates/header.php';
?>
<h1>Załóż konto</h1>
<form method="post" class="stack narrow">
  <?= csrf_field() ?>
  <?= field('E-mail', 'email', $form, $errors, 'email') ?>
  <?php require ROOT . '/templates/person-fields.php' ?>
  <?= field('Hasło (co najmniej 10 znaków)', 'password', [], $errors, 'password') ?>
  <?= field('Powtórz hasło', 'password2', [], $errors, 'password') ?>
  <button>Załóż konto</button>
</form>
<p>Masz już konto? <a href="/logowanie">Zaloguj się</a>.</p>
<?php require ROOT . '/templates/footer.php';
