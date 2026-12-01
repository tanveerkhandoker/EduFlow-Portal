<?php
session_start();
require_once 'config/db.php';
require_once 'config/smtp_mail.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userCode = trim($_POST['user_code']);
    $fullName = trim($_POST['full_name']);
    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);
    $role     = $_POST['role'];
    $otp      = strval(rand(100000, 999999));

    try {
        $stmt = $pdo->prepare("INSERT INTO users (user_code, full_name, email, password, role, otp_code, is_verified) VALUES (?, ?, ?, ?, ?, ?, 0)");
        $stmt->execute([$userCode, $fullName, $email, $password, $role, $otp]);

        $mailResult = sendSmtpOtp($email, $fullName, $otp);

        $_SESSION['pending_email'] = $email;
        $_SESSION['smtp_status']   = $mailResult['message'];
        $_SESSION['demo_otp']      = ($mailResult['mode'] !== 'live') ? $otp : null;

        header("Location: verify_otp.php");
        exit();
    } catch (PDOException $e) {
        $error = "User ID or Email is already registered!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register Account - EduFlow University</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="uni-header">
    <div class="uni-brand">
        <h1>EDUFLOW UNIVERSITY</h1>
        <p>New Account Registration with SMTP Email Verification</p>
    </div>
    <nav class="uni-nav">
        <a href="index.php">← Home</a>
        <a href="login.php">Login</a>
    </nav>
</header>

<div class="login-box">
    <h3 style="color:#002147; margin-bottom:15px;">Create Academic Account</h3>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" action="register.php">
        <label>Account Role</label>
        <select name="role" required>
            <option value="student">Student</option>
            <option value="teacher">Teacher / Faculty</option>
        </select>

        <label>Student / Teacher ID</label>
        <input type="text" name="user_code" placeholder="e.g., 2243081150 or T-105" required>

        <label>Full Name</label>
        <input type="text" name="full_name" placeholder="Enter your full name" required>

        <label>Email Address (OTP will be sent here)</label>
        <input type="email" name="email" placeholder="yourname@gmail.com" required>

        <label>Password</label>
        <input type="password" name="password" placeholder="Create a password" required>

        <button type="submit" class="btn btn-gold" style="width:100%;">Register & Send SMTP OTP</button>
    </form>
</div>

</body>
</html>