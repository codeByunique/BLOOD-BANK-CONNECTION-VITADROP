<?php
include 'config/db.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);

    if (empty($email)) {
        echo "<script>alert('Please enter your email address.'); window.location='forgot_password.php';</script>";
        exit();
    }

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $token   = bin2hex(random_bytes(50));
        $expires = date("Y-m-d H:i:s", strtotime("+1 hour"));

        $stmt = $conn->prepare("UPDATE users SET reset_token=?, reset_expires=? WHERE email=?");
        $stmt->bind_param("sss", $token, $expires, $email);
        $stmt->execute();

        $reset_link = "http://localhost/blood_bank/reset_password.php?token=$token";
        $subject = "VitaDrop - Password Reset Request";
        $message = "Click this link to reset your password: $reset_link\n\nThis link is valid for 1 hour.";
        $headers = "From: support@vitadrop.com";

        if (mail($email, $subject, $message, $headers)) {
            echo "<script>alert('Password reset link sent! Check your email.'); window.location='login.php';</script>";
        } else {
            echo "<script>alert('Error sending email. Please try again later.'); window.location='forgot_password.php';</script>";
        }
    } else {
        echo "<script>alert('No account found with this email address.'); window.location='forgot_password.php';</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - VitaDrop</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-header">
        <img src="assets/img/Logo123.png" alt="VitaDrop" style="width:80px;height:80px;object-fit:contain;margin-bottom:8px;">
        <h1>Forgot Password</h1>
        <p>Enter your email to reset your password</p>
    </div>

    <div class="auth-body">
        <form action="forgot_password.php" method="POST">
            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control"
                       placeholder="your@email.com" required>
            </div>
            <button type="submit" class="btn btn-primary">Send Reset Link</button>
        </form>

        <div style="text-align:center;margin-top:20px;">
            <a href="login.php" style="font-size:13px;color:#9ca3af;">← Back to Login</a>
        </div>
    </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
