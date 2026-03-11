<?php
// php/dashboard.php
require_once __DIR__ . '/../php/config.php';
requireLogin('/php/login.php');   // redirects if not logged in

$user = currentUser();

// ── Load products from DB ────────────────────────────────────
$products = db()->query('SELECT * FROM products ORDER BY category, id')->fetchAll();
$byCategory = [];
foreach ($products as $p) {
    $byCategory[$p['category']][] = $p;
}

// ── Load user's favorites ────────────────────────────────────
$favStmt = db()->prepare('SELECT product_id FROM favorites WHERE user_id = ?');
$favStmt->execute([$user['id']]);
$favIds = array_column($favStmt->fetchAll(), 'product_id');

// ── Load order history ────────────────────────────────────────
$histStmt = db()->prepare(
    'SELECT o.*, GROUP_CONCAT(p.name ORDER BY p.name SEPARATOR ", ") AS item_names
     FROM orders o
     JOIN order_items oi ON oi.order_id = o.id
     JOIN products p     ON p.id = oi.product_id
     WHERE o.user_id = ?
     GROUP BY o.id
     ORDER BY o.created_at DESC
     LIMIT 10'
);
$histStmt->execute([$user['id']]);
$orders = $histStmt->fetchAll();

// ── AJAX / POST actions ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
    header('Content-Type: application/json');
    verifyCsrf();

    $action = $_POST['action'];

    // Toggle favorite
    if ($action === 'toggle_fav') {
        $pid = (int)($_POST['product_id'] ?? 0);
        $check = db()->prepare('SELECT id FROM favorites WHERE user_id = ? AND product_id = ?');
        $check->execute([$user['id'], $pid]);
        if ($check->fetch()) {
            db()->prepare('DELETE FROM favorites WHERE user_id = ? AND product_id = ?')
               ->execute([$user['id'], $pid]);
            echo json_encode(['status' => 'removed']);
        } else {
            db()->prepare('INSERT INTO favorites (user_id, product_id) VALUES (?, ?)')
               ->execute([$user['id'], $pid]);
            echo json_encode(['status' => 'added']);
        }
        exit;
    }

    // Save profile changes
    if ($action === 'save_profile') {
        $displayName = trim($_POST['display_name'] ?? '');
        $birthdate   = $_POST['birthdate'] ?? null;
        $status      = in_array($_POST['status'] ?? '', ['online','away','busy','offline'])
                       ? $_POST['status'] : 'online';

        db()->prepare(
            'UPDATE users SET display_name = ?, birthdate = ?, status = ? WHERE id = ?'
        )->execute([$displayName ?: null, $birthdate ?: null, $status, $user['id']]);

        echo json_encode(['status' => 'ok']);
        exit;
    }

    // Change username
    if ($action === 'change_username') {
        $newUser = trim($_POST['new_username'] ?? '');
        if (strlen($newUser) < 3) { echo json_encode(['error' => 'Too short']); exit; }
        $chk = db()->prepare('SELECT id FROM users WHERE username = ? AND id != ?');
        $chk->execute([$newUser, $user['id']]);
        if ($chk->fetch()) { echo json_encode(['error' => 'Username already taken']); exit; }
        db()->prepare('UPDATE users SET username = ? WHERE id = ?')->execute([$newUser, $user['id']]);
        $_SESSION['username'] = $newUser;
        echo json_encode(['status' => 'ok', 'username' => $newUser]);
        exit;
    }

    // Change email
    if ($action === 'change_email') {
        $newEmail = trim($_POST['new_email'] ?? '');
        if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) { echo json_encode(['error' => 'Invalid email']); exit; }
        $chk = db()->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $chk->execute([$newEmail, $user['id']]);
        if ($chk->fetch()) { echo json_encode(['error' => 'Email already in use']); exit; }
        db()->prepare('UPDATE users SET email = ? WHERE id = ?')->execute([$newEmail, $user['id']]);
        echo json_encode(['status' => 'ok']);
        exit;
    }

    // Change password
    if ($action === 'change_password') {
        $cur = $_POST['current_password'] ?? '';
        $new = $_POST['new_password']     ?? '';
        $cnf = $_POST['confirm_password'] ?? '';
        if (!password_verify($cur, $user['password_hash'])) { echo json_encode(['error' => 'Current password incorrect']); exit; }
        if (strlen($new) < 6)  { echo json_encode(['error' => 'Password too short']); exit; }
        if ($new !== $cnf)     { echo json_encode(['error' => 'Passwords do not match']); exit; }
        $hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]);
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $user['id']]);
        echo json_encode(['status' => 'ok']);
        exit;
    }

    echo json_encode(['error' => 'Unknown action']);
    exit;
}

// ── Helpers ───────────────────────────────────────────────────
$displayName  = $user['display_name'] ?: $user['username'];
$memberYear   = date('Y', strtotime($user['created_at']));
$age = '—';
if ($user['birthdate']) {
    $bd  = new DateTime($user['birthdate']);
    $now = new DateTime();
    $age = $bd->diff($now)->y . ' years old';
}

function sizeButtons(array $product): string {
    $sizes = [
        ['S', $product['price_s']],
        ['M', $product['price_m']],
        ['L', $product['price_l']],
    ];
    $btns = '';
    foreach ($sizes as $i => [$label, $price]) {
        if ($price === null) continue;
        $active = $i === 0 ? ' active' : '';
        $btns .= '<button class="size-btn' . $active . '" data-price="' . number_format($price, 2) . '">'
               . $label . ' — $' . number_format($price, 2) . '</button>';
    }
    return $btns;
}

function productCard(array $p, array $favIds, bool $mini = false): string {
    $isFav = in_array($p['id'], $favIds);
    $tag   = $p['tag']
        ? '<div class="product-tag">' . htmlspecialchars($p['tag'], ENT_QUOTES) . '</div>' : '';
    $heart = '<button class="mm-fav-btn' . ($isFav ? ' mm-fav-active' : '') . '" '
           . 'data-product-id="' . $p['id'] . '" aria-label="Toggle favorite">'
           . ($isFav ? '<i class="fa-solid fa-heart"></i>' : '<i class="fa-regular fa-heart"></i>')
           . '</button>';

    return '
    <div class="product-card" data-product-id="' . $p['id'] . '">
        <div class="product-img">
            <img src="' . htmlspecialchars($p['image_url'], ENT_QUOTES) . '"
                 alt="' . htmlspecialchars($p['name'], ENT_QUOTES) . '">
            ' . $heart . '
        </div>
        <div class="product-info">
            ' . $tag . '
            <h3 class="product-title">' . htmlspecialchars($p['name'], ENT_QUOTES) . '</h3>
            <p class="product-desc">' . htmlspecialchars($p['description'], ENT_QUOTES) . '</p>
            <p class="size-label">Select Size</p>
            <div class="size-selector">' . sizeButtons($p) . '</div>
            <div class="product-footer">
                <div class="product-price">$' . number_format($p['price_s'], 2) . '</div>
                <button class="btn btn-primary js-add-cart"
                        data-id="' . $p['id'] . '"
                        data-name="' . htmlspecialchars($p['name'], ENT_QUOTES) . '"
                        data-img="' . htmlspecialchars($p['image_url'], ENT_QUOTES) . '">
                    Add to Cart
                </button>
            </div>
        </div>
    </div>';
}

$categoryIcons = [
    'Matcha Originals'     => 'fa-leaf',
    'Flavored Fusions'     => 'fa-wand-magic-sparkles',
    'Classic Coffee Blends'=> 'fa-mug-hot',
];
$categoryBadges = [
    'Matcha Originals'     => 'Pure &amp; Classic',
    'Flavored Fusions'     => 'Bold &amp; Creative',
    'Classic Coffee Blends'=> 'Rich &amp; Roasted',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard – Mist Matcha</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
          integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA=="
          crossorigin="anonymous" referrerpolicy="no-referrer"/>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Montserrat:wght@300;400;600"
          rel=";700&display=swapstylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/dashboard-style.css">
    <link rel="stylesheet" href="../css/dashboard-new.css">

    <style>
        .all-products-wrapper { margin-top: 80px; }
        .all-products-header  { text-align: center; margin-bottom: 60px; }
        .all-products-header .section-title { font-size: 36px; color: var(--coffee-gold); margin-bottom: 12px; }
        .section-divider { width:80px; height:3px; background:linear-gradient(90deg,var(--coffee-gold),transparent); margin:0 auto; border-radius:2px; }
        .product-price { transition: transform .2s ease, opacity .2s ease; }
        .product-price.pop { transform: scale(1.2); opacity:.6; }
        .alert-box { padding:12px 16px; border-radius:8px; margin-bottom:16px; font-size:14px; font-weight:600; }
        .alert-box.success { background:#d4edda; color:#155724; }
        .alert-box.error   { background:#f8d7da; color:#721c24; }
    </style>
</head>
<body>

<!-- ── Header ─────────────────────────────────────────────── -->
<header class="dashboard-header">
    <div class="container header-container">
        <a href="#home" class="logo mm-nav-link">
            <img src="../image/logo.png" alt="MistMatcha Logo" class="logo-icon">
            <div class="logo-text">Mist<span>Matcha</span></div>
        </a>

        <nav>
            <ul>
                <li><a href="#home"     class="mm-nav-link">Home</a></li>
                <li><a href="#products" class="mm-nav-link">Products</a></li>
                <li><a href="#history"  class="mm-nav-link">Purchase History</a></li>
            </ul>
        </nav>

        <div class="nav-buttons">
            <a href="#cart" class="cart-btn mm-nav-link" id="cartBtn">
                <i class="fa-solid fa-shopping-cart"></i>
                <span class="cart-count" id="cartCount" style="display:none;">0</span>
            </a>

            <div class="profile-dropdown">
                <button class="profile-btn" id="profileBtn" onclick="document.getElementById('dropdownMenu').classList.toggle('show');">
                    <span class="mm-header-avatar" id="mmHeaderAvatar">
                        <?php if ($user['avatar_url']): ?>
                            <img src="<?= h($user['avatar_url']) ?>" alt="">
                        <?php else: ?>
                            <i class="fa-solid fa-user" id="mmHeaderIcon"></i>
                        <?php endif; ?>
                    </span>
                    <span id="userName"><?= h($displayName) ?></span>
                    <i class="fa-solid fa-chevron-down"></i>
                </button>

                <div class="dropdown-menu" id="dropdownMenu">
                    <a href="#profile"   class="dropdown-item mm-nav-link"><i class="fa-solid fa-user"></i> My Profile</a>
                    <a href="#settings"  class="dropdown-item mm-nav-link"><i class="fa-solid fa-cog"></i> Settings</a>
                    <a href="#favorites" class="dropdown-item mm-nav-link">
                        <i class="fa-solid fa-heart"></i> Favorites
                        <span class="mm-fav-badge" id="mmDropFavCount"
                              <?= count($favIds) ? '' : 'style="display:none;"' ?>>
                            <?= count($favIds) ?>
                        </span>
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="../php/logout.php" class="dropdown-item">
                        <i class="fa-solid fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- ── Main ───────────────────────────────────────────────── -->
<main class="dashboard-main">

    <!-- HOME -->
    <section id="home" class="dashboard-section active">
        <div class="container">
            <div class="welcome-content">
                <h1>Welcome back, <?= h($displayName) ?>!</h1>
                <p>Manage your account, browse our products, and view your purchase history.</p>
                <div class="dashboard-stats">
                    <div class="stat-card">
                        <i class="fa-solid fa-shopping-cart"></i>
                        <h3>Orders</h3>
                        <p><?= count($orders) ?></p>
                    </div>
                    <div class="stat-card">
                        <i class="fa-solid fa-heart"></i>
                        <h3>Favorites</h3>
                        <p id="homeFavCount"><?= count($favIds) ?></p>
                    </div>
                    <div class="stat-card">
                        <i class="fa-solid fa-star"></i>
                        <h3>Reviews</h3>
                        <p>0</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- PRODUCTS -->
    <section id="products" class="dashboard-section products">
        <div class="container">
            <div class="section-header" style="text-align:center; margin-bottom:40px;">
                <h2 class="section-title">Recommended Products</h2>
                <p class="section-desc">Based on your previous purchases and preferences.</p>
            </div>

            <!-- Recommended: first 3 products -->
            <div class="product-grid">
                <?php foreach (array_slice($products, 0, 3) as $p): ?>
                    <?= productCard($p, $favIds) ?>
                <?php endforeach; ?>
            </div>

            <!-- Full collection by category -->
            <div class="all-products-wrapper">
                <div class="all-products-header">
                    <h2 class="section-title">Our Full Collection</h2>
                    <p class="section-desc">Pick your flavor, choose your size, enjoy every sip.</p>
                </div>

                <?php foreach ($byCategory as $cat => $catProducts): ?>
                    <div class="category-block">
                        <div class="category-label">
                            <i class="fa-solid <?= h($categoryIcons[$cat] ?? 'fa-leaf') ?>"></i>
                            <span><?= h($cat) ?></span>
                            <div class="cat-badge"><?= $categoryBadges[$cat] ?? '' ?></div>
                        </div>
                        <div class="product-grid">
                            <?php foreach ($catProducts as $p): ?>
                                <?= productCard($p, $favIds) ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- PURCHASE HISTORY -->
    <section id="history" class="dashboard-section history">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Purchase History</h2>
                <p class="section-desc">View your past orders and track your matcha journey.</p>
            </div>
            <div class="history-list">
                <?php if ($orders): ?>
                    <?php foreach ($orders as $ord): ?>
                        <div class="history-item">
                            <div class="history-date"><?= date('M d, Y', strtotime($ord['created_at'])) ?></div>
                            <div class="history-details">
                                <h4>Order #<?= $ord['id'] ?></h4>
                                <p><?= h($ord['item_names']) ?></p>
                                <div class="history-status status-<?= h($ord['status']) ?>">
                                    <?= h(ucfirst($ord['status'])) ?>
                                </div>
                            </div>
                            <div class="history-total">$<?= number_format($ord['total'], 2) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color:rgba(255,255,255,.5); text-align:center; padding:60px 0;">
                        No orders yet. Start shopping!
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- CART -->
    <section id="cart" class="dashboard-section cart">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Shopping Cart</h2>
                <p class="section-desc">Review your selected items and proceed to checkout.</p>
            </div>
            <div class="cart-content">
                <div class="cart-items" id="cartItems">
                    <div class="empty-cart">
                        <i class="fa-solid fa-shopping-cart"></i>
                        <h3>Your cart is empty</h3>
                        <p>Add some delicious matcha to get started!</p>
                        <a href="#products" class="btn btn-primary mm-nav-link">Browse Products</a>
                    </div>
                </div>
                <div class="cart-summary" id="cartSummary" style="display:none;">
                    <div class="summary-header"><h3>Order Summary</h3></div>
                    <div class="summary-content">
                        <div class="summary-row"><span>Subtotal</span><span id="subtotal">$0.00</span></div>
                        <div class="summary-row"><span>Shipping</span><span id="shipping">$0.00</span></div>
                        <div class="summary-row"><span>Tax (8%)</span><span id="tax">$0.00</span></div>
                        <div class="summary-divider"></div>
                        <div class="summary-row total"><span>Total</span><span id="total">$0.00</span></div>
                    </div>
                    <button class="btn btn-primary checkout-btn" id="checkoutBtn">Proceed to Checkout</button>
                </div>
            </div>
        </div>
    </section>

    <!-- PROFILE -->
    <section id="profile" class="dashboard-section">
        <div class="container">
            <div class="mm-section-hd">
                <span class="mm-pill">MY ACCOUNT</span>
                <h2 class="mm-title">My Profile</h2>
                <p class="mm-subtitle">Manage your personal information and account details.</p>
            </div>

            <div id="profileAlert"></div>

            <div class="mm-profile-layout">
                <!-- Avatar card -->
                <div class="mm-avatar-card">
                    <div class="mm-avatar-ring">
                        <div class="mm-avatar-circle">
                            <?php if ($user['avatar_url']): ?>
                                <img id="mmAvatarImg" src="<?= h($user['avatar_url']) ?>"
                                     style="width:100%;height:100%;object-fit:cover;border-radius:50%;">
                            <?php else: ?>
                                <i class="fa-solid fa-user mm-avatar-icon" id="mmAvatarIcon"></i>
                            <?php endif; ?>
                        </div>
                        <span class="mm-status-dot" id="mmStatusDot"
                              style="background:<?= $user['status'] === 'online' ? '#4CAF50' : ($user['status'] === 'away' ? '#FFC107' : ($user['status'] === 'busy' ? '#F44336' : '#9E9E9E')) ?>"></span>
                    </div>

                    <label class="mm-upload-btn" for="mmAvatarUpload">
                        <i class="fa-solid fa-camera"></i> Change Photo
                    </label>
                    <input type="file" id="mmAvatarUpload" accept="image/*" style="display:none;">

                    <div class="mm-card-name"><?= h($displayName) ?></div>
                    <div class="mm-card-email"><?= h($user['email']) ?></div>

                    <div class="mm-status-picker">
                        <div class="mm-status-picker-label">Set Status</div>
                        <div class="mm-status-opts">
                            <?php foreach (['online'=>'#4CAF50','away'=>'#FFC107','busy'=>'#F44336','offline'=>'#9E9E9E'] as $s => $color): ?>
                                <button class="mm-status-opt <?= $user['status'] === $s ? 'active' : '' ?>"
                                        data-status="<?= $s ?>" data-color="<?= $color ?>">
                                    <span class="mm-dot" style="background:<?= $color ?>;"></span>
                                    <?= ucfirst($s) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Info card -->
                <div class="mm-info-card">
                    <div class="mm-info-card-head">
                        <i class="fa-solid fa-id-card"></i> Personal Information
                    </div>
                    <div class="mm-info-grid">
                        <div class="mm-info-field">
                            <label><i class="fa-solid fa-user"></i> Username</label>
                            <div class="mm-info-val" id="piUsername"><?= h($user['username']) ?></div>
                        </div>
                        <div class="mm-info-field">
                            <label><i class="fa-solid fa-envelope"></i> Email</label>
                            <div class="mm-info-val"><?= h($user['email']) ?></div>
                        </div>
                        <div class="mm-info-field">
                            <label><i class="fa-solid fa-calendar-days"></i> Date of Birth</label>
                            <div class="mm-info-val" id="piBirthdate">
                                <?= $user['birthdate'] ? date('F j, Y', strtotime($user['birthdate'])) : '—' ?>
                            </div>
                        </div>
                        <div class="mm-info-field">
                            <label><i class="fa-solid fa-hourglass-half"></i> Age</label>
                            <div class="mm-info-val" id="piAge"><?= h($age) ?></div>
                        </div>
                        <div class="mm-info-field">
                            <label><i class="fa-solid fa-circle-dot"></i> Status</label>
                            <div class="mm-info-val" id="piStatus">
                                <span class="mm-status-badge <?= h($user['status']) ?>">
                                    <?= ucfirst(h($user['status'])) ?>
                                </span>
                            </div>
                        </div>
                        <div class="mm-info-field">
                            <label><i class="fa-solid fa-clock"></i> Member Since</label>
                            <div class="mm-info-val"><?= h($memberYear) ?></div>
                        </div>
                    </div>

                    <div class="mm-edit-zone">
                        <div class="mm-edit-zone-head"><i class="fa-solid fa-pen-to-square"></i> Edit Details</div>
                        <div class="mm-edit-zone-body">
                            <div class="mm-form-row-2">
                                <div class="mm-form-group">
                                    <label class="mm-label">Date of Birth</label>
                                    <input type="date" class="mm-input" id="mmBdInput"
                                           value="<?= h($user['birthdate'] ?? '') ?>">
                                </div>
                                <div class="mm-form-group">
                                    <label class="mm-label">Display Name</label>
                                    <input type="text" class="mm-input" id="mmDnInput"
                                           placeholder="Your display name"
                                           value="<?= h($user['display_name'] ?? '') ?>">
                                </div>
                            </div>
                            <button class="mm-save-btn" id="mmSaveProfile">
                                <i class="fa-solid fa-floppy-disk"></i> Save Changes
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SETTINGS -->
    <section id="settings" class="dashboard-section">
        <div class="container">
            <div class="mm-section-hd">
                <span class="mm-pill">ACCOUNT</span>
                <h2 class="mm-title">Settings</h2>
                <p class="mm-subtitle">Update your credentials and account preferences.</p>
            </div>
            <div id="settingsAlert"></div>
            <div class="mm-settings-grid">

                <!-- Change Username -->
                <div class="mm-settings-card">
                    <div class="mm-settings-head">
                        <div class="mm-settings-icon"><i class="fa-solid fa-user-pen"></i></div>
                        <div><h3>Change Username</h3><p>Update your display name across the platform</p></div>
                    </div>
                    <div class="mm-settings-body">
                        <div class="mm-form-group">
                            <label class="mm-label">Current Username</label>
                            <input type="text" class="mm-input" id="stCurUser"
                                   value="<?= h($user['username']) ?>" disabled>
                        </div>
                        <div class="mm-form-group">
                            <label class="mm-label">New Username</label>
                            <input type="text" class="mm-input" id="stNewUser" placeholder="Enter new username">
                        </div>
                        <button class="mm-action-btn" id="stSaveUser">
                            <i class="fa-solid fa-check"></i> Update Username
                        </button>
                    </div>
                </div>

                <!-- Change Email -->
                <div class="mm-settings-card">
                    <div class="mm-settings-head">
                        <div class="mm-settings-icon"><i class="fa-solid fa-envelope-open-text"></i></div>
                        <div><h3>Change Email</h3><p>Update your email for notifications &amp; login</p></div>
                    </div>
                    <div class="mm-settings-body">
                        <div class="mm-form-group">
                            <label class="mm-label">Current Email</label>
                            <input type="email" class="mm-input" id="stCurEmail"
                                   value="<?= h($user['email']) ?>" disabled>
                        </div>
                        <div class="mm-form-group">
                            <label class="mm-label">New Email</label>
                            <input type="email" class="mm-input" id="stNewEmail" placeholder="Enter new email">
                        </div>
                        <div class="mm-form-group">
                            <label class="mm-label">Confirm New Email</label>
                            <input type="email" class="mm-input" id="stConfEmail" placeholder="Confirm new email">
                        </div>
                        <button class="mm-action-btn" id="stSaveEmail">
                            <i class="fa-solid fa-check"></i> Update Email
                        </button>
                    </div>
                </div>

                <!-- Change Password -->
                <div class="mm-settings-card">
                    <div class="mm-settings-head">
                        <div class="mm-settings-icon"><i class="fa-solid fa-lock"></i></div>
                        <div><h3>Change Password</h3><p>Keep your account secure with a strong password</p></div>
                    </div>
                    <div class="mm-settings-body">
                        <div class="mm-form-group">
                            <label class="mm-label">Current Password</label>
                            <div class="mm-pw-wrap">
                                <input type="password" class="mm-input" id="stCurPw" placeholder="Current password">
                                <button class="mm-eye" data-target="stCurPw"><i class="fa-solid fa-eye"></i></button>
                            </div>
                        </div>
                        <div class="mm-form-group">
                            <label class="mm-label">New Password</label>
                            <div class="mm-pw-wrap">
                                <input type="password" class="mm-input" id="stNewPw" placeholder="New password">
                                <button class="mm-eye" data-target="stNewPw"><i class="fa-solid fa-eye"></i></button>
                            </div>
                        </div>
                        <div class="mm-form-group">
                            <label class="mm-label">Confirm New Password</label>
                            <div class="mm-pw-wrap">
                                <input type="password" class="mm-input" id="stConfPw" placeholder="Confirm new password">
                                <button class="mm-eye" data-target="stConfPw"><i class="fa-solid fa-eye"></i></button>
                            </div>
                        </div>
                        <div class="mm-strength" id="mmStrengthBox" style="display:none;">
                            <div class="mm-strength-label">Strength: <span id="mmStrText">—</span></div>
                            <div class="mm-strength-track"><div class="mm-strength-bar" id="mmStrBar"></div></div>
                        </div>
                        <button class="mm-action-btn" id="stSavePw">
                            <i class="fa-solid fa-check"></i> Update Password
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAVORITES -->
    <section id="favorites" class="dashboard-section">
        <div class="container">
            <div class="mm-section-hd">
                <span class="mm-pill">SAVED ITEMS</span>
                <h2 class="mm-title">My Favorites</h2>
                <p class="mm-subtitle">All products you've hearted — ready to order anytime.</p>
            </div>
            <div class="product-grid" id="mmFavGrid">
                <?php
                $favProducts = array_filter($products, fn($p) => in_array($p['id'], $favIds));
                foreach ($favProducts as $p): echo productCard($p, $favIds); endforeach;
                ?>
            </div>
            <?php if (empty($favIds)): ?>
                <div class="mm-fav-empty">
                    <i class="fa-regular fa-heart"></i>
                    <h3>No favorites yet</h3>
                    <p>Tap the <i class="fa-solid fa-heart" style="color:#e03a3a;"></i> heart on any product to save it here.</p>
                    <button class="mm-action-btn mm-browse-btn mm-nav-link" data-target="products">
                        <i class="fa-solid fa-leaf"></i> Browse Products
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </section>

</main>

<!-- ── Footer ─────────────────────────────────────────────── -->
<footer>
    <div class="container">
        <div class="footer-content">
            <div class="footer-column">
                <h3>About MistMatcha</h3>
                <p style="color:var(--coffee-accent);margin-bottom:20px;">A high-grade, finely ground powder made from specially grown and processed green tea leaves, historically rooted in Chinese and Japanese culture.</p>
                <div class="social-links">
                    <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="#"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#"><i class="fa-brands fa-twitter"></i></a>
                    <a href="#"><i class="fa-brands fa-pinterest"></i></a>
                </div>
            </div>
            <div class="footer-column">
                <h3>Quick Links</h3>
                <ul class="footer-links">
                    <li><a href="#">Matcha Blends</a></li>
                    <li><a href="#">Brewing Guides</a></li>
                    <li><a href="#">Sustainability</a></li>
                    <li><a href="#">Wholesale</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Contact Us</h3>
                <ul class="footer-links">
                    <li><i class="fa-solid fa-location-dot"></i> 2125 MOLAVE ST TONDO MANILA, Philippines, 1013</li>
                    <li><i class="fa-solid fa-phone"></i> (+36) 123 4567 234</li>
                    <li><i class="fa-solid fa-envelope"></i> info@mistmatcha.com</li>
                </ul>
            </div>
        </div>
        <div class="copyright">&copy; 2026 Mist Matcha Shop. All Rights Reserved.</div>
    </div>
</footer>

<!-- ── Embedded data for JS ───────────────────────────────── -->
<script>
const MM_USER = {
    id:          <?= json_encode($user['id']) ?>,
    username:    <?= json_encode($user['username']) ?>,
    displayName: <?= json_encode($displayName) ?>,
    email:       <?= json_encode($user['email']) ?>,
    status:      <?= json_encode($user['status']) ?>,
    avatarURL:   <?= json_encode($user['avatar_url'] ?? '') ?>,
    birthdate:   <?= json_encode($user['birthdate'] ?? '') ?>,
    memberSince: <?= json_encode($memberYear) ?>
};
const MM_FAV_IDS  = <?= json_encode(array_map('intval', $favIds)) ?>;
const CSRF_TOKEN  = <?= json_encode(csrfToken()) ?>;
const AJAX_URL    = '<?= h($_SERVER['PHP_SELF']) ?>';
</script>

<script src="../js/dashboard-script.js"></script>
<script src="../js/dashboard-new.js"></script>
<script src="../js/dashboard-php.js"></script>

<script>
document.querySelectorAll('.size-selector').forEach(selector => {
    const btns    = selector.querySelectorAll('.size-btn');
    const priceEl = selector.closest('.product-info').querySelector('.product-price');
    btns.forEach(btn => {
        btn.addEventListener('click', () => {
            btns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const p = parseFloat(btn.dataset.price).toFixed(2);
            priceEl.classList.add('pop');
            setTimeout(() => { priceEl.textContent = '$' + p; priceEl.classList.remove('pop'); }, 150);
        });
    });
});
</script>
</body>
</html>
