<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';

requireLogin();

$uid = $_SESSION['user_id'] ?? $_SESSION['hospital_id'] ?? $_SESSION['blood_bank_id'];
$role = $_SESSION['role'];

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    header("Location: logout.php");
    exit();
}

// Map role names
$roleNames = [
    'user' => 'Individual User',
    'donor' => 'Blood Donor',
    'hospital' => 'Hospital',
    'blood_bank' => 'Blood Bank'
];
$displayRole = $roleNames[$role] ?? ucfirst($role);

$initials = getInitials($user['name']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - VitaDrop</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .profile-header {
            background: var(--red);
            padding: 40px 20px 60px;
            text-align: center;
            color: white;
            border-radius: 0 0 30px 30px;
            margin-bottom: -40px;
        }
        .profile-avatar-large {
            width: 80px; height: 80px;
            background: white; color: var(--red);
            font-size: 32px; font-weight: 700;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .profile-card {
            background: white;
            border-radius: 20px;
            padding: 24px;
            box-shadow: var(--shadow-md);
            margin-bottom: 24px;
        }
        .profile-item {
            padding: 12px 0;
            border-bottom: 1px solid var(--gray-100);
        }
        .profile-item:last-child {
            border-bottom: none;
        }
        .profile-label {
            font-size: 12px;
            color: var(--gray-400);
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 4px;
        }
        .profile-val {
            font-size: 16px;
            font-weight: 500;
            color: var(--gray-900);
        }
    </style>
</head>
<body>
    <div class="page-header" style="background:transparent;box-shadow:none;color:white;position:absolute;top:0;left:0;right:0;">
        <a href="dashboard.php" class="back-btn" style="color:white;text-decoration:none;">← Back</a>
    </div>

    <div class="profile-header">
        <div class="profile-avatar-large"><?= $initials ?></div>
        <h1 style="font-size:22px;margin:0;font-weight:600;"><?= htmlspecialchars($user['name']) ?></h1>
        <div style="font-size:14px;opacity:0.9;margin-top:4px;"><?= $displayRole ?></div>
    </div>

    <div class="container" style="padding-top:40px;">
        <div class="profile-card fade-in">
            <h3 class="section-title" style="padding-top:0;">Account Details</h3>
            
            <div class="profile-item">
                <div class="profile-label">Email Address</div>
                <div class="profile-val"><?= htmlspecialchars($user['email']) ?></div>
            </div>
            <div class="profile-item">
                <div class="profile-label">Phone Number</div>
                <div class="profile-val"><?= htmlspecialchars($user['phone']) ?></div>
            </div>
            
            <?php if ($role === 'donor' || $role === 'user'): ?>
            <div class="profile-item">
                <div class="profile-label">Blood Group</div>
                <div class="profile-val" style="color:var(--red);font-weight:700;"><?= htmlspecialchars($user['blood_group']) ?></div>
            </div>
            <?php endif; ?>
            
            <div class="profile-item">
                <div class="profile-label">City / Location</div>
                <div class="profile-val"><?= htmlspecialchars($user['city']) ?></div>
            </div>
        </div>

        <a href="logout.php" class="btn btn-outline" style="background:white;margin-bottom:40px;">🚪 Logout</a>
    </div>

    <?php include 'includes/bottom_nav.php'; ?>
</body>
</html>
