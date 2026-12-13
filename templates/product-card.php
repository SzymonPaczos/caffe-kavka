<?php declare(strict_types=1);
// Karta produktu w siatce (strona główna i katalog). Wymaga zmiennej $product.
?>
<article class="card">
  <a href="/produkt?id=<?= e($product['id']) ?>">
    <img src="<?= e(product_image($product['image'])) ?>" alt="" width="300" height="300" loading="lazy">
    <h3><?= e($product['name']) ?></h3>
  </a>
  <p class="muted"><?= e($product['origin']) ?></p>
  <p class="price"><?= price($product['price_gr']) ?><?php if ($product['stock'] < 1): ?> <span class="badge">wyprzedane</span><?php endif ?></p>
</article>
