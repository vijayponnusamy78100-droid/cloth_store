<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/config/db.php';
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$error = '';
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        $error = 'Your form session expired. Please refresh and try again.';
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $stmt = $conn->prepare('SELECT id, name, password_hash FROM users WHERE email = ? LIMIT 1');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->bind_result($userId, $userName, $passwordHash);
            $found = $stmt->fetch();
            $stmt->close();

            if ($found && password_verify($password, $passwordHash)) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$userId;
                $_SESSION['user_name'] = $userName;
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: index.php');
                exit;
            }
            $error = 'The email or password is incorrect.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Log in | StyleZone</title><link rel="stylesheet" href="css/style.css"></head>
<body>
<header class="site-header"><a class="brand" href="index.php">STYLE<span>ZONE.</span></a><nav class="main-nav"><a href="index.php">Home</a><a href="products.php">Shop</a><a href="cart.php">Bag</a><a class="active" href="login.php">Login</a></nav></header>
<main class="auth-page">
    <div class="auth-visual"><img src="https://images.unsplash.com/photo-1529139574466-a303027c1d8b?auto=format&fit=crop&w=1200&q=85" alt="Fashion editorial"><div class="auth-visual-caption"><span>YOUR LOOK. YOUR STORY.</span><strong>Good style starts here.</strong></div></div>
    <section class="auth-panel"><span class="eyebrow">WELCOME BACK</span><h1>Log in to StyleZone</h1><p class="auth-intro">Sign in to pick up where your style left off.</p>
        <?php if ($flash): ?><div class="notice notice-success"><?= htmlspecialchars($flash) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="notice notice-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="POST" action="login.php" class="styled-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            <label>Email address<input type="email" name="email" value="<?= htmlspecialchars((string)($_POST['email'] ?? '')) ?>" placeholder="you@example.com" autocomplete="email" required></label>
            <label>Password<input type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required></label>
            <button class="button button-dark button-wide" type="submit">Log in</button>
        </form>
        <p class="auth-switch">New to StyleZone? <a href="register.php">Create an account</a></p>
    </section>
</main>
<footer class="site-footer"><a class="brand" href="index.php">STYLE<span>ZONE.</span></a><small>© <?= date('Y') ?> StyleZone. All rights reserved.</small></footer>
</body>
</html>
