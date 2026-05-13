<?php
// Admin Panel - Hospital & Blood Bank Approval
// Access: http://localhost/blood_bank/admin.php
// Password: admin@vitadrop (change in config/db.php)

session_start();
require_once 'config/db.php';

define('ADMIN_PASSWORD', 'admin@vitadrop'); // Change this!

$error = '';
$msg   = '';

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_password'])) {
    if ($_POST['admin_password'] === ADMIN_PASSWORD) {
        $_SESSION['admin_logged_in'] = true;
    } else {
        $error = 'Wrong admin password.';
    }
}

// Handle approval actions
if (isset($_SESSION['admin_logged_in']) && isset($_POST['action'])) {
    $action = $_POST['action'];
    $id     = intval($_POST['id'] ?? 0);
    $type   = $_POST['type'] ?? '';

    if ($action === 'approve' || $action === 'reject') {
        $status = ($action === 'approve') ? 'approved' : 'rejected';
        $table  = ($type === 'hospital') ? 'hospitals' : 'blood_banks';
        $stmt   = $conn->prepare("UPDATE $table SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $id);
        $stmt->execute();
        $msg = ucfirst($action) . "d successfully!";
    }
}

// Admin logout
if (isset($_GET['logout'])) {
    unset($_SESSION['admin_logged_in']);
    header("Location: admin.php"); exit();
}

// Fetch pending hospitals and blood banks
$pending_hospitals = [];
$pending_banks     = [];

if (isset($_SESSION['admin_logged_in'])) {
    $h = $conn->query("SELECT * FROM hospitals WHERE status = 'pending' ORDER BY created_at DESC");
    $pending_hospitals = $h->fetch_all(MYSQLI_ASSOC);

    $b = $conn->query("SELECT * FROM blood_banks WHERE status = 'pending' ORDER BY created_at DESC");
    $pending_banks = $b->fetch_all(MYSQLI_ASSOC);

    // All approved
    $ah = $conn->query("SELECT * FROM hospitals WHERE status = 'approved' ORDER BY created_at DESC");
    $all_hospitals = $ah->fetch_all(MYSQLI_ASSOC);

    $ab = $conn->query("SELECT * FROM blood_banks WHERE status = 'approved' ORDER BY created_at DESC");
    $all_banks = $ab->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - VitaDrop</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="navbar-brand">
        <img src="assets/img/Logo123.png" alt="VitaDrop" style="width:28px;height:28px;object-fit:contain;vertical-align:middle;margin-right:6px;">
        VitaDrop Admin
    </div>
    <?php if (isset($_SESSION['admin_logged_in'])): ?>
    <a href="admin.php?logout=1" style="color:white;font-size:13px;text-decoration:none;">Logout</a>
    <?php endif; ?>
</nav>

<div class="page-wrap">
<div class="container" style="padding-top:20px;">

<?php if (!isset($_SESSION['admin_logged_in'])): ?>
    <!-- Login Form -->
    <div class="card" style="max-width:360px;margin:40px auto;">
        <div class="card-header">🔒 Admin Login</div>
        <div class="card-body">
            <?php if ($error): ?><div class="alert alert-error">❌ <?= $error ?></div><?php endif; ?>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Admin Password</label>
                    <input type="password" name="admin_password" class="form-control" placeholder="Enter admin password" required autofocus>
                </div>
                <button type="submit" class="btn btn-primary">Login</button>
            </form>
        </div>
    </div>

<?php else: ?>
    <?php if ($msg): ?><div class="alert alert-success">✅ <?= $msg ?></div><?php endif; ?>

    <!-- Stats -->
    <div class="stats-grid" style="margin-bottom:20px;">
        <div class="stat-card">
            <div class="stat-number" style="color:#f59e0b;"><?= count($pending_hospitals) + count($pending_banks) ?></div>
            <div class="stat-label">Pending Approval</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color:#10b981;"><?= count($all_hospitals) + count($all_banks) ?></div>
            <div class="stat-label">Approved</div>
        </div>
    </div>

    <!-- Pending Hospitals -->
    <div class="section-title">🏥 Pending Hospitals (<?= count($pending_hospitals) ?>)</div>
    <?php if (count($pending_hospitals) === 0): ?>
        <div style="color:#9ca3af;font-size:14px;padding:12px 0;">No pending hospitals.</div>
    <?php else: ?>
    <?php foreach ($pending_hospitals as $h): ?>
    <div class="card" style="margin-bottom:12px;">
        <div class="card-body">
            <div style="font-weight:700;font-size:15px;">🏥 <?= htmlspecialchars($h['name']) ?></div>
            <div style="font-size:13px;color:#6b7280;margin:4px 0;">
                📍 <?= htmlspecialchars($h['city']) ?> &nbsp;|&nbsp;
                📞 <?= htmlspecialchars($h['phone']) ?> &nbsp;|&nbsp;
                📧 <?= htmlspecialchars($h['email']) ?>
            </div>
            <div style="font-size:13px;color:#374151;margin-bottom:12px;">
                🪪 License: <strong><?= htmlspecialchars($h['license_number'] ?? 'Not provided') ?></strong>
            </div>
            <div style="display:flex;gap:8px;">
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="approve">
                    <input type="hidden" name="id" value="<?= $h['id'] ?>">
                    <input type="hidden" name="type" value="hospital">
                    <button type="submit" class="btn btn-success btn-sm">✅ Approve</button>
                </form>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="reject">
                    <input type="hidden" name="id" value="<?= $h['id'] ?>">
                    <input type="hidden" name="type" value="hospital">
                    <button type="submit" class="btn btn-danger btn-sm">❌ Reject</button>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>

    <!-- Pending Blood Banks -->
    <div class="section-title">🏦 Pending Blood Banks (<?= count($pending_banks) ?>)</div>
    <?php if (count($pending_banks) === 0): ?>
        <div style="color:#9ca3af;font-size:14px;padding:12px 0;">No pending blood banks.</div>
    <?php else: ?>
    <?php foreach ($pending_banks as $b): ?>
    <div class="card" style="margin-bottom:12px;">
        <div class="card-body">
            <div style="font-weight:700;font-size:15px;">🏦 <?= htmlspecialchars($b['name']) ?></div>
            <div style="font-size:13px;color:#6b7280;margin:4px 0;">
                📍 <?= htmlspecialchars($b['city']) ?> &nbsp;|&nbsp;
                📞 <?= htmlspecialchars($b['phone']) ?> &nbsp;|&nbsp;
                📧 <?= htmlspecialchars($b['email']) ?>
            </div>
            <div style="font-size:13px;color:#374151;margin-bottom:12px;">
                🪪 License: <strong><?= htmlspecialchars($b['license_number'] ?? 'Not provided') ?></strong>
            </div>
            <div style="display:flex;gap:8px;">
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="approve">
                    <input type="hidden" name="id" value="<?= $b['id'] ?>">
                    <input type="hidden" name="type" value="blood_bank">
                    <button type="submit" class="btn btn-success btn-sm">✅ Approve</button>
                </form>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="reject">
                    <input type="hidden" name="id" value="<?= $b['id'] ?>">
                    <input type="hidden" name="type" value="blood_bank">
                    <button type="submit" class="btn btn-danger btn-sm">❌ Reject</button>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>

    <!-- Approved -->
    <div class="section-title">✅ Approved Hospitals (<?= count($all_hospitals) ?>)</div>
    <?php foreach ($all_hospitals as $h): ?>
    <div style="background:white;border-radius:8px;padding:12px;margin-bottom:8px;box-shadow:0 1px 4px rgba(0,0,0,0.06);display:flex;justify-content:space-between;align-items:center;">
        <div>
            <span style="font-weight:600;">🏥 <?= htmlspecialchars($h['name']) ?></span>
            <span style="font-size:12px;color:#9ca3af;margin-left:8px;"><?= htmlspecialchars($h['city']) ?></span>
        </div>
        <span class="badge badge-available">Approved</span>
    </div>
    <?php endforeach; ?>

    <div class="section-title">✅ Approved Blood Banks (<?= count($all_banks) ?>)</div>
    <?php foreach ($all_banks as $b): ?>
    <div style="background:white;border-radius:8px;padding:12px;margin-bottom:8px;box-shadow:0 1px 4px rgba(0,0,0,0.06);display:flex;justify-content:space-between;align-items:center;">
        <div>
            <span style="font-weight:600;">🏦 <?= htmlspecialchars($b['name']) ?></span>
            <span style="font-size:12px;color:#9ca3af;margin-left:8px;"><?= htmlspecialchars($b['city']) ?></span>
        </div>
        <span class="badge badge-available">Approved</span>
    </div>
    <?php endforeach; ?>

<?php endif; ?>
</div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
