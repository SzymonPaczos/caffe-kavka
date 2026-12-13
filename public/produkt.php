<?php declare(strict_types=1);
// Karta produktu: opis, cena, stan i dodanie do koszyka. Dostęp: wszyscy, tylko produkty widoczne.
require __DIR__ . '/../src/bootstrap.php';

$product = find_or_404('SELECT * FROM products WHERE id = ? AND is_visible = 1', [to_int(get('id')) ?? 0]);

$title = $product['name'];
require ROOT . '/templates/header.php';
?>
<article class="product">
  <img src="<?= e(product_image($product['image'])) ?>" alt="<?= e($product['name']) ?>" width="480" height="480">
  <div>
    <p class="muted"><?= $product['type'] === 'kawa' ? 'Kawa' : 'Akcesoria' ?><?php if ($product['origin'] !== ''): ?> · <?= e($product['origin']) ?><?php endif ?></p>
    <h1><?= e($product['name']) ?></h1>
    <p><?= nl2br(e($product['description'])) ?></p>
    <p class="price"><?= price($product['price_gr']) ?></p>
    <?php if ($product['stock'] > 0): ?>
      <form method="post" action="/koszyk" class="inline-form">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($product['id']) ?>">
        <label>Ilość <input type="number" name="qty" value="1" min="1" max="<?= e(min($product['stock'], Cart::MAX_QTY)) ?>"></label>
        <button name="action" value="add">Do koszyka</button>
      </form>
      <p class="muted">W magazynie: <?= e($product['stock']) ?> szt.</p>
    <?php else: ?>
      <p><span class="badge">Chwilowo wyprzedane</span></p>
    <?php endif ?>
  </div>
</article>
<?php require ROOT . '/templates/footer.php';
