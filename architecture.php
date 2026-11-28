<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "HTTPS (Encrypted TLS)" : "HTTP (Local Development)";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
$method = $_SERVER['REQUEST_METHOD'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>EduFlow - Network & Web Architecture</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="sidebar">
    <div>
        <div class="brand">EduFlow</div>
        <div class="brand-sub">Web Programming Project</div>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard & OOP</a>
            <a href="security_lab.php">SQLi & XSS Shield</a>
            <a href="architecture.php" class="active">Network & Architecture</a>
            <a href="api/export_data.php?format=json" target="_blank">Export JSON Feed ↗</a>
            <a href="api/export_data.php?format=xml" target="_blank">Export XML Feed ↗</a>
        </div>
    </div>
    <a href="logout.php" class="logout-btn">Logout (Destroy Session)</a>
</div>

<div class="main-content">
    <div class="top-bar">
        <h2>System & Network Architecture Diagnostics</h2>
        <div class="badge">Live Request Inspector</div>
    </div>

    <div class="card">
        <h3>1. Live DNS & HTTP/HTTPS Request Details</h3>
        <p style="font-size:14px; margin-bottom:10px;">Real-time metadata captured from your current browser request via PHP <code>$_SERVER</code>:</p>
        <div class="code-block">
            Host / DNS Target: <?php echo htmlspecialchars($host); ?><br>
            Protocol Used:     <?php echo $protocol; ?><br>
            Request Method:    <?php echo $method; ?><br>
            Client IP Address: <?php echo $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'; ?>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <h3>2. Proxy Server & Firewall Architecture</h3>
            <p style="font-size:14px; line-height:1.6;">
                <b>Forward & Reverse Proxy:</b> Sits between clients and servers to cache responses, hide IP addresses, and balance traffic load.<br><br>
                <b>Firewall Architecture:</b> Filters incoming/outgoing packets using Packet Filtering, Stateful Inspection, and Web Application Firewalls (WAF) before traffic reaches PHP.
            </p>
            <div style="margin-top:10px;">
                <span class="flow-step">Browser</span> →
                <span class="flow-step">Proxy Server</span> →
                <span class="flow-step">Firewall (WAF)</span> →
                <span class="flow-step">PHP Server</span>
            </div>
        </div>

        <div class="card">
            <h3>3. Email Working Procedure</h3>
            <p style="font-size:14px; line-height:1.6;">
                When EduFlow sends an enrollment email, it follows standard mail protocols:<br>
                <b>1. SMTP:</b> Pushes outgoing mail from client to sender's mail server.<br>
                <b>2. DNS (MX Record):</b> Finds the recipient domain's mail server IP.<br>
                <b>3. IMAP / POP3:</b> Allows the recipient to read or download the email.
            </p>
        </div>
    </div>

    <div class="card">
        <h3>4. Web Development Process (How EduFlow Was Built)</h3>
        <div>
            <span class="flow-step">1. Requirement Analysis</span> →
            <span class="flow-step">2. UI Wireframing</span> →
            <span class="flow-step">3. Frontend (HTML/CSS/jQuery)</span> →
            <span class="flow-step">4. Backend OOP (PHP)</span> →
            <span class="flow-step">5. Security Testing (XSS/SQLi)</span> →
            <span class="flow-step">6. Git & Deployment</span>
        </div>
    </div>
</div>

</body>
</html>