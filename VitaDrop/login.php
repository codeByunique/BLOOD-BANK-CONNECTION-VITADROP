<?php
session_start();
require_once 'config/db.php';

if (isset($_SESSION['user_id']) || isset($_SESSION['hospital_id']) || isset($_SESSION['blood_bank_id'])) {
    header("Location: dashboard.php"); exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($login) || empty($password)) {
        $error = 'Please enter your Phone/Email and Password.';
    } else {
        // Check users table
        $stmt = $conn->prepare("SELECT id, name, password, role, city, blood_group, donor_status FROM users WHERE phone = ? OR email = ?");
        $stmt->bind_param("ss", $login, $login);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']     = $user['id'];
            $_SESSION['name']        = $user['name'];
            $_SESSION['role']        = $user['role'];
            $_SESSION['city']        = $user['city'];
            $_SESSION['blood_group'] = $user['blood_group'];
            $_SESSION['donor_status']= $user['donor_status'];
            header("Location: dashboard.php"); exit();
        }

        // Check hospitals table
        $stmt2 = $conn->prepare("SELECT id, name, password, city FROM hospitals WHERE phone = ? OR email = ?");
        $stmt2->bind_param("ss", $login, $login);
        $stmt2->execute();
        $hospital = $stmt2->get_result()->fetch_assoc();

        if ($hospital && password_verify($password, $hospital['password'])) {
            $_SESSION['hospital_id'] = $hospital['id'];
            $_SESSION['name']        = $hospital['name'];
            $_SESSION['role']        = 'hospital';
            $_SESSION['city']        = $hospital['city'];
            header("Location: dashboard.php"); exit();
        }

        // Check blood_banks table
        $stmt3 = $conn->prepare("SELECT id, name, password, city FROM blood_banks WHERE phone = ? OR email = ?");
        $stmt3->bind_param("ss", $login, $login);
        $stmt3->execute();
        $bank = $stmt3->get_result()->fetch_assoc();

        if ($bank && password_verify($password, $bank['password'])) {
            $_SESSION['blood_bank_id'] = $bank['id'];
            $_SESSION['name']          = $bank['name'];
            $_SESSION['role']          = 'blood_bank';
            $_SESSION['city']          = $bank['city'];
            header("Location: dashboard.php"); exit();
        }

        $error = 'Incorrect Phone/Email or Password. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - VitaDrop</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-header">
        <img src="assets/img/Logo123.png" alt="VitaDrop" style="width:80px;height:80px;object-fit:contain;margin-bottom:8px;">
        <h1>VitaDrop</h1>
        <p>Login to your account</p>
    </div>

    <div class="auth-body">
        <?php if ($error): ?>
            <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="form-group">
                <label class="form-label">Phone Number or Email</label>
                <input type="text" name="login" class="form-control"
                       placeholder="9876543210 or email@example.com"
                       value="<?= htmlspecialchars($_POST['login'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control"
                       placeholder="Enter your password" required>
            </div>

            <button type="submit" class="btn btn-primary" style="margin-top:8px;">
                🔑 Login
            </button>
        </form>

        <div class="auth-footer">
            <a href="forgot_password.php" style="color:#6b7280;font-size:13px;">Forgot Password?</a>
        </div>

        <div class="divider-text" style="margin:24px 0;">
            <span>Or</span>
        </div>

        <a href="signup.php" class="btn btn-outline" style="display:block;text-align:center;">
            Create New Account
        </a>

        <div style="text-align:center;margin-top:20px;">
            <a href="index.php" style="font-size:13px;color:#9ca3af;">← Back to Home</a>
        </div>
    </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
