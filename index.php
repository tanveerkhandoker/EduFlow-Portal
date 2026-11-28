<?php
session_start();

// If already logged in, go directly to dashboard
if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(htmlspecialchars($_POST['username']));
    $role = htmlspecialchars($_POST['role']);

    if (!empty($username)) {
        $_SESSION['user'] = $username;
        $_SESSION['role'] = $role;
        $_SESSION['login_time'] = date("h:i A");
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Please enter your name to start a session.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>EduFlow Portal - Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="login-wrapper">
        <div class="login-card">
            <h2>EduFlow Portal</h2>
            <p>Sign in to start your PHP Session</p>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" action="index.php">
                <label>Your Name</label>
                <input type="text" name="username" placeholder="e.g., Tanveer" required>

                <label>Select Role</label>
                <select name="role">
                    <option value="Course Instructor">Course Instructor</option>
                    <option value="Student Representative">Student Representative</option>
                </select>

                <button type="submit" class="btn" style="width:100%;">Start Session & Enter</button>
            </form>
        </div>
    </div>
</body>
</html>