<?php declare(strict_types=1);
// Wspólny początek każdej strony: <head>, logo, menu zależne od roli i komunikaty jednorazowe.
// Strona przed dołączeniem ustawia zmienną $title.

$navUser = Auth::user();
$messages = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · Caffè Kavka</title>
  <link rel="icon" href="/img/kavka.svg" type="image/svg+xml"><link rel="stylesheet" href="/css/style.css">
</head>
<body>
<header class="site-header">
  <a class="brand" href="/"><img src="/img/kavka.svg" alt="" width="52" height="52"><span>Caffè Kavka</span></a>
  <nav class="nav">
    <a href="/katalog">Sklep</a> <a href="/o-nas">O nas</a> <a href="/kontakt">Kontakt</a>
    <a href="/koszyk">Koszyk (<?= e(Cart::count()) ?>)</a>
    <?php if ($navUser === null): ?>
      <a href="/logowanie">Zaloguj się</a>
    <?php else: ?>
      <a href="/zamowienia">Zamówienia</a> <a href="/konto">Konto</a>
      <?php if ($navUser['role'] !== 'klient'): ?><a href="/panel/zamowienia">Panel</a><?php endif ?>
      <?php if ($navUser['role'] === 'admin'): ?><a href="/admin/uzytkownicy">Użytkownicy</a><?php endif ?>
      <form method="post" action="/wyloguj"><?= csrf_field() ?><button class="link">Wyloguj</button></form>
    <?php endif ?>
  </nav>
</header>
<main>
<?php foreach ($messages as $message): ?>
  <p class="flash flash-<?= e($message['type']) ?>"><?= e($message['text']) ?></p>
<?php endforeach ?>
