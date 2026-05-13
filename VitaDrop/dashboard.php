<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/cities.php';

requireLogin();

$role  = $_SESSION['role'] ?? 'user';
$name  = $_SESSION['name'] ?? 'User';
$city  = $_SESSION['city'] ?? '';

// Get unread notification count
$notif_count = 0;
if (isset($_SESSION['user_id'])) {
    $uid   = $_SESSION['user_id'];
    $rtype = 'user';
    $nr    = $conn->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE recipient_type=? AND recipient_id=? AND is_read=0");
    $nr->bind_param("si", $rtype, $uid);
    $nr->execute();
    $notif_count = $nr->get_result()->fetch_assoc()['cnt'] ?? 0;
}

// ---- DONOR: Get incoming requests ----
$incoming_requests = [];
if ($role === 'donor' && isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    $bg  = $_SESSION['blood_group'] ?? '';
    $stmt = $conn->prepare("
        SELECT r.*, u.name as requester_name
        FROM blood_requests r
        JOIN users u ON r.user_id = u.id
        WHERE r.blood_group = ? AND r.city = ? AND r.status = 'open'
        AND r.id NOT IN (SELECT request_id FROM donor_responses WHERE donor_id = ?)
        ORDER BY r.created_at DESC LIMIT 5
    ");
    $stmt->bind_param("ssi", $bg, $city, $uid);
    $stmt->execute();
    $incoming_requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// ---- USER/DONOR: Get my requests ----
$my_requests = [];
if (isset($_SESSION['user_id'])) {
    $uid  = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT r.*, u.name as donor_name, u.phone as donor_phone, u.latitude as donor_lat, u.longitude as donor_lng, u.role as donor_role FROM blood_requests r LEFT JOIN users u ON r.accepted_by = u.id WHERE r.user_id = ? ORDER BY r.created_at DESC LIMIT 5");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $my_requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// ---- DONOR: Get accepted requests ----
$accepted_requests = [];
if ($role === 'donor' && isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    $stmt = $conn->prepare("
        SELECT r.*, u.name as requester_name 
        FROM blood_requests r 
        JOIN users u ON r.user_id = u.id 
        WHERE r.accepted_by = ? 
        ORDER BY r.created_at DESC LIMIT 5
    ");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $accepted_requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// ---- HOSPITAL: Get stock ----
$hospital_stock = [];
$stock_map = [];
if ($role === 'hospital' && isset($_SESSION['hospital_id'])) {
    $hid  = $_SESSION['hospital_id'];
    $stmt = $conn->prepare("SELECT blood_group, units FROM hospital_blood_stock WHERE hospital_id = ? ORDER BY blood_group");
    $stmt->bind_param("i", $hid);
    $stmt->execute();
    $hospital_stock = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($hospital_stock as $s) $stock_map[$s['blood_group']] = $s['units'];
}

// ---- BLOOD BANK: Get stock ----
$bank_stock = [];
if ($role === 'blood_bank' && isset($_SESSION['blood_bank_id'])) {
    $bid  = $_SESSION['blood_bank_id'];
    $stmt = $conn->prepare("SELECT blood_group, units FROM blood_bank_stock WHERE blood_bank_id = ? ORDER BY blood_group");
    $stmt->bind_param("i", $bid);
    $stmt->execute();
    $bank_stock = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($bank_stock as $s) $stock_map[$s['blood_group']] = $s['units'];
}

$initials     = getInitials($name);
$blood_groups = getBloodGroups();
$donor_status = $_SESSION['donor_status'] ?? 'available';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - VitaDrop</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<!-- Navbar -->
<nav class="navbar">
    <div class="navbar-brand">
        <img src="assets/img/Logo123.png" alt="VitaDrop" style="width:32px;height:32px;object-fit:contain;vertical-align:middle;margin-right:6px;">
        VitaDrop
    </div>
    <div class="navbar-right">
        <?php if ($role === 'user' || $role === 'donor'): ?>
        <a href="notifications.php" style="text-decoration:none;">
            <button class="notif-btn">
                🔔
                <?php if ($notif_count > 0): ?>
                    <span class="notif-badge"><?= $notif_count ?></span>
                <?php endif; ?>
            </button>
        </a>
        <?php endif; ?>
        <a href="profile.php" class="avatar-circle" style="text-decoration:none;"><?= $initials ?></a>
    </div>
</nav>

<div class="page-wrap">
<div class="container" style="padding-top:16px;">

    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-success fade-in">✅ <?= htmlspecialchars($_GET['msg']) ?></div>
    <?php endif; ?>

    <!-- ============== USER / DONOR DASHBOARD ============== -->
    <?php if ($role === 'user' || $role === 'donor'): ?>

        <!-- Greeting Banner -->
        <div class="card fade-in" style="margin-bottom:12px;">
            <div style="background:linear-gradient(135deg,#DC2626,#B91C1C);padding:20px;color:white;border-radius:12px;display:flex;align-items:center;gap:16px;">
                <img src="assets/img/button4.png" alt="Community" style="width:60px;height:60px;object-fit:contain;flex-shrink:0;">
                <div>
                    <div style="font-size:13px;opacity:0.8;">Welcome 👋</div>
                    <div style="font-size:22px;font-weight:700;margin-top:2px;"><?= htmlspecialchars($name) ?></div>
                    <div style="font-size:13px;opacity:0.8;margin-top:2px;">
                        📍 <?= htmlspecialchars($city) ?>
                        <?php if ($role === 'donor' && $_SESSION['blood_group']): ?>
                            &nbsp;•&nbsp; 🩸 <?= htmlspecialchars($_SESSION['blood_group']) ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Donor: Availability Toggle -->
        <?php if ($role === 'donor'): ?>
        <div class="toggle-wrapper fade-in">
            <div>
                <div class="toggle-label" id="statusLabel">
                    <?= $donor_status === 'available' ? 'I am Available to Donate' : 'Not Available Right Now' ?>
                </div>
                <div class="toggle-sub">
                    <span id="statusBadge" class="badge badge-<?= $donor_status ?>">
                        <?= ucfirst(str_replace('_', ' ', $donor_status)) ?>
                    </span>
                </div>
            </div>
            <label class="toggle">
                <input type="checkbox" <?= $donor_status === 'available' ? 'checked' : '' ?>
                       onchange="toggleDonorStatus(this)">
                <span class="slider"></span>
            </label>
        </div>
        <?php endif; ?>

        <!-- Action Buttons -->
        <div class="action-grid fade-in">
            <a href="request_blood.php" class="action-btn">
                <div class="icon"><img src="assets/img/button1.png" alt="Request" style="width:44px;height:44px;object-fit:contain;"></div>
                <div class="label">Request Blood</div>
            </a>
            <a href="search.php" class="action-btn">
                <div class="icon"><img src="assets/img/blood1.png" alt="Find Donors" style="width:44px;height:44px;object-fit:contain;"></div>
                <div class="label">Find Donors</div>
            </a>
            <a href="search.php?tab=hospitals" class="action-btn">
                <div class="icon"><img src="assets/img/hospital.png" alt="Hospitals" style="width:44px;height:44px;object-fit:contain;"></div>
                <div class="label">Hospitals</div>
            </a>
            <a href="search.php?tab=banks" class="action-btn">
                <div class="icon"><img src="assets/img/button3.png" alt="Blood Banks" style="width:44px;height:44px;object-fit:contain;"></div>
                <div class="label">Blood Banks</div>
            </a>
        </div>

        <!-- Donor: Incoming Requests -->
        <?php if ($role === 'donor' && count($incoming_requests) > 0): ?>
        <div class="section-title">🔔 Incoming Requests — <?= htmlspecialchars($_SESSION['blood_group']) ?> • <?= htmlspecialchars($city) ?></div>
        <?php foreach ($incoming_requests as $req): ?>
        <div class="request-card fade-in" id="request-<?= $req['id'] ?>">
            <div class="request-header">
                <div>
                    <div style="font-weight:600;"><?= htmlspecialchars($req['requester_name']) ?></div>
                    <div style="font-size:13px;color:#6b7280;">📍 <?= htmlspecialchars($req['city']) ?></div>
                </div>
                <div>
                    <div class="request-blood-group"><?= htmlspecialchars($req['blood_group']) ?></div>
                    <span class="badge badge-<?= $req['urgency'] ?>"><?= ucfirst($req['urgency']) ?></span>
                </div>
            </div>
            <div style="font-size:13px;color:#6b7280;">
                Units: <?= $req['units_needed'] ?> &nbsp;•&nbsp;
                <?= date('d M, h:i A', strtotime($req['created_at'])) ?>
            </div>
            <div class="request-actions">
                <button class="btn btn-success btn-sm" onclick="respondRequest(<?= $req['id'] ?>, 'accepted')">✅ Accept</button>
                <button class="btn btn-gray btn-sm" onclick="respondRequest(<?= $req['id'] ?>, 'declined')">❌ Decline</button>
            </div>
        </div>
        <?php endforeach; ?>
        <?php elseif ($role === 'donor'): ?>
        <div style="text-align:center;padding:20px;color:#9ca3af;font-size:14px;">
            <img src="assets/img/button1.png" alt="No Requests" style="width:60px;height:60px;object-fit:contain;opacity:0.4;display:block;margin:0 auto 8px;">
            No matching requests right now.
        </div>
        <?php endif; ?>

        <!-- My Requests -->
        <?php if (count($my_requests) > 0): ?>
        <div class="section-title">📋 My Requests</div>
        <?php foreach ($my_requests as $r): ?>
        <div style="background:white;border-radius:12px;padding:14px;margin-bottom:8px;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <div>
                    <span class="badge badge-blood" style="margin-right:8px;"><?= $r['blood_group'] ?></span>
                    <span style="font-size:14px;font-weight:600;"><?= $r['units_needed'] ?> units</span>
                    <div style="font-size:12px;color:#9ca3af;margin-top:2px;">📍 <?= htmlspecialchars($r['city']) ?> • <?= date('d M', strtotime($r['created_at'])) ?></div>
                </div>
                <span class="badge badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span>
            </div>
            
            <?php if ($r['status'] === 'fulfilled' && $r['donor_name']): ?>
            <div style="margin-top:12px;padding-top:12px;border-top:1px dashed #e5e7eb;font-size:13px;">
                <div style="color:#16a34a;font-weight:600;margin-bottom:4px;">🎉 Accepted By: <?= htmlspecialchars($r['donor_name']) ?></div>
                <div style="display:flex;gap:8px;">
                    <a href="tel:<?= htmlspecialchars($r['donor_phone']) ?>" class="btn btn-primary" style="padding:4px 10px;font-size:11px;border-radius:6px;width:auto;">📞 Call <?= isset($r['donor_role']) ? ucfirst(str_replace('_', ' ', $r['donor_role'])) : 'Donor' ?> (<?= htmlspecialchars($r['donor_phone']) ?>)</a>
                    <?php if(!empty($r['donor_lat']) && !empty($r['donor_lng'])): ?>
                    <a href="https://www.google.com/maps/dir/?api=1&destination=<?= $r['donor_lat'] ?>,<?= $r['donor_lng'] ?>" target="_blank" class="btn btn-gray" style="padding:4px 10px;font-size:11px;border-radius:6px;width:auto;">🗺️ Navigate to <?= isset($r['donor_role']) ? ucfirst(str_replace('_', ' ', $r['donor_role'])) : 'Donor' ?></a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <!-- Donor: Accepted Requests -->
        <?php if ($role === 'donor' && count($accepted_requests) > 0): ?>
        <div class="section-title">🤝 Requests You Accepted</div>
        <?php foreach ($accepted_requests as $r): ?>
        <div style="background:white;border-radius:12px;padding:14px;margin-bottom:8px;box-shadow:0 2px 8px rgba(0,0,0,0.08); border-left: 4px solid #16a34a;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <div>
                    <span class="badge badge-blood" style="margin-right:8px;"><?= $r['blood_group'] ?></span>
                    <span style="font-size:14px;font-weight:600;">For: <?= htmlspecialchars($r['requester_name']) ?></span>
                    <div style="font-size:12px;color:#9ca3af;margin-top:2px;">📍 <?= htmlspecialchars($r['city']) ?></div>
                </div>
                <span class="badge badge-fulfilled">Accepted</span>
            </div>
            <div style="margin-top:12px;padding-top:12px;border-top:1px dashed #e5e7eb;font-size:13px;">
                <div style="display:flex;gap:8px;">
                    <a href="tel:<?= htmlspecialchars($r['phone']) ?>" class="btn btn-primary" style="padding:4px 10px;font-size:11px;border-radius:6px;width:auto;">📞 Call Requester (<?= htmlspecialchars($r['phone']) ?>)</a>
                    <?php if($r['address']): ?>
                    <a href="https://www.google.com/maps/dir/?api=1&destination=<?= $r['latitude'] ?>,<?= $r['longitude'] ?>" target="_blank" class="btn btn-gray" style="padding:4px 10px;font-size:11px;border-radius:6px;width:auto;">🗺️ Navigate to Patient Location</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

    <?php endif; ?>

    <!-- ============== HOSPITAL DASHBOARD ============== -->
    <?php if ($role === 'hospital'): ?>
        <div class="card fade-in" style="margin-bottom:16px;">
            <div style="background:linear-gradient(135deg,#DC2626,#B91C1C);padding:20px;color:white;border-radius:12px;display:flex;align-items:center;gap:16px;">
                <img src="assets/img/hospital.png" alt="Hospital" style="width:56px;height:56px;object-fit:contain;flex-shrink:0;background:white;border-radius:8px;padding:4px;">
                <div>
                    <div style="font-size:13px;opacity:0.8;">🏥 Hospital Dashboard</div>
                    <div style="font-size:22px;font-weight:700;"><?= htmlspecialchars($name) ?></div>
                    <div style="font-size:13px;opacity:0.8;">📍 <?= htmlspecialchars($city) ?></div>
                </div>
            </div>
        </div>

        <div class="section-title">🩸 Update Blood Stock</div>
        <div class="card">
            <form method="POST" action="update_stock.php">
                <input type="hidden" name="type" value="hospital">
                <table class="stock-table">
                    <tr><th>Blood Group</th><th>Units Available</th></tr>
                    <?php foreach ($blood_groups as $bg): ?>
                    <tr>
                        <td><span class="badge badge-blood"><?= $bg ?></span></td>
                        <td><input type="number" name="stock[<?= $bg ?>]" class="stock-input"
                                   value="<?= $stock_map[$bg] ?? 0 ?>" min="0" max="9999"></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <div style="padding:16px;">
                    <button type="submit" class="btn btn-primary">💾 Save Stock</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- ============== BLOOD BANK DASHBOARD ============== -->
    <?php if ($role === 'blood_bank'): ?>
        <div class="card fade-in" style="margin-bottom:16px;">
            <div style="background:linear-gradient(135deg,#DC2626,#B91C1C);padding:20px;color:white;border-radius:12px;display:flex;align-items:center;gap:16px;">
                <img src="assets/img/button1.png" alt="Blood Bank" style="width:56px;height:56px;object-fit:contain;flex-shrink:0;background:white;border-radius:8px;padding:4px;">
                <div>
                    <div style="font-size:13px;opacity:0.8;">🏦 Blood Bank Dashboard</div>
                    <div style="font-size:22px;font-weight:700;"><?= htmlspecialchars($name) ?></div>
                    <div style="font-size:13px;opacity:0.8;">📍 <?= htmlspecialchars($city) ?></div>
                </div>
            </div>
        </div>

        <div class="section-title">🩸 Manage Blood Stock</div>
        <div class="card">
            <form method="POST" action="update_stock.php">
                <input type="hidden" name="type" value="blood_bank">
                <table class="stock-table">
                    <tr><th>Blood Group</th><th>Units Available</th></tr>
                    <?php foreach ($blood_groups as $bg): ?>
                    <tr>
                        <td><span class="badge badge-blood"><?= $bg ?></span></td>
                        <td><input type="number" name="stock[<?= $bg ?>]" class="stock-input"
                                   value="<?= $stock_map[$bg] ?? 0 ?>" min="0" max="9999"></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <div style="padding:16px;">
                    <button type="submit" class="btn btn-primary">💾 Save Stock</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

</div>
</div>

<!-- Bottom Navigation -->
<?php if ($role === 'user' || $role === 'donor'): ?>
<nav class="bottom-nav">
    <a href="dashboard.php" class="active">
        <span>🏠</span><span>Home</span>
    </a>
    <a href="search.php">
        <span>🔍</span><span>Search</span>
    </a>
    <a href="request_blood.php">
        <span>🩸</span><span>Request</span>
    </a>
    <a href="notifications.php">
        <span>🔔</span><span>Alerts</span>
    </a>
    <a href="logout.php">
        <span>🚪</span><span>Logout</span>
    </a>
</nav>
<?php else: ?>
<nav class="bottom-nav">
    <a href="dashboard.php" class="active"><span>🏠</span><span>Home</span></a>
    <a href="logout.php"><span>🚪</span><span>Logout</span></a>
</nav>
<?php endif; ?>

<script src="assets/js/main.js"></script>
</body>
</html>
