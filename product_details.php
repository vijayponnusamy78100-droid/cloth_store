<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/config/db.php';
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) { http_response_code(404); exit('Product not found.'); }
$stmt = $conn->prepare('SELECT id, name, category, price, image, description, stock FROM products WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$product) { http_response_code(404); exit('Product not found.'); }

$image = trim((string)($product['image'] ?? ''));
if ($image !== '' && filter_var($image, FILTER_VALIDATE_URL) && in_array(parse_url($image, PHP_URL_SCHEME), ['http', 'https'], true)) {
    $imageUrl = $image;
} elseif ($image !== '' && is_file(__DIR__ . '/images/' . basename($image))) {
    $imageUrl = 'images/' . rawurlencode(basename($image));
} else {
    $category = strtolower((string)($product['category'] ?? ''));
    $imageUrl = (str_contains($category, 'women') || str_contains($category, 'dress') || str_contains($category, 'top'))
        ? 'https://images.unsplash.com/photo-1539109136881-3be0616acf4b?auto=format&fit=crop&w=1100&q=85'
        : 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=1100&q=85';
}
$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) { http_response_code(400); exit('Invalid request. Refresh and try again.'); }
    if ((int)$product['stock'] > 0) {
        $_SESSION['cart'][$id] = min(((int)($_SESSION['cart'][$id] ?? 0)) + 1, (int)$product['stock']);
        $_SESSION['flash'] = 'Added to your bag successfully.';
    }
    header('Location: product_details.php?id=' . $id);
    exit;
}
$cartCount = array_sum($_SESSION['cart']);
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title><?= htmlspecialchars($product['name']) ?> | StyleZone</title><link rel="stylesheet" href="css/style.css"></head>
<body>
<header class="site-header"><a class="brand" href="index.php">STYLE<span>ZONE.</span></a><nav class="main-nav"><a href="index.php">Home</a><a href="products.php">Shop</a><a href="cart.php">Bag <span class="cart-count"><?= (int)$cartCount ?></span></a><a href="login.php">Login</a></nav></header>
<main class="page-shell"><div class="breadcrumb"><a href="index.php">Home</a> / <a href="products.php">Shop</a> / <?= htmlspecialchars($product['name']) ?></div><section class="detail-layout"><div class="detail-image"><img src="<?= htmlspecialchars($imageUrl) ?>" alt="<?= htmlspecialchars($product['name']) ?>"></div><div class="detail-copy"><span class="eyebrow"><?= htmlspecialchars($product['category'] ?: 'STYLEZONE COLLECTION') ?></span><h1><?= htmlspecialchars($product['name']) ?></h1><p class="detail-price">₹<?= number_format((float)$product['price'], 2) ?></p><p class="detail-description"><?= nl2br(htmlspecialchars($product['description'] ?: 'A versatile StyleZone pick designed to make everyday dressing feel effortless.')) ?></p><p class="stock-note"><?= (int)$product['stock'] > 0 ? 'In stock · ' . (int)$product['stock'] . ' available' : 'Currently out of stock' ?></p><form method="POST"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"><button class="button button-dark button-wide" type="submit" <?= (int)$product['stock'] < 1 ? 'disabled' : '' ?>><?= (int)$product['stock'] < 1 ? 'Sold out' : 'Add to bag' ?></button></form><a class="text-link detail-back" href="products.php">← Back to the collection</a></div></section></main>
<footer class="site-footer"><a class="brand" href="index.php">STYLE<span>ZONE.</span></a><small>© <?= date('Y') ?> StyleZone. All rights reserved.</small></footer></body></html>
