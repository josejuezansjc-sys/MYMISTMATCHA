<?php
// php/signup.php
require_once __DIR__ . '/../php/config.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/php/dashboard.php');
    exit;
}

$errors = [];
$values = ['fullname' => '', 'email' => '', 'username' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $fullname  = trim($_POST['fullname']        ?? '');
    $email     = trim($_POST['email']           ?? '');
    $username  = trim($_POST['username']        ?? '');
    $password  = $_POST['password']             ?? '';
    $confirm   = $_POST['confirm_password']     ?? '';

    $values = compact('fullname', 'email', 'username');

    // ── Validation ──────────────────────────────────────────
    if ($fullname === '')                       $errors[] = 'Full name is required.';
    if ($username === '')                       $errors[] = 'Username is required.';
    if (strlen($username) < 3)                 $errors[] = 'Username must be at least 3 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (strlen($password) < 6)                 $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm)                $errors[] = 'Passwords do not match.';

    // Check duplicate username / email
    if (empty($errors)) {
        $stmt = db()->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $errors[] = 'That username or email is already registered.';
        }
    }

    // ── Insert ───────────────────────────────────────────────
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = db()->prepare(
            'INSERT INTO users (fullname, username, email, password_hash) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$fullname, $username, $email, $hash]);

        setFlash('success', 'Account created! Please sign in.');
        header('Location: ' . BASE_URL . '/php/login.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign up – Mist Matcha</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
          integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA=="
          crossorigin="anonymous" referrerpolicy="no-referrer"/>
   preconnect" href="https://fonts <link rel=".googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Montserrat:wght@300;400;600;700&display=swap"
          rel="stylesheet">
    <link rel="stylesheet" href="../css/login-style.css">
</head>
<body>

<div class="login-container">
    <div class="login-box">

        <div class="login-header">
            <img src="../image/logo.png" alt="MistMatcha Logo" class="logo-icon">
            <h1>Create your account</h1>
        </div>

        <div class="login-body">

            <?php if ($errors): ?>
                <div style="padding:12px 16px; border-radius:8px; margin-bottom:18px;
                            background:#f8d7da; color:#721c24; font-size:14px;">
                    <strong><i class="fa-solid fa-circle-exclamation"></i> Please fix the following:</strong>
                    <ul style="margin:8px 0 0 18px; padding:0;">
                        <?php foreach ($errors as $err): ?>
                            <li><?= h($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">

                <div class="form-group">
                    <input type="text" name="fullname" placeholder="Full Name"
                           value="<?= h($values['fullname']) ?>" required>
                </div>

                <div class="form-group">
                    <input type="text" name="username" placeholder="Username"
                           value="<?= h($values['username']) ?>" required>
                </div>

                <div class="form-group">
                    <input type="email" name="email" placeholder="Email"
                           value="<?= h($values['email']) ?>" required>
                </div>

                <div class="form-group">
                    <input type="password" name="password"
                           placeholder="Password (min. 6 characters)" required>
                </div>

                <div class="form-group">
                    <input type="password" name="confirm_password"
                           placeholder="Confirm Password" required>
                </div>

                <button type="submit" class="btn-next">Sign Up</button>
            </form>

            <div class="signup-link">
                Already have an account? <a href="login.php">Sign in</a>
            </div>

        </div><!-- /login-body -->
    </div><!-- /login-box -->
</div><!-- /login-container -->

<script>
// Live password match indicator
const pw  = document.querySelector('[name="password"]');
const cpw = document.querySelector('[name="confirm_password"]');
cpw.addEventListener('input', function () {
    this.style.borderColor = this.value === pw.value ? '#4caf50' : '#ff6b6b';
});
</script>
</body>
</html>
