<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Returns the product's database image URL, a local image, or a category fallback.
 */
function sz_home_image(array $product): string
{
    $image = trim((string)($product['image'] ?? ''));

    // Product SQL may store a complete online image URL.
    if ($image !== '' && filter_var($image, FILTER_VALIDATE_URL)) {
        $scheme = strtolower((string)parse_url($image, PHP_URL_SCHEME));
        if ($scheme === 'https' || $scheme === 'http') {
            return $image;
        }
    }

    // Otherwise, try the local images/ folder.
    if ($image !== '') {
        $filename = basename($image);
        if (is_file(__DIR__ . '/images/' . $filename)) {
            return 'images/' . rawurlencode($filename);
        }
    }

    // Fallback images if the database has no usable image.
    $category = strtolower((string)($product['category'] ?? ''));

    if (strpos($category, 'women') !== false || strpos($category, 'dress') !== false || strpos($category, 'top') !== false) {
        return 'https://images.unsplash.com/photo-1539109136881-3be0616acf4b?auto=format&fit=crop&w=900&q=85';
    }

    if (strpos($category, 'denim') !== false || strpos($category, 'jean') !== false) {
        return 'https://images.unsplash.com/photo-1542272604-787c3835535d?auto=format&fit=crop&w=900&q=85';
    }

    return 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=900&q=85';
}

// Add a product to the session cart.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_to_cart') {
    $postedToken = (string)($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $postedToken)) {
        http_response_code(400);
        exit('Invalid request. Refresh the page and try again.');
    }

    $id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

    if ($id && $id > 0) {
        $stmt = $conn->prepare('SELECT stock FROM products WHERE id = ?');

        if ($stmt) {
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->bind_result($stock);
            $found = $stmt->fetch();
            $stmt->close();

            if ($found && (int)$stock > 0) {
                $currentQuantity = (int)($_SESSION['cart'][$id] ?? 0);
                $_SESSION['cart'][$id] = min($currentQuantity + 1, (int)$stock);
                $_SESSION['flash'] = 'Added to your bag successfully.';
            } else {
                $_SESSION['flash'] = 'This product is currently out of stock.';
            }
        } else {
            $_SESSION['flash'] = 'Unable to add this product right now.';
        }
    }

    header('Location: index.php');
    exit;
}

// Show all products imported into the products table (not just the first 8).
$result = $conn->query(
    'SELECT id, name, category, price, image, description, stock FROM products ORDER BY id DESC'
);

$products = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
$cartCount = array_sum($_SESSION['cart']);
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StyleZone | Wear what feels like you</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="preconnect" href="https://images.unsplash.com">
</head>
<body>

<header class="site-header">
    <a class="brand" href="index.php">STYLE<span>ZONE.</span></a>
    <nav class="main-nav">
        <a class="active" href="index.php">Home</a>
        <a href="products.php">Shop</a>
        <a href="products.php">Collections</a>
        <a href="cart.php">Bag <span class="cart-count"><?= (int)$cartCount ?></span></a>
        <?php if (!empty($_SESSION['user_id'])): ?>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
        <?php endif; ?>
    </nav>
</header>

<main>
    <section class="home-hero">
        <div class="home-hero-copy">
            <span class="eyebrow">THE NEW SEASON EDIT</span>
            <h1>Dress like<br><em>you mean it.</em></h1>
            <p>Easy-to-wear pieces. Confident everyday style. Find the looks that feel unmistakably you.</p>
            <a class="button button-dark" href="products.php">Explore the collection <span>→</span></a>
            <div class="hero-footnote">
                <span>NEW ARRIVALS</span>
                <span>EVERYDAY ESSENTIALS</span>
            </div>
        </div>
        <div class="home-hero-photo">
            <img src="https://images.unsplash.com/photo-1529139574466-a303027c1d8b?auto=format&fit=crop&w=1400&q=90" alt="StyleZone seasonal fashion collection">
            <div class="photo-caption">THE STYLEZONE EDIT <strong>Find your own look.</strong></div>
        </div>
    </section>

    <div class="ticker">
        <span>✦ FRESH FINDS</span>
        <span>✦ EVERYDAY STYLE</span>
        <span>✦ NEW SEASON</span>
        <span>✦ MADE TO BE WORN</span>
    </div>

    <section class="home-category-section">
        <div class="section-intro">
            <span class="eyebrow">A LITTLE SOMETHING FOR EVERYONE</span>
            <h2>Find your kind of style</h2>
            <p>Explore pieces for the moments that make up your day.</p>
        </div>

        <div class="feature-categories">
            <a href="products.php" class="feature-category">
                <img src="https://images.unsplash.com/photo-1516257984-b1b4d707412e?auto=format&fit=crop&w=900&q=85" alt="Men's clothing" loading="lazy">
                <span>THE EVERYDAY EDIT</span>
                <h3>Men's style</h3>
                <b>SHOP NOW ↗</b>
            </a>
            <a href="products.php" class="feature-category">
                <img src="https://images.unsplash.com/photo-1485230895905-ec40ba36b9bc?auto=format&fit=crop&w=900&q=85" alt="Women's clothing" loading="lazy">
                <span>THE NEW CLASSICS</span>
                <h3>Women's style</h3>
                <b>SHOP NOW ↗</b>
            </a>
            <a href="products.php" class="feature-category">
                <img src="https://images.unsplash.com/photo-1542272604-787c3835535d?auto=format&fit=crop&w=900&q=85" alt="Denim collection" loading="lazy">
                <span>THE DENIM EDIT</span>
                <h3>Denim days</h3>
                <b>SHOP NOW ↗</b>
            </a>
        </div>
    </section>

    <section class="home-products-section">
        <div class="section-intro">
            <span class="eyebrow">HANDPICKED FOR YOU</span>
            <h2>Latest from the collection</h2>
            <p>Good pieces. Great combinations. Your next favourite might be right here.</p>
        </div>

        <?php if ($flash): ?>
            <div class="notice notice-success"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($products): ?>
            <div class="home-product-grid">
                <?php foreach ($products as $product): ?>
                    <article class="home-product-card">
                        <a class="home-product-image" href="product_details.php?id=<?= (int)$product['id'] ?>">
                            <img
                                src="<?= htmlspecialchars(sz_home_image($product), ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>"
                                loading="lazy"
                            >
                            <span class="image-label">STYLEZONE PICK</span>
                        </a>

                        <div class="home-product-info">
                            <span class="product-category"><?= htmlspecialchars($product['category'] ?: 'Collection', ENT_QUOTES, 'UTF-8') ?></span>
                            <h3>
                                <a href="product_details.php?id=<?= (int)$product['id'] ?>">
                                    <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </h3>

                            <div class="catalog-bottom">
                                <strong>₹<?= number_format((float)$product['price'], 2) ?></strong>
                                <form method="POST" action="index.php">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="add_to_cart">
                                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                                    <button class="small-add-button" type="submit" <?= (int)$product['stock'] < 1 ? 'disabled' : '' ?>>
                                        <?= (int)$product['stock'] < 1 ? 'Sold out' : 'Add to bag +' ?>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h3>Your collection is just getting started.</h3>
                <p>Add products to your database or admin panel to display them here.</p>
            </div>
        <?php endif; ?>

        <div class="center-action">
            <a class="button button-outline" href="products.php">View all products →</a>
        </div>
    </section>

    <section class="closing-banner">
        <span class="eyebrow">STYLE IS PERSONAL</span>
        <h2>Wear what feels like <em>you.</em></h2>
        <a href="products.php" class="button button-light">Find your look</a>
    </section>
</main>

<footer class="site-footer">
    <a class="brand" href="index.php">STYLE<span>ZONE.</span></a>
    <p>Wear what feels like you.</p>
    <div class="footer-nav">
        <a href="index.php">Home</a>
        <a href="products.php">Shop</a>
        <a href="cart.php">Bag</a>
        <a href="login.php">Account</a>
    </div>
    <small>© <?= date('Y') ?> StyleZone. All rights reserved.</small>
</footer>

</body>
</html>
