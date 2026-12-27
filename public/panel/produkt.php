<?php declare(strict_types=1);
// Panel: dodawanie i edycja produktu (ze zdjęciem), ukrywanie i usuwanie. Dostęp: sprzedawca i admin.
// Bez ?id= w adresie strona dodaje nowy produkt.
require __DIR__ . '/../../src/bootstrap.php';

Auth::requireRole('sprzedawca', 'admin');

// Rozszerzenie dla poprawnego zdjęcia albo null. Typ czytamy z zawartości pliku (finfo), a nie z nazwy
// czy nagłówka od przeglądarki, a getimagesize potwierdza, że plik naprawdę jest obrazem.
function image_extension(array $file): ?string {
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024 || getimagesize($file['tmp_name']) === false) {
        return null;
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    return $types[(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name'])] ?? null;
}

$id = to_int(get('id'));
$product = ['name' => '', 'type' => 'kawa', 'description' => '', 'origin' => '', 'price' => '', 'stock' => '0', 'is_visible' => 1, 'image' => null];
if ($id !== null) {
    $product = find_or_404('SELECT * FROM products WHERE id = ?', [$id]);
    $product['price'] = price($product['price_gr'], '');
}
// Stan magazynu z chwili otwarcia formularza: wraca w ukrytym polu, a zapis przejdzie tylko wtedy,
// gdy w bazie jest dalej ten sam (ktoś mógł w tym czasie kupić towar).
$stockSeen = $_SERVER['REQUEST_METHOD'] === 'POST' ? to_int(post('stock_seen'), 0) : $product['stock'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id !== null && post('action') === 'delete') {
    // Produktu z zamówień nie usuwamy, bo historia zamówień musi się zgadzać. Taki produkt można ukryć.
    if (Db::one('SELECT 1 FROM order_items WHERE product_id = ? LIMIT 1', [$id]) !== null) {
        redirect("/panel/produkt?id=$id", 'Ten produkt jest w zamówieniach, więc nie można go usunąć. Odznacz „Widoczny”, aby go ukryć.', 'error');
    }
    Db::run('DELETE FROM products WHERE id = ?', [$id]);
    if ($product['image'] !== null) {
        unlink(ROOT . '/public/uploads/' . $product['image']);
    }
    redirect('/panel/produkty', 'Produkt usunięty.');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'save') {
    // Pola z formularza nadpisują dane produktu; id i nazwa zdjęcia zostają z bazy.
    $product = array_merge($product, form_values(['name', 'type', 'description', 'origin', 'price', 'stock']));
    $product['is_visible'] = post('is_visible') === '1' ? 1 : 0;
    $priceGr = parse_price($product['price']);
    $stock = to_int($product['stock'], 0, 100000);
    if (mb_strlen($product['name']) < 2 || mb_strlen($product['name']) > 120 || mb_strlen($product['origin']) > 120) {
        $errors['name'] = 'Nazwa od 2 do 120 znaków, pochodzenie do 120.';
    }
    if (!in_array($product['type'], PRODUCT_TYPES, true)) {
        $errors['type'] = 'Wybierz rodzaj z listy.';
    }
    if (mb_strlen($product['description']) > 5000) {
        $errors['description'] = 'Opis może mieć najwyżej 5000 znaków.';
    }
    if ($priceGr === null || $priceGr < 1) {
        $errors['price'] = 'Cena w złotych, np. 49,90.';
    }
    if ($stock === null) {
        $errors['stock'] = 'Stan: liczba całkowita od 0 do 100000.';
    }
    $file = $_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE];
    $extension = $file['error'] === UPLOAD_ERR_NO_FILE ? null : image_extension($file);
    if ($file['error'] !== UPLOAD_ERR_NO_FILE && $extension === null) {
        $errors['image'] = 'Zdjęcie musi być plikiem JPG, PNG albo WebP do 2 MB.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'save' && $errors === []) {
    $oldImage = $product['image'];
    if ($extension !== null) {
        // Losowa nazwa: nikt nie narzuci własnej nazwy pliku ani nie nadpisze innego zdjęcia.
        $product['image'] = bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($file['tmp_name'], ROOT . '/public/uploads/' . $product['image'])) {
            throw new RuntimeException('Nie udało się zapisać zdjęcia w public/uploads/ (uprawnienia katalogu?).');
        }
    }
    $params = [$product['name'], $product['type'], $product['description'], $product['origin'], $priceGr, $stock, $product['image'], $product['is_visible']];
    if ($id === null) {
        Db::run('INSERT INTO products (name, type, description, origin, price_gr, stock, image, is_visible) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', $params);
        $id = (int) Db::pdo()->lastInsertId();
    } elseif (Db::run('UPDATE products SET name = ?, type = ?, description = ?, origin = ?, price_gr = ?, stock = ?, image = ?, is_visible = ?
            WHERE id = ? AND stock = ?', [...$params, $id, $stockSeen])->rowCount() !== 1) {
        // Warunek na stan z chwili otwarcia formularza (jak warunek na stary status przy zmianie statusu zamówienia)
        // nie dopasował wiersza: ktoś w tym czasie kupił towar. Nic nie zapisujemy, a nowe zdjęcie,
        // już przeniesione do uploads/, usuwamy.
        if ($extension !== null) {
            unlink(ROOT . '/public/uploads/' . $product['image']);
        }
        redirect("/panel/produkt?id=$id", 'Stan zmienił się w międzyczasie, sprawdź i zapisz ponownie.', 'error');
    }
    // Nowe zdjęcie zastąpiło stare, więc stary plik usuwamy z dysku.
    if ($oldImage !== null && $oldImage !== $product['image']) {
        unlink(ROOT . '/public/uploads/' . $oldImage);
    }
    redirect("/panel/produkt?id=$id", 'Produkt zapisany.');
}

$title = $id === null ? 'Nowy produkt' : 'Edycja: ' . $product['name'];
require ROOT . '/templates/header.php';
?>
<p class="subnav"><a href="/panel/zamowienia">Zamówienia</a> · <a href="/panel/produkty">Produkty</a></p>
<h1><?= e($title) ?></h1>
<div class="columns">
  <form method="post" enctype="multipart/form-data" class="stack">
    <?= csrf_field() ?>
    <input type="hidden" name="stock_seen" value="<?= e($stockSeen) ?>">
    <?= field('Nazwa', 'name', $product, $errors) ?>
    <?= select('Rodzaj', 'type', array_combine(PRODUCT_TYPES, PRODUCT_TYPES), $product['type'], $errors) ?>
    <?= field('Pochodzenie', 'origin', $product, $errors) ?>
    <label>Opis <textarea name="description" rows="6"><?= e($product['description']) ?></textarea><?= field_error($errors, 'description') ?></label>
    <?= field('Cena (zł)', 'price', $product, $errors) ?>
    <?= field('Stan (szt.)', 'stock', $product, $errors, 'number') ?>
    <?= field('Zdjęcie (JPG, PNG albo WebP, do 2 MB)', 'image', [], $errors, 'file') ?>
    <label class="check"><input type="checkbox" name="is_visible" value="1"<?= $product['is_visible'] ? ' checked' : '' ?>> Widoczny w sklepie</label>
    <button name="action" value="save">Zapisz</button>
  </form>
  <section>
    <img class="preview" src="<?= e(product_image($product['image'])) ?>" alt="" width="300" height="300">
    <?php if ($id !== null): ?>
      <form method="post"><?= csrf_field() ?><button name="action" value="delete" class="danger">Usuń produkt</button></form>
    <?php endif ?>
  </section>
</div>
<?php require ROOT . '/templates/footer.php';
