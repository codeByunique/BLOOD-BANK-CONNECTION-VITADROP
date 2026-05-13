<?php
session_start();
require_once 'config/db.php';
require_once 'includes/cities.php';

if (isset($_SESSION['user_id']) || isset($_SESSION['hospital_id']) || isset($_SESSION['blood_bank_id'])) {
    header("Location: dashboard.php"); exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role        = trim($_POST['role'] ?? 'user');
    $name        = trim($_POST['name'] ?? '');
    $phone       = trim($_POST['phone'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $city        = trim($_POST['city'] ?? '');
    $address     = trim($_POST['address'] ?? '');
    $password    = trim($_POST['password'] ?? '');
    $blood_group = trim($_POST['blood_group'] ?? '');
    $license     = trim($_POST['license_number'] ?? '');
    $latitude    = floatval($_POST['latitude'] ?? 0);
    $longitude   = floatval($_POST['longitude'] ?? 0);
    $lat = $latitude ?: null;
    $lng = $longitude ?: null;

    if (empty($name) || empty($phone) || empty($email) || empty($city) || empty($password)) {
        $error = 'All required fields must be filled.';
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error = 'Phone number must be 10 digits.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($role === 'donor' && empty($blood_group)) {
        $error = 'Blood Group is required for donors.';
    } elseif (in_array($role, ['hospital','blood_bank']) && empty($license)) {
        $error = 'License/Registration Number is required.';
    } else {
        $hashed = password_hash($password, PASSWORD_BCRYPT);

        if ($role === 'user' || $role === 'donor') {
            $check = $conn->prepare("SELECT id FROM users WHERE phone = ? OR email = ?");
            $check->bind_param("ss", $phone, $email);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $error = 'This phone or email is already registered.';
            } else {
                $bg = $role === 'donor' ? $blood_group : null;
                $stmt = $conn->prepare("INSERT INTO users (name, phone, email, city, address, password, role, blood_group, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssssssdd", $name, $phone, $email, $city, $address, $hashed, $role, $bg, $lat, $lng);
                if ($stmt->execute()) {
                    $success = 'success_user';
                } else { $error = 'Registration failed. Please try again.'; }
            }
        } elseif ($role === 'hospital') {
            $check = $conn->prepare("SELECT id FROM hospitals WHERE phone = ? OR email = ?");
            $check->bind_param("ss", $phone, $email);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $error = 'This phone or email is already registered.';
            } else {
                $stmt = $conn->prepare("INSERT INTO hospitals (name, phone, email, city, address, password, license_number, latitude, longitude, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
                $stmt->bind_param("sssssssdd", $name, $phone, $email, $city, $address, $hashed, $license, $lat, $lng);
                if ($stmt->execute()) { $success = 'success_hospital'; }
                else { $error = 'Registration failed. Please try again.'; }
            }
        } elseif ($role === 'blood_bank') {
            $check = $conn->prepare("SELECT id FROM blood_banks WHERE phone = ? OR email = ?");
            $check->bind_param("ss", $phone, $email);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $error = 'This phone or email is already registered.';
            } else {
                $stmt = $conn->prepare("INSERT INTO blood_banks (name, phone, email, city, address, password, license_number, latitude, longitude, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
                $stmt->bind_param("sssssssdd", $name, $phone, $email, $city, $address, $hashed, $license, $lat, $lng);
                if ($stmt->execute()) { $success = 'success_bank'; }
                else { $error = 'Registration failed. Please try again.'; }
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
    <title>Register - VitaDrop</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-header">
        <img src="assets/img/Logo123.png" alt="VitaDrop" style="width:80px;height:80px;object-fit:contain;margin-bottom:8px;">
        <h1>Create Account</h1>
        <p>Choose your account type</p>
    </div>

    <div class="auth-body">

        <?php if ($error): ?>
            <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success === 'success_user'): ?>
            <div class="alert alert-success">
                ✅ Account created! <a href="login.php" style="font-weight:700;">Login Now →</a>
            </div>
        <?php elseif ($success === 'success_hospital' || $success === 'success_bank'): ?>
            <div class="alert alert-info" style="background:#dbeafe;color:#1e40af;">
                ✅ Registration submitted!<br>
                <strong>Your account is pending admin approval.</strong> You will be notified once approved. This usually takes 24-48 hours.
                <br><a href="login.php" style="font-weight:700;">Back to Login →</a>
            </div>
        <?php endif; ?>

        <form method="POST" action="signup.php" id="signupForm">

            <!-- Hidden location fields -->
            <input type="hidden" name="latitude" id="latitude">
            <input type="hidden" name="longitude" id="longitude">

            <!-- Role Selection -->
            <div class="form-label" style="margin-bottom:10px;">Who are you?</div>
            <div class="role-grid">
                <label class="role-option">
                    <input type="radio" name="role" value="user" <?= (($_POST['role'] ?? 'user') === 'user') ? 'checked' : '' ?> onchange="onRoleChange(this.value)">
                    <div class="role-card">
                        <span class="role-icon">👤</span>
                        <span class="role-name">User</span>
                        <span style="font-size:11px;color:#9ca3af;">Need blood</span>
                    </div>
                </label>
                <label class="role-option">
                    <input type="radio" name="role" value="donor" <?= (($_POST['role'] ?? '') === 'donor') ? 'checked' : '' ?> onchange="onRoleChange(this.value)">
                    <div class="role-card">
                        <span class="role-icon">🩸</span>
                        <span class="role-name">Donor</span>
                        <span style="font-size:11px;color:#9ca3af;">Want to donate</span>
                    </div>
                </label>
                <label class="role-option">
                    <input type="radio" name="role" value="hospital" <?= (($_POST['role'] ?? '') === 'hospital') ? 'checked' : '' ?> onchange="onRoleChange(this.value)">
                    <div class="role-card">
                        <span class="role-icon">🏥</span>
                        <span class="role-name">Hospital</span>
                        <span style="font-size:11px;color:#9ca3af;">Verified only</span>
                    </div>
                </label>
                <label class="role-option">
                    <input type="radio" name="role" value="blood_bank" <?= (($_POST['role'] ?? '') === 'blood_bank') ? 'checked' : '' ?> onchange="onRoleChange(this.value)">
                    <div class="role-card">
                        <span class="role-icon">🏦</span>
                        <span class="role-name">Blood Bank</span>
                        <span style="font-size:11px;color:#9ca3af;">Verified only</span>
                    </div>
                </label>
            </div>

            <!-- Hospital/Blood Bank notice -->
            <div id="orgNotice" style="display:none;background:#fef3c7;border-radius:8px;padding:12px;margin-bottom:16px;font-size:13px;color:#92400e;">
                ⚠️ <strong>Hospital & Blood Bank accounts require admin verification.</strong>
                After registration, your account will be reviewed within 24-48 hours before it appears in search results.
                You must provide a valid Government Registration / License Number.
            </div>

            <div class="form-group">
                <label class="form-label" id="nameLabel">Full Name</label>
                <input type="text" name="name" class="form-control"
                       placeholder="Enter full name"
                       value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">Phone Number</label>
                <input type="tel" name="phone" class="form-control"
                       placeholder="10 digit phone number" maxlength="10"
                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
                <div class="form-hint">SMS & WhatsApp alerts will be sent to this number</div>
            </div>

            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control"
                       placeholder="your@email.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                <div class="form-hint">For email notifications & password reset</div>
            </div>

            <div class="form-group" id="addressGroup" style="display:none;">
                <label class="form-label">Full Address</label>
                <textarea name="address" id="address" class="form-control" rows="2" placeholder="Auto-fetching full address... (You can edit this)"></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">City</label>
                <input type="text" name="city" id="city" class="form-control" required placeholder="Auto-fetching city... (You can edit this)">
                <div class="form-hint">City is auto-detected but you can edit it manually</div>
            </div>

            <!-- Donor only: Blood Group -->
            <div class="form-group" id="bloodGroupField" style="display:none;">
                <label class="form-label">Your Blood Group</label>
                <select name="blood_group" class="form-control" id="bloodGroupSelect">
                    <?= bloodGroupOptions($_POST['blood_group'] ?? '') ?>
                </select>
            </div>

            <!-- Hospital/Blood Bank only: License Number -->
            <div class="form-group" id="licenseField" style="display:none;">
                <label class="form-label">Government Registration / License Number</label>
                <input type="text" name="license_number" class="form-control"
                       placeholder="e.g. MH-HOS-2024-12345"
                       value="<?= htmlspecialchars($_POST['license_number'] ?? '') ?>">
                <div class="form-hint">Required for verification — must be valid govt. issued number</div>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control"
                       placeholder="At least 6 characters" required>
            </div>

            <!-- Location status -->
            <div id="locationStatus" style="background:#f0fdf4;border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:13px;color:#166534;">
                📍 Getting your location for accurate distance search...
            </div>

            <button type="submit" class="btn btn-primary">
                ✅ Create Account
            </button>
        </form>

        <div class="auth-footer" style="margin-top:20px;">
            Already have an account? <a href="login.php">Login</a>
        </div>
    </div>
</div>

<script src="assets/js/main.js"></script>
<script>
function onRoleChange(role) {
    const bgField = document.getElementById('bloodGroupField');
    const bgSelect = document.getElementById('bloodGroupSelect');
    const licenseField = document.getElementById('licenseField');
    const orgNotice = document.getElementById('orgNotice');
    const nameLabel = document.getElementById('nameLabel');
    const licenseInput = licenseField.querySelector('input');

    bgField.style.display = (role === 'donor') ? 'block' : 'none';
    bgSelect.required = (role === 'donor');

    const isOrg = (role === 'hospital' || role === 'blood_bank');
    licenseField.style.display = isOrg ? 'block' : 'none';
    orgNotice.style.display = isOrg ? 'block' : 'none';
    licenseInput.required = isOrg;

    nameLabel.textContent = role === 'hospital' ? 'Hospital Name' :
                            role === 'blood_bank' ? 'Blood Bank Name' : 'Full Name';
}

// Get location on page load
window.addEventListener('DOMContentLoaded', () => {
    const checked = document.querySelector('input[name="role"]:checked');
    if (checked) onRoleChange(checked.value);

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
                statusDiv.innerHTML = '📍 Fetching full address from map...';
                
                try {
                    const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`);
                    const data = await res.json();
                    
                    if (data && data.address) {
                        const fullAddr = data.display_name;
                        const city = data.address.city || data.address.town || data.address.state_district || data.address.county || 'Unknown City';
                        
                        addressInput.value = fullAddr;
                        cityInput.value = city;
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
});
</script>
</body>
</html>
