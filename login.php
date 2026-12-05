<?php
session_start();
require_once 'config/db.php';

$selectedRole = isset($_GET['role']) && in_array($_GET['role'], ['student', 'teacher', 'admin']) ? $_GET['role'] : 'student';
$error = "";

// Generate simple math security check
if (!isset($_SESSION['captcha_a']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['captcha_a'] = rand(10, 19);
    $_SESSION['captcha_b'] = rand(1, 9);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userCode = trim($_POST['user_code']);
    $password = trim($_POST['password']);
    $role     = $_POST['role'];
    $captcha  = intval($_POST['captcha']);
    $expected = $_SESSION['captcha_a'] - $_SESSION['captcha_b'];

    if ($captcha !== $expected) {
        $error = "Incorrect security math answer! Please try again.";
        $_SESSION['captcha_a'] = rand(10, 19);
        $_SESSION['captcha_b'] = rand(1, 9);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE user_code = ? AND password = ? AND role = ?");
        $stmt->execute([$userCode, $password, $role]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            if ($user['is_verified'] == 0) {
                $_SESSION['pending_email'] = $user['email'];
                $_SESSION['smtp_status'] = "Account not verified yet. Please enter your OTP.";
                header("Location: verify_otp.php");
                exit();
            }

            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_code'] = $user['user_code'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];

            if ($role === 'admin') {
                header("Location: admin_panel.php");
            } elseif ($role === 'teacher') {
                header("Location: teacher_panel.php");
            } else {
                header("Location: student_panel.php");
            }
            exit();
        } else {
            $error = "Invalid ID or Password for " . ucfirst($role) . " portal!";
            $_SESSION['captcha_a'] = rand(10, 19);
            $_SESSION['captcha_b'] = rand(1, 9);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>EDUFLOW UNIVERSITY — MyEU ERP Sign In</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="erp-login-page">

<div class="login-box">
    <div style="text-align:center; margin-bottom:18px;">
        <img src="assets/images/logo.png" alt="EduFlow University Logo" style="height:58px; margin-bottom:8px;">
        <h2 style="color:#061c42; font-size:20px; letter-spacing:0.5px;">EDUFLOW UNIVERSITY</h2>
        <p style="font-size:12.5px; color:#64748b;">MyEU ERP — Sign in with your organizational ID</p>
    </div>

    <div class="role-tabs">
        <a href="login.php?role=student" class="<?php echo $selectedRole === 'student' ? 'active-tab' : ''; ?>">Student</a>
        <a href="login.php?role=teacher" class="<?php echo $selectedRole === 'teacher' ? 'active-tab' : ''; ?>">Teacher</a>
        <a href="login.php?role=admin" class="<?php echo $selectedRole === 'admin' ? 'active-tab' : ''; ?>">Admin</a>
    </div>

    <?php if (!empty($_SESSION['verify_success'])): ?>
        <div class="alert alert-success">
            <?php echo $_SESSION['verify_success']; unset($_SESSION['verify_success']); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php?role=<?php echo $selectedRole; ?>">
        <input type="hidden" name="role" value="<?php echo $selectedRole; ?>">

        <label>
            <?php 
                if ($selectedRole === 'student') echo "ID Number";
                elseif ($selectedRole === 'teacher') echo "Teacher ID";
                else echo "Admin Username";
            ?>
        </label>
        <input type="text" name="user_code" placeholder="Enter your ID" required>

        <label>Password</label>
        <input type="password" name="password" placeholder="Enter password" required>

        <!-- Math Security Check -->
        <div style="display:flex; align-items:center; gap:10px; margin-bottom:14px;">
            <div style="background:#f1f5f9; border:1px solid #cbd5e1; padding:9px 14px; border-radius:4px; font-weight:800; color:#061c42; white-space:nowrap;">
                <?php echo $_SESSION['captcha_a'] . " - " . $_SESSION['captcha_b'] . " = ?"; ?>
            </div>
            <input type="number" name="captcha" placeholder="Answer" style="margin-bottom:0;" required>
        </div>

        <button type="submit" class="btn" style="width:100%; font-weight:700; letter-spacing:0.5px;">SIGN IN TO MYEU ERP</button>
    </form>

    <div style="text-align:center; margin-top:16px; font-size:12.5px; color:#475569;">
        New Student or Faculty? <a href="register.php" style="color:#061c42; font-weight:700;">Register & Verify via SMTP</a><br><br>
        <a href="index.php" style="color:#0284c7; text-decoration:none;">← Visit EduFlow University Official Homepage</a>
    </div>
</div>

</body>
</html>