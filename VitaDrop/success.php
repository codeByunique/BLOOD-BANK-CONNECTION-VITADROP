<?php
session_start();

// Prevent direct access
if (!isset($_SESSION['signup_success'])) {
    header("Location: signup.php");
    exit();
}

// Unset the session variable after displaying
unset($_SESSION['signup_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Successful - VitaDrop</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <meta http-equiv="refresh" content="5;url=login.php">
    <style>
        .success-page {
            min-height: 100vh;
            background: linear-gradient(160deg, #DC2626 0%, #7f1d1d 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .success-card {
            background: white;
            border-radius: 20px;
            padding: 40px 28px;
            max-width: 380px;
            width: 100%;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .success-card img.logo {
            width: 90px;
            height: 90px;
            object-fit: contain;
            margin-bottom: 16px;
        }
        .success-card h2 {
            font-size: 22px;
            font-weight: 700;
            color: #111;
            margin: 0 0 8px;
        }
        .success-card p {
            font-size: 14px;
            color: #6b7280;
            margin: 0 0 24px;
        }
        .success-icon {
            font-size: 48px;
            margin-bottom: 12px;
        }
        .go-btn {
            display: block;
            background: #DC2626;
            color: white;
            text-decoration: none;
            padding: 14px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 15px;
        }
        .go-btn:hover { background: #B91C1C; }
        .countdown { font-size: 12px; color: #9ca3af; margin-top: 14px; }
    </style>
</head>
<body>
<div class="success-page">
    <div class="success-card">
        <div class="success-icon">✅</div>
        <img src="assets/img/Logo123.png" alt="VitaDrop" class="logo">
        <h2>Welcome to VitaDrop!</h2>
        <p>Your account has been created successfully. You can now log in and start using the platform.</p>
        <img src="assets/img/button4.png" alt="Community" style="width:80px;height:80px;object-fit:contain;margin-bottom:16px;opacity:0.8;">
        <a href="login.php" class="go-btn">Go to Login →</a>
        <div class="countdown">Redirecting automatically in 5 seconds...</div>
    </div>
</div>
</body>
</html>
