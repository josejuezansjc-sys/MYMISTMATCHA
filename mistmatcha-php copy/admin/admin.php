<?php
// admin/admin.php
require_once __DIR__ . '/../php/config.php';
requireAdmin();   // must be logged in AND role === 'admin'

// ── AJAX / POST actions ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
    header('Content-Type: application/json');
    verifyCsrf();
    $action = $_POST['action'];

    /* ── Products ── */
    if ($action === 'save_product') {
        $id    = (int)($_POST['id'] ?? 0);
        $name  = trim($_POST['name'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $tag   = trim($_POST['tag'] ?? '') ?: null;
        $cat   = trim($_POST['category'] ?? '') ?: null;
        $img   = trim($_POST['image_url'] ?? '../image/sensu.jpg');
        $ps    = (float)($_POST['price_s'] ?? 0);
        $pm    = ($_POST['price_m'] ?? '') !== '' ? (float)$_POST['price_m'] : null;
        $pl    = ($_POST['price_l'] ?? '') !== '' ? (float)$_POST['price_l'] : null;

        if ($name === '' || $ps <= 0) { echo json_encode(['error' => 'Name and small price required']); exit; }

        if ($id) {
            db()->prepare(
                'UPDATE products SET name=?,description=?,tag=?,category=?,image_url=?,price_s=?,price_m=?,price_l=? WHERE id=?'
            )->execute([$name,$desc,$tag,$cat,$img,$ps,$pm,$pl,$id]);
            echo json_encode(['status' => 'updated', 'id' => $id]);
        } else {
            $stmt = db()->prepare(
                'INSERT INTO products (name,description,tag,category,image_url,price_s,price_m,price_l) VALUES (?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([$name,$desc,$tag,$cat,$img,$ps,$pm,$pl]);
            echo json_encode(['status' => 'created', 'id' => (int)db()->lastInsertId()]);
        }
        exit;
    }

    if ($action === 'delete_product') {
        $id = (int)($_POST['id'] ?? 0);
        db()->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        echo json_encode(['status' => 'deleted']);
        exit;
    }

    /* ── Users ── */
    if ($action === 'save_user') {
        $id       = (int)($_POST['id'] ?? 0);
        $fullname = trim($_POST['fullname'] ?? '');
        $email    = trim($_POST['email']    ?? '');
        if (!$id || $fullname === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['error' => 'Invalid data']); exit;
        }
        // Check email uniqueness
        $chk = db()->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $chk->execute([$email, $id]);
        if ($chk->fetch()) { echo json_encode(['error' => 'Email already in use']); exit; }
        db()->prepare('UPDATE users SET fullname=?, email=? WHERE id=?')->execute([$fullname,$email,$id]);
        echo json_encode(['status' => 'updated']);
        exit;
    }

    if ($action === 'delete_user') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$_SESSION['user_id']) { echo json_encode(['error' => 'Cannot delete yourself']); exit; }
        db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        echo json_encode(['status' => 'deleted']);
        exit;
    }

    /* ── Orders ── */
    if ($action === 'update_order_status') {
        $id     = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        $valid  = ['pending','processing','shipped','delivered','cancelled'];
        if (!in_array($status, $valid)) { echo json_encode(['error' => 'Invalid status']); exit; }
        db()->prepare('UPDATE orders SET status=? WHERE id=?')->execute([$status,$id]);
        echo json_encode(['status' => 'updated']);
        exit;
    }

    echo json_encode(['error' => 'Unknown action']);
    exit;
}

// ── Load data ────────────────────────────────────────────────
$products = db()->query('SELECT * FROM products ORDER BY category, name')->fetchAll();
$users    = db()->query('SELECT id, fullname, username, email, role, created_at FROM users ORDER BY id')->fetchAll();
$orders   = db()->query(
    'SELECT o.*, u.email AS user_email,
            GROUP_CONCAT(p.name ORDER BY p.name SEPARATOR ", ") AS item_names
     FROM orders o
     JOIN users u         ON u.id = o.user_id
     JOIN order_items oi  ON oi.order_id = o.id
     JOIN products p      ON p.id = oi.product_id
     GROUP BY o.id ORDER BY o.created_at DESC'
)->fetchAll();

$admin = currentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel – Mist Matcha</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
          integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA=="
          crossorigin="anonymous" referrerpolicy="no-referrer"/>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Montserrat:wght@300;400;600;700&display=swap"
          rel="stylesheet">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>

<div class="dashboard-container">

    <!-- Header -->
    <header class="admin-header">
        <div class="header-content">
            <h1><i class="fa-solid fa-leaf" style="margin-right:10px;"></i>MistMatcha Admin</h1>
            <div style="display:flex;align-items:center;gap:15px;">
                <span style="font-size:14px;">Hello, <?= h($admin['fullname'] ?: $admin['username']) ?></span>
                <a href="../php/logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
    </header>

    <!-- Nav -->
    <nav class="admin-nav">
        <ul>
            <li><a href="#" class="nav-link active" data-section="products">
                <i class="fa-solid fa-box"></i> Products
            </a></li>
            <li><a href="#" class="nav-link" data-section="users">
                <i class="fa-solid fa-users"></i> Users
            </a></li>
            <li><a href="#" class="nav-link" data-section="orders">
                <i class="fa-solid fa-receipt"></i> Orders
            </a></li>
        </ul>
    </nav>

    <main class="admin-main">

        <!-- ── Notification bar ── -->
        <div id="adminNotif" style="display:none; padding:12px 18px; border-radius:8px; margin-bottom:20px; font-weight:600; font-size:14px;"></div>

        <!-- ══ PRODUCTS ══════════════════════════════════════ -->
        <section id="productsSection" class="admin-section active">
            <div class="section-header">
                <h2>Manage Products <span style="font-size:15px;font-weight:400;opacity:.6;">(<?= count($products) ?>)</span></h2>
                <button class="btn-primary" onclick="openProductModal()">
                    <i class="fa-solid fa-plus"></i> Add Product
                </button>
            </div>
            <div class="products-list" id="productsList">
                <?php foreach ($products as $p): ?>
                <div class="product-card" id="prod-<?= $p['id'] ?>">
                    <div class="product-info">
                        <h3><?= h($p['name']) ?>
                            <?php if ($p['tag']): ?>
                                <span style="font-size:12px;background:var(--admin-secondary);color:#fff;
                                             padding:2px 9px;border-radius:12px;margin-left:8px;font-weight:600;">
                                    <?= h($p['tag']) ?>
                                </span>
                            <?php endif; ?>
                        </h3>
                        <p><?= h($p['description']) ?></p>
                        <p>
                            <strong>S: $<?= number_format($p['price_s'],2) ?></strong>
                            <?php if ($p['price_m']): ?> &nbsp;M: $<?= number_format($p['price_m'],2) ?><?php endif; ?>
                            <?php if ($p['price_l']): ?> &nbsp;L: $<?= number_format($p['price_l'],2) ?><?php endif; ?>
                        </p>
                        <?php if ($p['category']): ?>
                            <p style="font-size:12px;opacity:.6;"><i class="fa-solid fa-tag"></i> <?= h($p['category']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="product-actions">
                        <button class="btn-edit"   onclick='openProductModal(<?= json_encode($p) ?>)'>Edit</button>
                        <button class="btn-delete" onclick="deleteProduct(<?= $p['id'] ?>)">Delete</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- ══ USERS ═════════════════════════════════════════ -->
        <section id="usersSection" class="admin-section">
            <div class="section-header">
                <h2>Manage Users <span style="font-size:15px;font-weight:400;opacity:.6;">(<?= count($users) ?>)</span></h2>
            </div>
            <div class="users-list" id="usersList">
                <?php foreach ($users as $u): ?>
                <div class="user-card" id="user-<?= $u['id'] ?>">
                    <div class="user-info">
                        <h3><?= h($u['fullname']) ?>
                            <?php if ($u['role'] === 'admin'): ?>
                                <span style="font-size:11px;background:#e74c3c;color:#fff;
                                             padding:2px 8px;border-radius:10px;margin-left:6px;">ADMIN</span>
                            <?php endif; ?>
                        </h3>
                        <p><i class="fa-solid fa-at" style="opacity:.5;"></i> <?= h($u['username']) ?></p>
                        <p><i class="fa-solid fa-envelope" style="opacity:.5;"></i> <?= h($u['email']) ?></p>
                        <p style="font-size:12px;opacity:.5;">
                            Joined <?= date('M d, Y', strtotime($u['created_at'])) ?>
                        </p>
                    </div>
                    <div class="user-actions">
                        <button class="btn-edit"   onclick='openUserModal(<?= json_encode($u) ?>)'>Edit</button>
                        <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                            <button class="btn-delete" onclick="deleteUser(<?= $u['id'] ?>)">Delete</button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- ══ ORDERS ════════════════════════════════════════ -->
        <section id="ordersSection" class="admin-section">
            <div class="section-header">
                <h2>Manage Orders <span style="font-size:15px;font-weight:400;opacity:.6;">(<?= count($orders) ?>)</span></h2>
            </div>
            <div class="orders-list" id="ordersList">
                <?php if ($orders): ?>
                    <?php foreach ($orders as $o): ?>
                    <div class="order-card" id="order-<?= $o['id'] ?>">
                        <div class="order-info">
                            <h3>Order #<?= $o['id'] ?></h3>
                            <p><i class="fa-solid fa-user" style="opacity:.5;"></i> <?= h($o['user_email']) ?></p>
                            <p><i class="fa-solid fa-box" style="opacity:.5;"></i> <?= h($o['item_names']) ?></p>
                            <p><strong>Total: $<?= number_format($o['total'],2) ?></strong></p>
                            <p>Status:
                                <span class="order-status-badge status-<?= h($o['status']) ?>"
                                      style="font-weight:700; color:<?=
                                          $o['status']==='delivered'  ? '#27ae60' :
                                         ($o['status']==='cancelled'  ? '#e74c3c' :
                                         ($o['status']==='shipped'    ? '#2980b9' : '#f39c12'))
                                      ?>;">
                                    <?= ucfirst(h($o['status'])) ?>
                                </span>
                            </p>
                            <p style="font-size:12px;opacity:.5;"><?= date('M d, Y', strtotime($o['created_at'])) ?></p>
                        </div>
                        <div class="order-actions">
                            <button class="btn-edit" onclick="updateOrderStatus(<?= $o['id'] ?>, '<?= h($o['status']) ?>')">
                                Update Status
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="opacity:.6;">No orders yet.</p>
                <?php endif; ?>
            </div>
        </section>

    </main>
</div>

<!-- ── Product Modal ─────────────────────────────────────── -->
<div id="productModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeModals()">&times;</span>
        <h3 id="productModalTitle">Add Product</h3>
        <form id="productForm" onsubmit="submitProduct(event)">
            <input type="hidden" id="productId">
            <div class="form-group">
                <label>Name *</label>
                <input type="text" id="productName" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea id="productDesc" rows="3" style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-family:inherit;"></textarea>
            </div>
            <div class="form-group">
                <label>Tag (BESTSELLER, NEW, etc.)</label>
                <input type="text" id="productTag">
            </div>
            <div class="form-group">
                <label>Category</label>
                <select id="productCat" style="width:100%;padding:12px;border:1px solid #ddd;border-radius:6px;">
                    <option value="">— None —</option>
                    <option value="Matcha Originals">Matcha Originals</option>
                    <option value="Flavored Fusions">Flavored Fusions</option>
                    <option value="Classic Coffee Blends">Classic Coffee Blends</option>
                </select>
            </div>
            <div class="form-group">
                <label>Image URL</label>
                <input type="text" id="productImg" placeholder="../image/sensu.jpg">
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
                <div class="form-group">
                    <label>Price S *</label>
                    <input type="number" id="productPriceS" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label>Price M</label>
                    <input type="number" id="productPriceM" step="0.01" min="0">
                </div>
                <div class="form-group">
                    <label>Price L</label>
                    <input type="number" id="productPriceL" step="0.01" min="0">
                </div>
            </div>
            <button type="submit" class="btn-primary" style="width:100%;">
                <i class="fa-solid fa-floppy-disk"></i> Save Product
            </button>
        </form>
    </div>
</div>

<!-- ── User Modal ────────────────────────────────────────── -->
<div id="userModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeModals()">&times;</span>
        <h3>Edit User</h3>
        <form id="userForm" onsubmit="submitUser(event)">
            <input type="hidden" id="userId">
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" id="userFullname" required>
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" id="userEmail" required>
            </div>
            <button type="submit" class="btn-primary" style="width:100%;">
                <i class="fa-solid fa-floppy-disk"></i> Save User
            </button>
        </form>
    </div>
</div>

<script>
const CSRF_TOKEN = <?= json_encode(csrfToken()) ?>;
const AJAX_URL   = '<?= h($_SERVER['PHP_SELF']) ?>';

// ── Nav ──────────────────────────────────────────────────────
document.querySelectorAll('.nav-link').forEach(link => {
    link.addEventListener('click', e => {
        e.preventDefault();
        const sec = link.dataset.section;
        document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
        link.classList.add('active');
        document.querySelectorAll('.admin-section').forEach(s => s.classList.remove('active'));
        document.getElementById(sec + 'Section').classList.add('active');
    });
});

// ── Notification ─────────────────────────────────────────────
function notify(msg, ok = true) {
    const el = document.getElementById('adminNotif');
    el.textContent = msg;
    el.style.display = 'block';
    el.style.background = ok ? '#d4edda' : '#f8d7da';
    el.style.color      = ok ? '#155724' : '#721c24';
    setTimeout(() => { el.style.display = 'none'; }, 3500);
}

// ── AJAX helper ──────────────────────────────────────────────
async function ajax(data) {
    data.csrf_token = CSRF_TOKEN;
    const body = new URLSearchParams(data);
    const res  = await fetch(AJAX_URL, { method: 'POST', body });
    return res.json();
}

// ── Modals ───────────────────────────────────────────────────
function closeModals() {
    document.getElementById('productModal').style.display = 'none';
    document.getElementById('userModal').style.display    = 'none';
}
window.addEventListener('click', e => {
    if (e.target.id === 'productModal' || e.target.id === 'userModal') closeModals();
});

// ── Products ─────────────────────────────────────────────────
function openProductModal(product = null) {
    document.getElementById('productId').value    = product ? product.id    : '';
    document.getElementById('productName').value  = product ? product.name  : '';
    document.getElementById('productDesc').value  = product ? product.description : '';
    document.getElementById('productTag').value   = product ? (product.tag  || '') : '';
    document.getElementById('productImg').value   = product ? product.image_url   : '';
    document.getElementById('productPriceS').value = product ? product.price_s : '';
    document.getElementById('productPriceM').value = product ? (product.price_m || '') : '';
    document.getElementById('productPriceL').value = product ? (product.price_l || '') : '';
    const catSel = document.getElementById('productCat');
    catSel.value = product ? (product.category || '') : '';
    document.getElementById('productModalTitle').textContent = product ? 'Edit Product' : 'Add Product';
    document.getElementById('productModal').style.display = 'block';
}

async function submitProduct(e) {
    e.preventDefault();
    const id = document.getElementById('productId').value;
    const result = await ajax({
        action:      'save_product',
        id:          id,
        name:        document.getElementById('productName').value,
        description: document.getElementById('productDesc').value,
        tag:         document.getElementById('productTag').value,
        category:    document.getElementById('productCat').value,
        image_url:   document.getElementById('productImg').value,
        price_s:     document.getElementById('productPriceS').value,
        price_m:     document.getElementById('productPriceM').value,
        price_l:     document.getElementById('productPriceL').value,
    });
    if (result.error) { notify(result.error, false); return; }
    notify('Product saved! Refresh page to see all changes.', true);
    closeModals();
    setTimeout(() => location.reload(), 1200);
}

async function deleteProduct(id) {
    if (!confirm('Delete this product?')) return;
    const result = await ajax({ action: 'delete_product', id });
    if (result.error) { notify(result.error, false); return; }
    document.getElementById('prod-' + id)?.remove();
    notify('Product deleted.', true);
}

// ── Users ─────────────────────────────────────────────────────
function openUserModal(user) {
    document.getElementById('userId').value      = user.id;
    document.getElementById('userFullname').value = user.fullname;
    document.getElementById('userEmail').value    = user.email;
    document.getElementById('userModal').style.display = 'block';
}

async function submitUser(e) {
    e.preventDefault();
    const result = await ajax({
        action:   'save_user',
        id:       document.getElementById('userId').value,
        fullname: document.getElementById('userFullname').value,
        email:    document.getElementById('userEmail').value,
    });
    if (result.error) { notify(result.error, false); return; }
    notify('User updated! Refreshing…', true);
    closeModals();
    setTimeout(() => location.reload(), 1200);
}

async function deleteUser(id) {
    if (!confirm('Delete this user? This cannot be undone.')) return;
    const result = await ajax({ action: 'delete_user', id });
    if (result.error) { notify(result.error, false); return; }
    document.getElementById('user-' + id)?.remove();
    notify('User deleted.', true);
}

// ── Orders ────────────────────────────────────────────────────
const ORDER_STATUSES = ['pending','processing','shipped','delivered','cancelled'];
async function updateOrderStatus(id, current) {
    const next = prompt(
        'Set order #' + id + ' status:\n\nOptions: ' + ORDER_STATUSES.join(', '),
        current
    );
    if (!next || next === current) return;
    if (!ORDER_STATUSES.includes(next)) { notify('Invalid status: ' + next, false); return; }
    const result = await ajax({ action: 'update_order_status', id, status: next });
    if (result.error) { notify(result.error, false); return; }
    const card = document.getElementById('order-' + id);
    if (card) card.querySelector('.order-status-badge').textContent = next.charAt(0).toUpperCase() + next.slice(1);
    notify('Order status updated to "' + next + '".');
}
</script>
</body>
</html>
