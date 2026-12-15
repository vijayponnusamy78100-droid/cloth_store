<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/config/db.php';
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

function sz_cart_image(array $product): string
{
    $image = trim((string)($product['image'] ?? ''));
    if ($image !== '' && filter_var($image, FILTER_VALIDATE_URL) && in_array(parse_url($image, PHP_URL_SCHEME), ['http', 'https'], true)) return $image;
    if ($image !== '' && is_file(__DIR__ . '/images/' . basename($image))) return 'images/' . rawurlencode(basename($image));
    $category = strtolower((string)($product['category'] ?? ''));
    if (str_contains($category, 'women') || str_contains($category, 'dress') || str_contains($category, 'top')) return 'https://images.unsplash.com/photo-1539109136881-3be0616acf4b?auto=format&fit=crop&w=500&q=80';
    if (str_contains($category, 'denim') || str_contains($category, 'jean')) return 'https://images.unsplash.com/photo-1542272604-787c3835535d?auto=format&fit=crop&w=500&q=80';
    return 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=500&q=80';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(400);
        exit('Invalid request. Refresh the page and try again.');
    }
    $action = (string)($_POST['action'] ?? '');
    $id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        $_SESSION['flash'] = 'Your bag is now empty.';
    } elseif ($id && $id > 0 && $action === 'remove') {
        unset($_SESSION['cart'][$id]);
        $_SESSION['flash'] = 'Item removed from your bag.';
    } elseif ($id && $id > 0 && $action === 'update') {
        $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
        $stmt = $conn->prepare('SELECT stock FROM products WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->bind_result($stock);
        $found = $stmt->fetch();
        $stmt->close();
        if (!$found || !$quantity || $quantity < 1 || (int)$stock < 1) {
            unset($_SESSION['cart'][$id]);
        } else {
            $_SESSION['cart'][$id] = min($quantity, (int)$stock);
        }
        $_SESSION['flash'] = 'Your bag has been updated.';
    }
    header('Location: cart.php');
    exit;
}

$items = [];
$total = 0.0;
foreach ($_SESSION['cart'] as $id => $quantity) {
    $id = (int)$id;
    $quantity = (int)$quantity;
    $stmt = $conn->prepare('SELECT id, name, category, price, image, stock FROM products WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    $stmt->close();
    if (!$product || (int)$product['stock'] < 1) {
        unset($_SESSION['cart'][$id]);
        continue;
    }
    $quantity = max(1, min($quantity, (int)$product['stock']));
    $_SESSION['cart'][$id] = $quantity;
    $product['quantity'] = $quantity;
    $product['subtotal'] = (float)$product['price'] * $quantity;
    $total += $product['subtotal'];
    $items[] = $product;
}
$cartCount = array_sum($_SESSION['cart']);
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Bag | StyleZone</title><link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="index.php">STYLE<span>ZONE.</span></a>
    <nav class="main-nav"><a href="index.php">Home</a><a href="products.php">Shop</a><a class="active" href="cart.php">Bag <span class="cart-count"><?= (int)$cartCount ?></span></a><?php if (!empty($_SESSION['user_id'])): ?><a href="logout.php">Logout</a><?php else: ?><a href="login.php">Login</a><?php endif; ?></nav>
</header>
<main class="page-shell narrow-shell">
    <section class="simple-page-heading"><span class="eyebrow">YOUR STYLE PICKS</span><h1>Your shopping bag</h1><p>Review your pieces before you make them yours.</p></section>
    <?php if ($flash): ?><div class="notice notice-success"><?= htmlspecialchars($flash) ?></div><?php endif; ?>
    <?php if ($items): ?>
        <div class="cart-layout">
            <section class="cart-list">
                <?php foreach ($items as $item): ?>
                    <article class="cart-line">
                        <img class="cart-thumb" src="<?= htmlspecialchars(sz_cart_image($item)) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                        <div class="cart-product-copy"><span class="product-category"><?= htmlspecialchars($item['category'] ?: 'Collection') ?></span><h3><?= htmlspecialchars($item['name']) ?></h3><p>₹<?= number_format((float)$item['price'], 2) ?> each</p>
                            <form class="quantity-row" method="POST" action="cart.php">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                                <label for="qty-<?= (int)$item['id'] ?>">Qty</label><input id="qty-<?= (int)$item['id'] ?>" type="number" name="quantity" min="1" max="<?= (int)$item['stock'] ?>" value="<?= (int)$item['quantity'] ?>"><button class="text-button" type="submit">Update</button>
                            </form>
                        </div>
                        <div class="cart-line-end"><strong>₹<?= number_format((float)$item['subtotal'], 2) ?></strong><form method="POST" action="cart.php"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>"><button class="remove-button" type="submit">Remove</button></form></div>
                    </article>
                <?php endforeach; ?>
            </section>
            <aside class="order-summary"><span class="eyebrow">ORDER SUMMARY</span><h2>Bag total</h2><div class="summary-row"><span>Subtotal</span><strong>₹<?= number_format($total, 2) ?></strong></div><div class="summary-row"><span>Shipping</span><span>Calculated at checkout</span></div><div class="summary-total"><span>Total</span><strong>₹<?= number_format($total, 2) ?></strong></div><p class="summary-note">Taxes and delivery charges, if any, will be confirmed before placing an order.</p><a class="button button-dark button-wide" href="products.php">Continue shopping</a><form method="POST" action="cart.php" class="clear-cart-form"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="clear"><button type="submit" class="text-button">Clear bag</button></form></aside>
        </div>
    <?php else: ?>
        <section class="empty-state"><div class="empty-icon">♡</div><h2>Your bag is waiting</h2><p>You haven't added anything yet. Explore the collection and find something you love.</p><a class="button button-dark" href="products.php">Explore the collection</a></section>
    <?php endif; ?>
</main>
<footer class="site-footer"><a class="brand" href="index.php">STYLE<span>ZONE.</span></a><p>Wear what feels like you.</p><small>© <?= date('Y') ?> StyleZone. All rights reserved.</small></footer>
</body>
</html>
