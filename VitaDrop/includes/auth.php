<?php
// =============================================
// VitaDrop - Auth Helper Functions
// =============================================

function requireLogin() {
    if (!isset($_SESSION['user_id']) && !isset($_SESSION['hospital_id']) && !isset($_SESSION['blood_bank_id'])) {
        header("Location: login.php");
        exit();
    }
}

function requireUserLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) || isset($_SESSION['hospital_id']) || isset($_SESSION['blood_bank_id']);
}

function getRole() {
    return $_SESSION['role'] ?? null;
}

function getCurrentId() {
    if (isset($_SESSION['user_id'])) return $_SESSION['user_id'];
    if (isset($_SESSION['hospital_id'])) return $_SESSION['hospital_id'];
    if (isset($_SESSION['blood_bank_id'])) return $_SESSION['blood_bank_id'];
    return null;
}

function getCurrentName() {
    return $_SESSION['name'] ?? 'User';
}

function getInitials($name) {
    $words = explode(' ', trim($name));
    $initials = '';
    foreach ($words as $word) {
        if (!empty($word)) $initials .= strtoupper($word[0]);
        if (strlen($initials) >= 2) break;
    }
    return $initials ?: 'U';
}

function getUnreadNotificationCount($conn) {
    if (!isset($_SESSION['user_id'])) return 0;
    $id = $_SESSION['user_id'];
    $role = 'user';
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE recipient_type = ? AND recipient_id = ? AND is_read = 0");
    $stmt->bind_param("si", $role, $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row['cnt'] ?? 0;
}
?>
