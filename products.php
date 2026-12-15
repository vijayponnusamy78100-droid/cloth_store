<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function sz_product_image(array $product): string
{
    $image = trim((string)($product['image'] ?? ''));
    if ($image !== '' && filter_var($image, FILTER_VALIDATE_URL) && in_array(parse_url($image, PHP_URL_SCHEME), ['http', 'https'], true)) {
        return $image;
    }
    if ($image !== '' && is_file(__DIR__ . '/images/' . basename($image))) {
        return 'images/' . rawurlencode(basename($image));
    }

    $category = strtolower((string)($product['category'] ?? ''));
    if (str_contains($category, 'women') || str_contains($category, 'dress') || str_contains($category, 'top')) {
        return 'https://images.unsplash.com/photo-1539109136881-3be0616acf4b?auto=format&fit=crop&w=900&q=85';
    }
    if (str_contains($category, 'denim') || str_contains($category, 'jean')) {
        return 'https://images.unsplash.com/photo-1542272604-787c3835535d?auto=format&fit=crop&w=900&q=85';
    }
    return 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=900&q=85';
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_to_cart') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(400);
        exit('Invalid request. Refresh the page and try again.');
    }

    $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    if ($productId && $productId > 0) {
        $stmt = $conn->prepare('SELECT stock FROM products WHERE id = ?');
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $stmt->bind_result($stock);
        $found = $stmt->fetch();
        $stmt->close();

        if ($found && (int)$stock > 0) {
            $currentQuantity = (int)($_SESSION['cart'][$productId] ?? 0);
            $_SESSION['cart'][$productId] = min($currentQuantity + 1, (int)$stock);
            $_SESSION['flash'] = 'Added to your bag successfully.';
        } else {
            $_SESSION['flash'] = 'Sorry, this item is currently out of stock.';
        }
    }
    header('Location: products.php');
    exit;
}

$search = trim((string)($_GET['q'] ?? ''));
$category = trim((string)($_GET['category'] ?? ''));

$sql = 'SELECT id, name, category, price, image, description, stock FROM products WHERE 1=1';
$params = [];
$types = '';
if ($search !== '') {
    $sql .= ' AND (name LIKE ? OR category LIKE ?)';
    $term = '%' . $search . '%';
    $params[] = $term;
    $params[] = $term;
    $types .= 'ss';
}
if ($category !== '') {
    $sql .= ' AND category = ?';
    $params[] = $category;
    $types .= 's';
}
$sql .= ' ORDER BY id DESC';
$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$products = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$categories = [];
$categoryResult = $conn->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category <> '' ORDER BY category");
if ($categoryResult) {
    while ($row = $categoryResult->fetch_assoc()) {
        $categories[] = $row['category'];
    }
}
$cartCount = array_sum($_SESSION['cart']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop All | StyleZone</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="index.php">STYLE<span>ZONE.</span></a>
    <nav class="main-nav">
        <a href="index.php">Home</a>
        <a class="active" href="products.php">Shop</a>
        <a href="cart.php">Bag <span class="cart-count"><?= (int)$cartCount ?></span></a>
        <?php if (!empty($_SESSION['user_id'])): ?>
            <span class="nav-user">Hi, <?= htmlspecialchars((string)($_SESSION['user_name'] ?? 'Customer')) ?></span>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
        <?php endif; ?>
    </nav>
</header>
<main class="page-shell">
    <section class="page-hero page-hero-shop">
        <div>
            <span class="eyebrow">THE STYLEZONE EDIT</span>
            <h1>Find your<br><em>everyday favourite.</em></h1>
            <p>Thoughtful essentials, fresh fits and pieces made to move with you.</p>
        </div>
        <img src="https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=1200&q=85" alt="Fashion collection">
    </section>

    <section class="section-block">
        <div class="section-heading section-heading-left">
            <div><span class="eyebrow">CURATED FOR YOU</span><h2>Shop the collection</h2></div>
            <p><?= count($products) ?> item<?= count($products) === 1 ? '' : 's' ?> to explore</p>
        </div>

        <?php if ($flash): ?><div class="notice notice-success"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

        <form class="shop-toolbar" method="GET" action="products.php">
            <label class="search-field"><span class="sr-only">Search products</span><input type="search" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search shirts, dresses, denim..."><button type="submit" class="icon-button" aria-label="Search">⌕</button></label>
            <select name="category" aria-label="Filter by category" onchange="this.form.submit()">
                <option value="">All categories</option>
                <?php foreach ($categories as $itemCategory): ?>
                    <option value="<?= htmlspecialchars($itemCategory) ?>" <?= $category === $itemCategory ? 'selected' : '' ?>><?= htmlspecialchars($itemCategory) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($search !== '' || $category !== ''): ?><a class="text-link" href="products.php">Clear filters</a><?php endif; ?>
        </form>

        <?php if ($products): ?>
            <div class="catalog-grid">
                <?php foreach ($products as $product): ?>
                    <article class="catalog-card">
                        <a class="catalog-image" href="product_details.php?id=<?= (int)$product['id'] ?>">
                            <img src="<?= htmlspecialchars(sz_product_image($product)) ?>" alt="<?= htmlspecialchars($product['name']) ?>" loading="lazy">
                            <?php if ((int)$product['stock'] < 1): ?><span class="image-label">Sold out</span><?php else: ?><span class="image-label">StyleZone pick</span><?php endif; ?>
                        </a>
                        <div class="catalog-info">
                            <span class="product-category"><?= htmlspecialchars($product['category'] ?: 'Collection') ?></span>
                            <h3><a href="product_details.php?id=<?= (int)$product['id'] ?>"><?= htmlspecialchars($product['name']) ?></a></h3>
                            <div class="catalog-bottom">
                                <strong>₹<?= number_format((float)$product['price'], 2) ?></strong>
                                <form method="POST" action="products.php">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="action" value="add_to_cart">
                                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                                    <button class="small-add-button" type="submit" <?= (int)$product['stock'] < 1 ? 'disabled' : '' ?>><?= (int)$product['stock'] < 1 ? 'Sold out' : 'Add to bag +' ?></button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state"><span class="empty-icon">✦</span><h3>No products found</h3><p>Try another search or clear your filters.</p><a class="button button-dark" href="products.php">View all products</a></div>
        <?php endif; ?>
    </section>
</main>
<footer class="site-footer"><a class="brand" href="index.php">STYLE<span>ZONE.</span></a><p>Wear what feels like you.</p><small>© <?= date('Y') ?> StyleZone. All rights reserved.</small></footer>
</body>
</html>
