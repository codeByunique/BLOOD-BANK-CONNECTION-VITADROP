<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';

header('Content-Type: application/json');
requireUserLogin();

if ($_SESSION['role'] !== 'donor') {
    echo json_encode(['success' => false, 'message' => 'Only donors can change status.']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$status = $data['status'] ?? 'available';
$allowed = ['available', 'busy', 'not_available'];

if (!in_array($status, $allowed)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status.']);
    exit();
}

$uid = $_SESSION['user_id'];
$stmt = $conn->prepare("UPDATE users SET donor_status = ? WHERE id = ?");
$stmt->bind_param("si", $status, $uid);

if ($stmt->execute()) {
    $_SESSION['donor_status'] = $status;
    echo json_encode(['success' => true, 'status' => $status]);
} else {
    echo json_encode(['success' => false, 'message' => 'Update failed.']);
}
?>
