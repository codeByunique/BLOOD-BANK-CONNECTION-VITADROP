<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/notify.php';

header('Content-Type: application/json');
requireUserLogin();

if ($_SESSION['role'] !== 'donor') {
    echo json_encode(['success' => false, 'message' => 'Only donors can respond to requests.']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$request_id = intval($data['request_id'] ?? 0);
$response   = $data['response'] ?? '';
$donor_id   = $_SESSION['user_id'];

if (!in_array($response, ['accepted', 'declined']) || $request_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit();
}

// Check if already responded
$check = $conn->prepare("SELECT id FROM donor_responses WHERE request_id = ? AND donor_id = ?");
$check->bind_param("ii", $request_id, $donor_id);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'You have already responded to this request.']);
    exit();
}

// Save response
$stmt = $conn->prepare("INSERT INTO donor_responses (request_id, donor_id, response) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $request_id, $donor_id, $response);
$stmt->execute();

if ($response === 'accepted') {
    // Get requester details
    $req = $conn->prepare("SELECT r.phone, r.user_id, r.blood_group, r.city, u.name as uname, u.email FROM blood_requests r JOIN users u ON r.user_id = u.id WHERE r.id = ?");
    $req->bind_param("i", $request_id);
    $req->execute();
    $request = $req->get_result()->fetch_assoc();

    // Get donor details
    $don = $conn->prepare("SELECT name, phone, email FROM users WHERE id = ?");
    $don->bind_param("i", $donor_id);
    $don->execute();
    $donor = $don->get_result()->fetch_assoc();

    // Notify requester
    saveNotification($conn, 'user', $request['user_id'], $request_id,
        '✅ Donor Found!',
        $donor['name'] . " has accepted your " . $request['blood_group'] . " blood request. Phone: " . $donor['phone']
    );
    sendEmail($request['email'], $request['uname'],
        '✅ Donor Found - VitaDrop',
        $donor['name'] . " has accepted your " . $request['blood_group'] . " blood request. Contact them at: " . $donor['phone']
    );

    // Mark donor as busy
    $busy = $conn->prepare("UPDATE users SET donor_status = 'busy' WHERE id = ?");
    $busy->bind_param("i", $donor_id);
    $busy->execute();
    $_SESSION['donor_status'] = 'busy';

    echo json_encode([
        'success'  => true,
        'message'  => '✅ Accepted! The receiver has been notified.',
        'phone'    => $request['phone']
    ]);
} else {
    echo json_encode(['success' => true, 'message' => 'Request declined.']);
}
?>
