<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'])) {
    $request_id = intval($_POST['request_id']);
    $donor_id = $_SESSION['user_id'];
    
    // Check if request is still open
    $check = $conn->prepare("SELECT status FROM blood_requests WHERE id = ?");
    $check->bind_param("i", $request_id);
    $check->execute();
    $row = $check->get_result()->fetch_assoc();
    
    if ($row && $row['status'] === 'open') {
        // Mark as fulfilled and set accepted_by
        $stmt = $conn->prepare("UPDATE blood_requests SET status = 'fulfilled', accepted_by = ? WHERE id = ?");
        $stmt->bind_param("ii", $donor_id, $request_id);
        if ($stmt->execute()) {
            // Send a global notification or just redirect back
            header("Location: dashboard.php?msg=" . urlencode("You have accepted the blood request! Contact details are now available."));
            exit();
        } else {
            header("Location: notifications.php?error=" . urlencode("Failed to accept request."));
            exit();
        }
    } else {
        header("Location: notifications.php?error=" . urlencode("This request has already been fulfilled by someone else or cancelled."));
        exit();
    }
} else {
    header("Location: notifications.php");
    exit();
}
?>
