<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>EduFlow - SQLi & XSS Security Lab</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="sidebar">
    <div>
        <div class="brand">EduFlow</div>
        <div class="brand-sub">Web Programming Project</div>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard & OOP</a>
            <a href="security_lab.php" class="active">SQLi & XSS Shield</a>
            <a href="architecture.php">Network & Architecture</a>
            <a href="api/export_data.php?format=json" target="_blank">Export JSON Feed ↗</a>
            <a href="api/export_data.php?format=xml" target="_blank">Export XML Feed ↗</a>
        </div>
    </div>
    <a href="logout.php" class="logout-btn">Logout (Destroy Session)</a>
</div>

<div class="main-content">
    <div class="top-bar">
        <h2>Security Shield: SQL Injection & XSS Prevention</h2>
        <div class="badge">OWASP Top 10 Protection</div>
    </div>

    <div class="grid-2">
        <!-- XSS Demo -->
        <div class="card">
            <h3>1. Cross-Site Scripting (XSS) Inspector</h3>
            <p style="font-size:13px; color:#64748b; margin-bottom:12px;">
                Test a malicious script payload (e.g., <code><script>alert('XSS')</script></code>) to see how PHP neutralizes it.
            </p>
            <form method="POST">
                <label>Payload Input</label>
                <input type="text" name="xss_payload" value="<script>alert('Hacked!')</script>" required>
                <button type="submit" name="run_xss" class="btn">Test XSS Defense</button>
            </form>

            <?php if (isset($_POST['run_xss'])): 
                $raw = $_POST['xss_payload'];
                $escaped = htmlspecialchars($raw, ENT_QUOTES, 'UTF-8');
            ?>
                <div class="alert alert-success" style="margin-top:15px;">
                    <b>Rendered Safely on Screen:</b> <?php echo $escaped; ?><br><br>
                    <b>HTML Source Code Stored:</b> <code><?php echo htmlspecialchars($escaped); ?></code>
                </div>
            <?php endif; ?>
        </div>

        <!-- SQL Injection Demo -->
        <div class="card">
            <h3>2. SQL Injection (SQLi) Query Analyzer</h3>
            <p style="font-size:13px; color:#64748b; margin-bottom:12px;">
                Test a classic SQL injection bypass payload (e.g., <code>' OR '1'='1</code>).
            </p>
            <form method="POST">
                <label>Login Username Input</label>
                <input type="text" name="sqli_payload" value="' OR '1'='1" required>
                <button type="submit" name="run_sqli" class="btn btn-secondary">Analyze SQL Query</button>
            </form>

            <?php if (isset($_POST['run_sqli'])): 
                $in = $_POST['sqli_payload'];
            ?>
                <div class="alert alert-danger" style="margin-top:15px;">
                    <b>Vulnerable Query (Unsafe):</b><br>
                    <code>SELECT * FROM users WHERE username = '<?php echo htmlspecialchars($in); ?>';</code>
                </div>
                <div class="alert alert-success">
                    <b>PDO Prepared Statement (Safe):</b><br>
                    <code>$stmt = $pdo->prepare("SELECT * FROM users WHERE username = :user");<br>$stmt->execute(['user' => $input]);</code>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

</body>
</html>