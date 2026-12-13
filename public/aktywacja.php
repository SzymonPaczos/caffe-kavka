<?php declare(strict_types=1);
// Aktywacja konta linkiem z maila. Dostęp: wszyscy (o dostępie decyduje token).
// Link z maila otwiera stronę z przyciskiem, a aktywacja dzieje się dopiero po POST:
// zmiana danych tylko przez POST, a skanery poczty, które same otwierają linki, nie zużyją tokenu.
require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Szukamy po skrócie tokenu. Jedno UPDATE sprawdza ważność i od razu kasuje token (link działa raz).
    $changed = Db::run('UPDATE users SET is_active = 1, activation_token_hash = NULL, activation_expires_at = NULL
        WHERE activation_token_hash = ? AND activation_expires_at > NOW()', [hash('sha256', post('token'))])->rowCount();
    if ($changed !== 1) {
        redirect('/logowanie', 'Link aktywacyjny jest nieprawidłowy, wygasł albo został już użyty.', 'error');
    }
    redirect('/logowanie', 'Konto aktywne. Możesz się zalogować.');
}

$title = 'Aktywacja konta';
require ROOT . '/templates/header.php';
?>
<h1>Aktywacja konta</h1>
<form method="post" class="stack narrow">
  <?= csrf_field() ?>
  <input type="hidden" name="token" value="<?= e(get('token')) ?>">
  <p>Kliknij, aby aktywować konto w Caffè Kavka.</p>
  <button>Aktywuj konto</button>
</form>
<?php require ROOT . '/templates/footer.php';
