<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';

requireLogin();

$role = $_SESSION['role'] ?? '';
$stock = $_POST['stock'] ?? [];
$type  = $_POST['type'] ?? '';

if ($type === 'hospital' && $role === 'hospital' && isset($_SESSION['hospital_id'])) {
    $hid = $_SESSION['hospital_id'];
    foreach ($stock as $bg => $units) {
        $units = max(0, intval($units));
        $stmt = $conn->prepare("INSERT INTO hospital_blood_stock (hospital_id, blood_group, units) VALUES (?, ?, ?)
                                ON DUPLICATE KEY UPDATE units = ?, updated_at = NOW()");
        $stmt->bind_param("isii", $hid, $bg, $units, $units);
        $stmt->execute();
    }
    header("Location: dashboard.php?msg=" . urlencode("Stock updated successfully!"));
    exit();

} elseif ($type === 'blood_bank' && $role === 'blood_bank' && isset($_SESSION['blood_bank_id'])) {
    $bid = $_SESSION['blood_bank_id'];
    foreach ($stock as $bg => $units) {
        $units = max(0, intval($units));
        $stmt = $conn->prepare("INSERT INTO blood_bank_stock (blood_bank_id, blood_group, units) VALUES (?, ?, ?)
                                ON DUPLICATE KEY UPDATE units = ?, updated_at = NOW()");
        $stmt->bind_param("isii", $bid, $bg, $units, $units);
        $stmt->execute();
    }
    header("Location: dashboard.php?msg=" . urlencode("Stock updated successfully!"));
    exit();
}

header("Location: dashboard.php");
exit();
?>
