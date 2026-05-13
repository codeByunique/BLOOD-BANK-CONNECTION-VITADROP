<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/cities.php';
require_once 'includes/notify.php';

requireUserLogin();

$user_id   = $_SESSION['user_id'];
$name      = $_SESSION['name'];
$city      = $_SESSION['city'];
$phone     = '';

// Get user's phone and location for pre-fill
$ph = $conn->prepare("SELECT phone FROM users WHERE id = ?");
$ph->bind_param("i", $user_id);
$ph->execute();
$ph_row = $ph->get_result()->fetch_assoc();
$phone = $ph_row['phone'] ?? '';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $blood_group  = trim($_POST['blood_group'] ?? '');
    $req_city     = trim($_POST['city'] ?? '');
    $address      = trim($_POST['address'] ?? '');
    $units        = intval($_POST['units_needed'] ?? 1);
    $urgency      = trim($_POST['urgency'] ?? 'urgent');
    $req_phone    = trim($_POST['phone'] ?? '');
    $for_whom     = trim($_POST['for_whom'] ?? 'self');
    $req_lat      = floatval($_POST['latitude'] ?? 0) ?: null;
    $req_lng      = floatval($_POST['longitude'] ?? 0) ?: null;
    $medical_report = null;

    if (empty($blood_group) || empty($req_city) || empty($req_phone)) {
        $error = 'Blood Group, City and Phone Number are required.';
    } elseif (!preg_match('/^[0-9]{10}$/', $req_phone)) {
        $error = 'Phone number must be 10 digits.';
    } else {
        // Handle optional file upload
        if (!empty($_FILES['medical_report']['name'])) {
            $allowed = ['pdf','jpg','jpeg','png'];
            $ext = strtolower(pathinfo($_FILES['medical_report']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                $error = 'Only PDF, JPG or PNG files are allowed.';
            } elseif ($_FILES['medical_report']['size'] > 2 * 1024 * 1024) {
                $error = 'File size must not exceed 2MB.';
            } else {
                if (!is_dir('uploads')) mkdir('uploads', 0755, true);
                $fname = time() . '_' . basename($_FILES['medical_report']['name']);
                move_uploaded_file($_FILES['medical_report']['tmp_name'], 'uploads/' . $fname);
                $medical_report = $fname;
            }
        }

        if (empty($error)) {
            // Save request lat/lng to user profile if not already set
            if ($req_lat) {
                $sv = $conn->prepare("UPDATE users SET latitude = ?, longitude = ? WHERE id = ? AND (latitude IS NULL OR latitude = 0)");
                $sv->bind_param("ddi", $req_lat, $req_lng, $user_id);
                $sv->execute();
            }
            $stmt = $conn->prepare("INSERT INTO blood_requests (user_id, blood_group, city, address, units_needed, urgency, phone, medical_report, for_whom, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssissssdd", $user_id, $blood_group, $req_city, $address, $units, $urgency, $req_phone, $medical_report, $for_whom, $req_lat, $req_lng);

            if ($stmt->execute()) {
                $request_id = $conn->insert_id;
                $count = notifyMatchingDonors($conn, $request_id, $blood_group, $req_city, $urgency, $req_lat, $req_lng);
                header("Location: dashboard.php?msg=" . urlencode("Request submitted! $count donors have been notified."));
                exit();
            } else {
                $error = 'Something went wrong. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Blood - VitaDrop</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="navbar-brand">
        <a href="dashboard.php" style="color:white;text-decoration:none;">← </a>&nbsp;
        <img src="assets/img/Logo123.png" alt="VitaDrop" style="width:24px;height:24px;object-fit:contain;vertical-align:middle;margin-right:4px;">
        Request Blood
    </div>
    <div class="navbar-right"><a href="profile.php" class="avatar-circle" style="text-decoration:none;"><?= getInitials($name) ?></a></div>
</nav>

<div class="page-wrap">
<div class="container" style="padding-top:20px;">

    <?php if ($error): ?>
        <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card fade-in">
        <div class="card-header" style="display:flex;align-items:center;gap:10px;">
            <img src="assets/img/blood1.png" alt="" style="width:32px;height:32px;object-fit:contain;">
            Blood Request Form
        </div>
        <div class="card-body">
            <form method="POST" action="request_blood.php" enctype="multipart/form-data">
            <!-- Hidden location fields -->
            <input type="hidden" name="latitude" id="latitude">
            <input type="hidden" name="longitude" id="longitude">
            
            <div id="locationStatus" style="background:#f0fdf4;border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:13px;color:#166534;">
                📍 Getting your location for accurate requests...
            </div>

                <div class="form-group">
                    <label class="form-label">Blood Group Needed</label>
                    <select name="blood_group" class="form-control" required>
                        <?= bloodGroupOptions($_POST['blood_group'] ?? '') ?>
                    </select>
                </div>

                <div class="form-group" id="addressGroup" style="display:none;">
                    <label class="form-label">Hospital Full Address</label>
                    <textarea name="address" id="address" class="form-control" rows="2" placeholder="Auto-fetching full address... (You can edit this)"></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">City / Hospital Location</label>
                    <input type="text" name="city" id="city" class="form-control" required placeholder="Auto-fetching city... (You can edit this)" value="<?= htmlspecialchars($_POST['city'] ?? $city) ?>">
                    <div class="form-hint">City is auto-detected but you can edit it manually</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Units Required</label>
                    <select name="units_needed" class="form-control" required>
                        <?php for ($i=1; $i<=10; $i++): ?>
                            <option value="<?=$i?>" <?= (($_POST['units_needed'] ?? 1) == $i) ? 'selected' : '' ?>><?=$i?> Unit<?= $i > 1 ? 's' : '' ?></option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Urgency Level</label>  
                    <select name="urgency" class="form-control" required>
                        <option value="urgent" <?= (($_POST['urgency'] ?? 'urgent') === 'urgent') ? 'selected' : '' ?>>🚨 Urgent - Need Now</option>
                        <option value="today" <?= (($_POST['urgency'] ?? '') === 'today') ? 'selected' : '' ?>>📅 Need Today</option>
                        <option value="flexible" <?= (($_POST['urgency'] ?? '') === 'flexible') ? 'selected' : '' ?>>🕐 Flexible</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Contact Number</label>
                    <input type="tel" name="phone" class="form-control"
                           placeholder="10 digit phone number"
                           maxlength="10"
                           value="<?= htmlspecialchars($_POST['phone'] ?? $phone) ?>" required>
                    <div class="form-hint">Donors will contact you on this number</div>
                </div>

                <div class="form-group">
                    <label class="form-label">This request is for?</label>
                    <select name="for_whom" class="form-control">
                        <option value="self">Myself</option>
                        <option value="family">Family Member</option>
                        <option value="other">Someone Else</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        Medical Report
                        <span class="optional-tag">(Optional)</span>
                    </label>
                    <input type="file" name="medical_report" class="form-control"
                           accept=".pdf,.jpg,.jpeg,.png">
                    <div class="form-hint">📎 Uploading a report helps donors trust your request. PDF/JPG/PNG — max 2MB</div>
                </div>

                <button type="submit" class="btn btn-primary" style="margin-top:8px;">
                    🚀 Submit Request
                </button>
            </form>
        </div>
    </div>

    <div style="background:#FEF2F2;border-radius:12px;padding:16px;margin-top:12px;font-size:13px;color:#991B1B;">
        💡 <strong>How it works:</strong> After submitting, all matching donors nearby will be <strong>instantly notified</strong>. An available donor will accept and call you directly.
    </div>
</div>
</div>

<nav class="bottom-nav">
    <a href="dashboard.php"><span>🏠</span><span>Home</span></a>
    <a href="search.php"><span>🔍</span><span>Search</span></a>
    <a href="request_blood.php" class="active"><span>🩸</span><span>Request</span></a>
    <a href="notifications.php"><span>🔔</span><span>Alerts</span></a>
    <a href="logout.php"><span>🚪</span><span>Logout</span></a>
</nav>
<script>
// Capture location on page load
const statusDiv = document.getElementById('locationStatus');
const addressGroup = document.getElementById('addressGroup');
const cityInput = document.getElementById('city');
const addressInput = document.getElementById('address');

if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(
        async pos => {
            const lat = pos.coords.latitude;
            const lng = pos.coords.longitude;
            document.getElementById('latitude').value = lat;
            document.getElementById('longitude').value = lng;
            statusDiv.innerHTML = '📍 Fetching full hospital address from map...';
            
            try {
                const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`);
                const data = await res.json();
                
                if (data && data.address) {
                    const fullAddr = data.display_name;
                    const city = data.address.city || data.address.town || data.address.state_district || data.address.county || 'Unknown City';
                    
                    addressInput.value = fullAddr;
                    if(!cityInput.value || cityInput.value === '<?= htmlspecialchars($city) ?>') {
                        cityInput.value = city;
                    }
                    addressGroup.style.display = 'block';
                    
                    statusDiv.innerHTML = '✅ Location & Address captured. You can edit them if needed.';
                    statusDiv.style.background = '#f0fdf4';
                    statusDiv.style.color = '#166534';
                } else {
                    throw new Error('No address found');
                }
            } catch(e) {
                statusDiv.innerHTML = '⚠️ Location captured, but failed to fetch address. Please enter manually.';
                statusDiv.style.background = '#fef3c7';
                statusDiv.style.color = '#92400e';
                addressGroup.style.display = 'block';
            }
        },
        err => {
            statusDiv.innerHTML = '⚠️ Location access denied. Please enter details manually.';
            statusDiv.style.background = '#fef3c7';
            statusDiv.style.color = '#92400e';
            addressGroup.style.display = 'block';
        },
        { timeout: 8000 }
    );
} else {
    statusDiv.innerHTML = '⚠️ Location not supported by your browser';
    statusDiv.style.background = '#fef3c7';
    addressGroup.style.display = 'block';
}
</script>

<script src="assets/js/main.js"></script>
</body>
</html>
