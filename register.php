<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/config/db.php';
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        $error = 'Your form session expired. Please refresh and try again.';
    } else {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if ($name === '' || mb_strlen($name) > 100) {
            $error = 'Please enter your name (up to 100 characters).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 8) {
            $error = 'Choose a password with at least 8 characters.';
        } elseif ($password !== $confirm) {
            $error = 'Your passwords do not match.';
        } else {
            $check = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $check->bind_param('s', $email);
            $check->execute();
            $check->store_result();
            $exists = $check->num_rows > 0;
            $check->close();

            if ($exists) {
                $error = 'An account with this email already exists. Please log in.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
                $stmt->bind_param('sss', $name, $email, $hash);
                if ($stmt->execute()) {
                    $stmt->close();
                    $_SESSION['flash'] = 'Your account has been created. Please log in.';
                    header('Location: login.php');
                    exit;
                }
                $stmt->close();
                $error = 'We could not create your account. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Create account | StyleZone</title><link rel="stylesheet" href="css/style.css"></head>
<body>
<header class="site-header"><a class="brand" href="index.php">STYLE<span>ZONE.</span></a><nav class="main-nav"><a href="index.php">Home</a><a href="products.php">Shop</a><a href="cart.php">Bag</a><a href="login.php">Login</a></nav></header>
<main class="auth-page">
    <div class="auth-visual"><img src="https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=1200&q=85" alt="StyleZone fashion collection"><div class="auth-visual-caption"><span>MAKE IT YOURS</span><strong>A style that feels like you.</strong></div></div>
    <section class="auth-panel"><span class="eyebrow">WELCOME TO STYLEZONE</span><h1>Create your account</h1><p class="auth-intro">Join us and keep your favourite looks close.</p>
        <?php if ($error): ?><div class="notice notice-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="POST" action="register.php" class="styled-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            <label>Full name<input type="text" name="name" value="<?= htmlspecialchars((string)($_POST['name'] ?? '')) ?>" placeholder="Your name" maxlength="100" autocomplete="name" required></label>
            <label>Email address<input type="email" name="email" value="<?= htmlspecialchars((string)($_POST['email'] ?? '')) ?>" placeholder="you@example.com" maxlength="150" autocomplete="email" required></label>
            <label>Password<input type="password" name="password" placeholder="At least 8 characters" minlength="8" autocomplete="new-password" required></label>
            <label>Confirm password<input type="password" name="confirm_password" placeholder="Enter your password again" minlength="8" autocomplete="new-password" required></label>
            <button class="button button-dark button-wide" type="submit">Create account</button>
        </form>
        <p class="auth-switch">Already have an account? <a href="login.php">Log in</a></p>
    </section>
</main>
<footer class="site-footer"><a class="brand" href="index.php">STYLE<span>ZONE.</span></a><small>© <?= date('Y') ?> StyleZone. All rights reserved.</small></footer>
</body>
</html>
