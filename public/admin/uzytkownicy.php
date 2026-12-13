<?php declare(strict_types=1);
// Panel administratora: lista użytkowników. Dostęp: tylko admin.
require __DIR__ . '/../../src/bootstrap.php';

Auth::requireRole('admin');
$users = Db::all('SELECT id, email, first_name, last_name, role, is_active, created_at FROM users ORDER BY id');

$title = 'Użytkownicy';
require ROOT . '/templates/header.php';
?>
<h1>Użytkownicy</h1>
<p><a class="button" href="/admin/uzytkownik">Dodaj użytkownika</a></p>
<div class="table-wrap"><table>
  <tr><th>E-mail</th><th>Imię i nazwisko</th><th>Rola</th><th>Aktywny</th><th>Od</th></tr>
  <?php foreach ($users as $user): ?>
    <tr><td><a href="/admin/uzytkownik?id=<?= e($user['id']) ?>"><?= e($user['email']) ?></a></td><td><?= e($user['first_name'] . ' ' . $user['last_name']) ?></td>
      <td><?= e($user['role']) ?></td><td><?= $user['is_active'] ? 'tak' : 'nie' ?></td><td><?= e(substr($user['created_at'], 0, 10)) ?></td></tr>
  <?php endforeach ?>
</table></div>
<?php require ROOT . '/templates/footer.php';
