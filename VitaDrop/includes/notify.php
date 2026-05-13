<?php
require_once __DIR__ . '/../config/db.php';

// =============================================
// VitaDrop - Notification Functions
// =============================================

// Save notification to database
function saveNotification($conn, $recipient_type, $recipient_id, $request_id, $title, $message) {
    $stmt = $conn->prepare("INSERT INTO notifications (recipient_type, recipient_id, request_id, title, message) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("siiss", $recipient_type, $recipient_id, $request_id, $title, $message);
    $stmt->execute();
}

// Send Email Notification (uses PHP mail())
function sendEmail($to_email, $to_name, $subject, $message) {
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . MAIL_FROM_NAME . " <" . MAIL_FROM . ">\r\n";

    $html_message = "
    <html><body style='font-family:Arial;max-width:600px;margin:auto;'>
        <div style='background:#DC2626;padding:20px;text-align:center;'>
            <h1 style='color:white;margin:0;'>🩸 VitaDrop</h1>
        </div>
        <div style='padding:30px;background:#f9fafb;'>
            <p>Hello <strong>$to_name</strong>,</p>
            <p>$message</p>
            <a href='" . APP_URL . "/dashboard.php' style='display:inline-block;padding:12px 24px;background:#DC2626;color:white;text-decoration:none;border-radius:8px;margin-top:16px;'>Open VitaDrop</a>
        </div>
        <div style='padding:16px;text-align:center;color:#9ca3af;font-size:12px;'>
            VitaDrop - Connecting Donors, Saving Lives
        </div>
    </body></html>";

    @mail($to_email, $subject, $html_message, $headers);
}

// Send SMS via Fast2SMS
function sendSMS($phone, $message) {
    if (FAST2SMS_API_KEY === 'YOUR_FAST2SMS_API_KEY') return; // Not configured

    $url = "https://www.fast2sms.com/dev/bulkV2";
    $data = [
        'authorization' => FAST2SMS_API_KEY,
        'message' => $message,
        'language' => 'english',
        'route' => 'q',
        'numbers' => $phone,
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_exec($ch);
    curl_close($ch);
}

// Notify all matching available donors when a request is submitted
function notifyMatchingDonors($conn, $request_id, $blood_group, $city, $urgency, $lat = 0, $lng = 0) {
    $urgency_text = ['urgent' => 'URGENT', 'today' => 'Today', 'flexible' => 'Flexible'];
    $urgency_label = $urgency_text[$urgency] ?? 'Urgent';

    // Find matching available donors within 30km or same city string if location fails
    if ($lat && $lng) {
        $stmt = $conn->prepare("
            SELECT id, name, email, phone,
            (6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))) AS distance
            FROM users
            WHERE role = 'donor'
            AND blood_group = ?
            AND donor_status = 'available'
            AND (last_donated IS NULL OR last_donated <= DATE_SUB(NOW(), INTERVAL 90 DAY))
            HAVING distance <= 30 OR distance IS NULL
            ORDER BY distance ASC
        ");
        $stmt->bind_param("ddds", $lat, $lng, $lat, $blood_group);
    } else {
        $stmt = $conn->prepare("
            SELECT id, name, email, phone FROM users
            WHERE role = 'donor'
            AND blood_group = ?
            AND city LIKE ?
            AND donor_status = 'available'
            AND (last_donated IS NULL OR last_donated <= DATE_SUB(NOW(), INTERVAL 90 DAY))
        ");
        $cityPattern = "%" . trim($city) . "%";
        $stmt->bind_param("ss", $blood_group, $cityPattern);
    }
    
    $stmt->execute();
    $donors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $title = "🩸 Blood Required - $blood_group";
    $msg_body = "$blood_group blood required in $city. Priority: $urgency_label. Please check VitaDrop and respond.";

    foreach ($donors as $donor) {
        // Save in-app notification
        saveNotification($conn, 'user', $donor['id'], $request_id, $title, $msg_body);
        // Send email
        sendEmail($donor['email'], $donor['name'], $title, $msg_body);
        // Send SMS
        sendSMS($donor['phone'], "VitaDrop Alert: $blood_group blood needed in $city ($urgency_label). Open app to respond.");
    }

    return count($donors); // Return how many donors notified
}
?>
