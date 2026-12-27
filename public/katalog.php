<?php declare(strict_types=1);
// Katalog: filtr kawa/akcesoria, wyszukiwanie po nazwie, sortowanie zapamiętane w ciasteczku i paginacja.
// Dostęp: wszyscy. Pokazujemy tylko produkty widoczne.
require __DIR__ . '/../src/bootstrap.php';

const PER_PAGE = 6;
// Biała lista sortowań: do SQL trafia tekst z tej tablicy, nigdy to, co przyszło w adresie.
$sortSql = ['nazwa' => 'name ASC', 'cena' => 'price_gr ASC, name ASC', 'cena-malejaco' => 'price_gr DESC, name ASC'];
$sortLabels = ['nazwa' => 'Nazwa A-Z', 'cena' => 'Cena rosnąco', 'cena-malejaco' => 'Cena malejąco'];

// Sortowanie z adresu, a gdy go tam nie ma, zapamiętane w ciasteczku. Obie wartości sprawdzamy z białą listą.
$sort = get('sort');
if (!isset($sortSql[$sort])) {
    $sort = is_string($_COOKIE['sort'] ?? null) && isset($sortSql[$_COOKIE['sort']]) ? $_COOKIE['sort'] : 'nazwa';
}
// W ciasteczku tylko klucz z białej listy (nic wrażliwego), ważne 30 dni i tylko dla /katalog.
setcookie('sort', $sort, ['expires' => time() + 30 * 24 * 3600, 'path' => '/katalog', 'httponly' => true, 'samesite' => 'Lax']);

$type = get('typ');
$query = get('q');
$page = to_int(get('strona'), 1, 1000) ?? 1;

// WHERE składamy ze stałych kawałków; wartości od użytkownika idą wyłącznie jako parametry ?.
$where = 'is_visible = 1';
$params = [];
if (in_array($type, PRODUCT_TYPES, true)) {
    $where .= ' AND type = ?';
    $params[] = $type;
}
if ($query !== '') {
    // addcslashes: znaki % i _ z wyszukiwarki mają znaczyć siebie, a nie "dowolny tekst".
    $where .= ' AND name LIKE ?';
    $params[] = '%' . addcslashes($query, '%_\\') . '%';
}

$total = Db::one("SELECT COUNT(*) AS n FROM products WHERE $where", $params)['n'];
$pages = max(1, (int) ceil($total / PER_PAGE));
$offset = ($page - 1) * PER_PAGE;
$products = Db::all("SELECT id, name, origin, price_gr, stock, image FROM products WHERE $where
    ORDER BY {$sortSql[$sort]} LIMIT ? OFFSET ?", [...$params, PER_PAGE, $offset]);

$title = 'Sklep';
require ROOT . '/templates/header.php';
?>
<h1>Sklep</h1>
<form class="filters" method="get" action="/katalog">
  <label>Szukaj <input type="search" name="q" value="<?= e($query) ?>"></label>
  <?= select('Rodzaj', 'typ', ['' => 'wszystko', 'kawa' => 'kawa', 'akcesoria' => 'akcesoria'], $type) ?>
  <?= select('Kolejność', 'sort', $sortLabels, $sort) ?>
  <button>Pokaż</button>
</form>
<?php if ($products === []): ?>
  <p class="empty">Nic tu nie ma. Spróbuj innej nazwy albo rodzaju.</p>
<?php endif ?>
<div class="grid">
  <?php foreach ($products as $product): ?>
    <article class="card">
      <a href="/produkt?id=<?= e($product['id']) ?>">
        <img src="<?= e(product_image($product['image'])) ?>" alt="" width="300" height="300" loading="lazy">
        <h2><?= e($product['name']) ?></h2>
      </a>
      <p class="muted"><?= e($product['origin']) ?></p>
      <p class="price"><?= price($product['price_gr']) ?><?php if ($product['stock'] < 1): ?> <span class="badge">wyprzedane</span><?php endif ?></p>
    </article>
  <?php endforeach ?>
</div>
<?php if ($pages > 1): ?>
  <nav class="pagination" aria-label="Strony katalogu">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
      <a href="/katalog?<?= e(http_build_query(['typ' => $type, 'q' => $query, 'sort' => $sort, 'strona' => $i])) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= e($i) ?></a>
    <?php endfor ?>
  </nav>
<?php endif ?>
<?php require ROOT . '/templates/footer.php';
