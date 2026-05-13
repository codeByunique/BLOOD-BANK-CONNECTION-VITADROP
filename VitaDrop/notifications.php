<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';

requireUserLogin();

$uid   = $_SESSION['user_id'];
$rtype = 'user';

// Mark all as read if requested
if (isset($_GET['mark_read'])) {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE recipient_type = ? AND recipient_id = ?");
    $stmt->bind_param("si", $rtype, $uid);
    $stmt->execute();
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit();
}

// Fetch notifications
$stmt = $conn->prepare("
    SELECT n.*, r.status, r.accepted_by 
    FROM notifications n 
    LEFT JOIN blood_requests r ON n.request_id = r.id 
    WHERE n.recipient_type = ? AND n.recipient_id = ? 
    ORDER BY n.sent_at DESC LIMIT 50
");
$stmt->bind_param("si", $rtype, $uid);
$stmt->execute();
$notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Mark all as read after fetching
$mark = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE recipient_type = ? AND recipient_id = ?");
$mark->bind_param("si", $rtype, $uid);
$mark->execute();

$name = $_SESSION['name'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - VitaDrop</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="navbar-brand">
        <a href="dashboard.php" style="color:white;text-decoration:none;">← </a>&nbsp;
        <img src="assets/img/Logo123.png" alt="VitaDrop" style="width:24px;height:24px;object-fit:contain;vertical-align:middle;margin-right:4px;">
        Notifications
    </div>
    <div class="navbar-right"><a href="profile.php" class="avatar-circle" style="text-decoration:none;"><?= getInitials($name) ?></a></div>
</nav>

<div class="page-wrap">
<div class="container" style="padding-top:16px;">

    <?php if (count($notifications) === 0): ?>
        <div class="empty-state">
            <div class="empty-icon">🔔</div>
            <div class="empty-title">No Notifications Yet</div>
            <div class="empty-msg">When someone requests blood matching your blood group, a notification will appear here.</div>
        </div>
    <?php else: ?>
        <div class="card">
            <?php foreach ($notifications as $n): ?>
            <div class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>">
                <div class="notif-icon">
                    <?= strpos($n['title'], '✅') !== false ? '✅' : '🩸' ?>
                </div>
                <div style="flex:1;">
                    <div class="notif-title"><?= htmlspecialchars($n['title']) ?></div>
                    <div class="notif-msg"><?= htmlspecialchars($n['message']) ?></div>
                    <div class="notif-time">🕐 <?= date('d M Y, h:i A', strtotime($n['sent_at'])) ?></div>
                    
                    <?php if (!empty($n['request_id'])): ?>
                        <?php if ($n['status'] === 'open'): ?>
                            <div style="margin-top:12px;">
                                <button type="button" onclick="showConfirmModal(<?= $n['request_id'] ?>)" class="btn btn-primary" style="padding:6px 12px; font-size:12px; border-radius:6px; display:inline-block; width:auto; font-weight:600;">
                                    ✅ Accept Request & Donate
                                </button>
                            </div>
                        <?php elseif ($n['status'] === 'fulfilled'): ?>
                            <?php if ($n['accepted_by'] == $uid): ?>
                                <div style="margin-top:12px; font-size:12px; color:#16a34a; font-weight:600; background:#f0fdf4; padding:8px; border-radius:6px; border:1px solid #bbf7d0;">
                                    🎉 You have accepted this request! Check your dashboard for contact details.
                                </div>
                            <?php else: ?>
                                <div style="margin-top:12px; font-size:12px; color:#6b7280; font-weight:600; background:#f3f4f6; padding:8px; border-radius:6px; border:1px solid #e5e7eb;">
                                    ✅ This request has already been fulfilled by another donor.
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>
</div>

<nav class="bottom-nav">
    <a href="dashboard.php"><span>🏠</span><span>Home</span></a>
    <a href="search.php"><span>🔍</span><span>Search</span></a>
    <a href="request_blood.php"><span>🩸</span><span>Request</span></a>
    <a href="notifications.php" class="active"><span>🔔</span><span>Alerts</span></a>
    <a href="logout.php"><span>🚪</span><span>Logout</span></a>
</nav>

<!-- Custom Confirm Modal -->
<div id="confirmModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center; backdrop-filter:blur(2px);">
    <div style="background:white; padding:24px; border-radius:16px; width:90%; max-width:400px; text-align:center; box-shadow:0 10px 25px rgba(0,0,0,0.2); animation: popIn 0.3s ease-out;">
        <div style="font-size:40px; margin-bottom:12px;">🩸</div>
        <h3 style="margin-top:0; color:#111827; font-size:18px;">Confirm Donation</h3>
        <p style="color:#6b7280; font-size:14px; margin-bottom:20px; line-height:1.5;">
            Are you sure you want to accept this blood request?<br><br>
            Your contact details will be shared with the requester so they can reach you immediately.
        </p>
        <div style="display:flex; gap:12px; justify-content:center;">
            <button onclick="closeModal()" class="btn btn-gray" style="flex:1;">Cancel</button>
            <form method="POST" action="accept_request.php" style="flex:1; margin:0;">
                <input type="hidden" name="request_id" id="modalRequestId" value="">
                <button type="submit" class="btn btn-primary" style="width:100%;">✅ Yes, Accept</button>
            </form>
        </div>
    </div>
</div>
<style>
@keyframes popIn {
    0% { transform: scale(0.9); opacity: 0; }
    100% { transform: scale(1); opacity: 1; }
}
</style>

<script>
function showConfirmModal(requestId) {
    document.getElementById('modalRequestId').value = requestId;
    document.getElementById('confirmModal').style.display = 'flex';
}
function closeModal() {
    document.getElementById('confirmModal').style.display = 'none';
}
</script>

<script src="assets/js/main.js"></script>
</body>
</html>
