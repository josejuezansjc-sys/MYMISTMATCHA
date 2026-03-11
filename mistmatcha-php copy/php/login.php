<?php
// php/login.php
require_once __DIR__ . '/../php/config.php';

// Already logged in → go to dashboard
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/php/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $identifier = trim($_POST['username'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($identifier === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } else {
        // Find user by username OR email
        $stmt = db()->prepare(
            'SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1'
        );
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Regenerate session to prevent fixation
            session_regenerate_id(true);

            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];

            if ($user['role'] === 'admin') {
                header('Location: ' . BASE_URL . '/admin/admin.php');
            } else {
                header('Location: ' . BASE_URL . '/php/dashboard.php');
            }
            exit;
        } else {
            $error = 'Invalid username / email or password.';
        }
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in – Mist Matcha</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
          integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA=="
          crossorigin="anonymous" referrerpolicy="no-referrer"/>
    <link rel="preconnect" href="https://fonts.googleapis.com">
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
            <h1>Sign in to MistMatcha</h1>
        </div>

        <div class="login-body">

            <?php if ($flash): ?>
                <div class="alert alert-<?= h($flash['type']) ?>" style="
                    padding:12px 16px; border-radius:8px; margin-bottom:18px;
                    background:<?= $flash['type']==='success' ? '#d4edda' : '#f8d7da' ?>;
                    color:<?= $flash['type']==='success' ? '#155724' : '#721c24' ?>;
                    font-size:14px; font-weight:600;">
                    <?= h($flash['msg']) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div style="padding:12px 16px; border-radius:8px; margin-bottom:18px;
                            background:#f8d7da; color:#721c24; font-size:14px; font-weight:600;">
                    <i class="fa-solid fa-circle-exclamation"></i> <?= h($error) ?>
                </div>
            <?php endif; ?>

            <!-- Social buttons (UI only – requires OAuth integration) -->
            <button class="social-btn google-btn" type="button" onclick="alert('Google OAuth requires server-side integration.')">
                <i class="fa-brands fa-google"></i> Sign in with Google
            </button>
            <button class="social-btn apple-btn" type="button" onclick="alert('Apple Sign-In requires server-side integration.')">
                <i class="fa-brands fa-apple"></i> Sign in with Apple
            </button>

            <div class="divider"><span>or</span></div>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= h(csrfToken()) ?>">

                <div class="form-group">
                    <input type="text" name="username" id="username"
                           placeholder="Phone, email, or username"
                           value="<?= h($_POST['username'] ?? '') ?>" required autofocus>
                </div>

                <div class="form-group">
                    <input type="password" name="password" id="password"
                           placeholder="Password" required>
                </div>

                <button type="submit" class="btn-next">Sign In</button>
                <a href="forgot-password.php" class="forgot-password">Forgot password?</a>
            </form>

            <div class="signup-link">
                Don't have an account? <a href="signup.php">Sign up</a>
            </div>

        </div><!-- /login-body -->
    </div><!-- /login-box -->
</div><!-- /login-container -->

</body>
</html>
