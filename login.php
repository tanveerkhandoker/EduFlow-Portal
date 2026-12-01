<?php
session_start();
require_once 'config/db.php';

$selectedRole = isset($_GET['role']) && in_array($_GET['role'], ['student', 'teacher', 'admin']) ? $_GET['role'] : 'student';
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userCode = trim($_POST['user_code']);
    $password = trim($_POST['password']);
    $role = $_POST['role'];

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

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_code'] = $user['user_code'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];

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
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Portal Login - EduFlow University</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="uni-header">
    <div class="uni-brand">
        <h1>EDUFLOW UNIVERSITY</h1>
        <p>Unified Role-Based Authentication Portal</p>
    </div>
    <nav class="uni-nav">
        <a href="index.php">← Back to University Home</a>
        <a href="register.php" class="portal-pill">New Registration</a>
    </nav>
</header>

<div class="login-box">
    <div class="role-tabs">
        <a href="login.php?role=student" class="<?php echo $selectedRole === 'student' ? 'active-tab' : ''; ?>">Student</a>
        <a href="login.php?role=teacher" class="<?php echo $selectedRole === 'teacher' ? 'active-tab' : ''; ?>">Teacher</a>
        <a href="login.php?role=admin" class="<?php echo $selectedRole === 'admin' ? 'active-tab' : ''; ?>">Admin</a>
    </div>

    <h3 style="color:#002147; margin-bottom:15px;"><?php echo ucfirst($selectedRole); ?> Portal Login</h3>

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
                if ($selectedRole === 'student') echo "Student ID";
                elseif ($selectedRole === 'teacher') echo "Teacher ID";
                else echo "Admin Username";
            ?>
        </label>
        <input type="text" name="user_code" placeholder="Enter your ID or username" required>

        <label>Password</label>
        <input type="password" name="password" placeholder="Enter your password" required>

        <button type="submit" class="btn" style="width:100%;">Login to <?php echo ucfirst($selectedRole); ?> Portal</button>
    </form>

    <p style="text-align:center; margin-top:15px; font-size:13px;">
        Don't have an account? <a href="register.php" style="color:#002147; font-weight:bold;">Register & Verify via SMTP</a>
    </p>
</div>

</body>
</html>