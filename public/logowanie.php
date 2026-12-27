<?php declare(strict_types=1);
// Logowanie. Dostęp: goście (zalogowany idzie na /konto). Blokada po 5 błędach i sprawdzanie hasła są w src/Auth.php.
require __DIR__ . '/../src/bootstrap.php';

if (Auth::user() !== null) {
    redirect('/konto');
}

$form = ['email' => ''];
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['email'] = post('email');
    $error = Auth::login($form['email'], post('password', false));
    if ($error === null) {
        redirect(Cart::count() > 0 ? '/koszyk' : '/', 'Witaj w Caffè Kavka!');
    }
}

$title = 'Logowanie';
require ROOT . '/templates/header.php';
?>
<h1>Logowanie</h1>
<form method="post" class="stack narrow">
  <?= csrf_field() ?>
  <?php if ($error !== null): ?><p class="flash flash-error"><?= e($error) ?></p><?php endif ?>
  <?= field('E-mail', 'email', $form, [], 'email') ?>
  <?= field('Hasło', 'password', [], [], 'password') ?>
  <button>Zaloguj się</button>
  <p class="muted">Po pięciu nieudanych próbach logowanie na konto jest blokowane na 15 minut.</p>
</form>
<p>Nie masz konta? <a href="/rejestracja">Załóż je</a>.</p>
<?php require ROOT . '/templates/footer.php';
