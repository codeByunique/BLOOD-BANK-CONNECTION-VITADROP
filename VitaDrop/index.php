<?php
session_start();
if (isset($_SESSION['user_id']) || isset($_SESSION['hospital_id']) || isset($_SESSION['blood_bank_id'])) {
    header("Location: dashboard.php"); exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VitaDrop - Connecting Donors, Saving Lives</title>
    <meta name="description" content="VitaDrop connects blood donors with those in need. Find donors, hospitals, and blood banks near you instantly.">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="manifest" href="manifest.json">
    <style>
        .landing {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 32px 20px 100px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .landing-box {
            background: #ffffff;
            border-radius: 28px;
            padding: 40px 24px;
            max-width: 440px;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            box-shadow: 0 20px 50px rgba(0,0,0,0.3);
            animation: fadeInBox 0.6s ease-out;
            position: relative;
            z-index: 1;
        }
        @keyframes fadeInBox {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .landing-logo-img {
            width: 120px;
            height: 120px;
            object-fit: contain;
            margin-bottom: 16px;
            filter: drop-shadow(0 4px 16px rgba(0,0,0,0.3));
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%,100%{ transform: scale(1); }
            50%{ transform: scale(1.05); }
        }
        .landing-title {
            font-size: 36px;
            font-weight: 800;
            color: var(--gray-900);
            margin: 0 0 6px;
            letter-spacing: -0.5px;
        }
        .landing-subtitle {
            font-size: 15px;
            color: var(--gray-600);
            margin: 0 0 28px;
            max-width: 300px;
        }
        .landing-features {
            display: flex;
            gap: 12px;
            margin-bottom: 32px;
            flex-wrap: wrap;
            justify-content: center;
        }
        .landing-feat {
            background: var(--gray-100);
            border: 1px solid var(--gray-200);
            border-radius: 20px;
            padding: 8px 16px;
            color: var(--gray-900);
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .landing-feat img {
            width: 22px;
            height: 22px;
            object-fit: contain;
        }
        .landing-btns {
            display: flex;
            flex-direction: column;
            gap: 12px;
            width: 100%;
            max-width: 320px;
        }
        .landing-hero-img {
            width: 180px;
            height: 180px;
            object-fit: contain;
            margin-bottom: 20px;
            filter: drop-shadow(0 8px 24px rgba(0,0,0,0.4));
        }
        .tagline {
            color: var(--gray-400);
            font-size: 12px;
            margin-top: 24px;
        }
    </style>
</head>
<body>
<div class="landing">
    <div class="landing-box">
        <img src="assets/img/Logo123.png" alt="VitaDrop Logo" class="landing-logo-img">
        <h1 class="landing-title">VitaDrop</h1>
        <p class="landing-subtitle">Connect Blood Donors with People in Need — Instant, Easy, Free</p>

        <div class="landing-features">
            <div class="landing-feat">
                <span>🔔</span><span>Instant Alert</span>
            </div>
            <div class="landing-feat">
                <img src="assets/img/button3.png" alt="Location">
                <span>Nearby Donors</span>
            </div>
            <div class="landing-feat">
                <img src="assets/img/hospital.png" alt="Hospital">
                <span>Hospitals</span>
            </div>
        </div>

        <div class="landing-btns">
            <a href="login.php" style="text-align:center;display:block;padding:14px;border-radius:12px;font-size:16px;font-weight:700;background:#DC2626;color:white;text-decoration:none;box-shadow:0 4px 16px rgba(220,38,38,0.3);">
                Login
            </a>
            <a href="signup.php" style="text-align:center;display:block;padding:14px;border-radius:12px;font-size:16px;font-weight:600;background:white;color:#DC2626;border:2px solid #DC2626;text-decoration:none;">
                Create New Account
            </a>
        </div>

        <p class="tagline">Donate blood. Save lives. 💪</p>
    </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
