<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['pending_email'])) {
    header("Location: register.php");
    exit();
}

$email = $_SESSION['pending_email'];
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enteredOtp = trim($_POST['otp_code']);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND otp_code = ?");
    $stmt->execute([$email, $enteredOtp]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $update = $pdo->prepare("UPDATE users SET is_verified = 1, otp_code = NULL WHERE id = ?");
        $update->execute([$user['id']]);

        unset($_SESSION['pending_email'], $_SESSION['smtp_status']);
        $_SESSION['verify_success'] = "Email verified via SMTP! You can now log in.";
        header("Location: login.php?role=" . $user['role']);
        exit();
    } else {
        $error = "Invalid OTP code! Please check your email inbox and try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Verify OTP - EduFlow University</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="uni-header">
    <div class="uni-brand">
        <h1>EDUFLOW UNIVERSITY</h1>
        <p>SMTP Two-Step Email Verification</p>
    </div>
</header>

<div class="login-box">
    <h3 style="color:#002147; margin-bottom:10px;">Verify Your Email</h3>
    <p style="font-size:13px; color:#475569; margin-bottom:15px;">
        We sent a 6-digit verification code to <b><?php echo htmlspecialchars($email); ?></b>. Check your Inbox or Spam folder.
    </p>

    <?php if (!empty($_SESSION['smtp_status'])): ?>
        <div class="alert alert-success" style="font-size:13px;">
            <?php echo htmlspecialchars($_SESSION['smtp_status']); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" action="verify_otp.php">
        <label>Enter 6-Digit OTP</label>
        <input type="text" name="otp_code" maxlength="6" placeholder="Enter 6-digit code" required>
        <button type="submit" class="btn" style="width:100%;">Verify Account</button>
    </form>
</div>

</body>
</html>