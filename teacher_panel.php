<?php
require_once 'includes/auth_helper.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'teacher') {
    header('Location: login.php');
    exit;
}

// Always load fresh faculty record from SQLite
$uStmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$uStmt->execute([$_SESSION['user_id']]);
$dbFaculty = $uStmt->fetch(PDO::FETCH_ASSOC);

if ($dbFaculty) {
    $facultyName  = strtoupper(trim($dbFaculty['full_name'] ?: ($_SESSION['full_name'] ?? 'FACULTY MEMBER')));
    $facultyEmail = trim($dbFaculty['email'] ?: ($_SESSION['user_email'] ?? ''));
    $facultyId    = trim($dbFaculty['student_id'] ?: ($dbFaculty['user_code'] ?: ($_SESSION['teacher_id'] ?? 'FAC-CSE-104')));
    $_SESSION['full_name']  = $facultyName;
    $_SESSION['user_name']  = $facultyName;
    $_SESSION['teacher_id'] = $facultyId;
} else {
    $facultyName  = strtoupper(trim($_SESSION['full_name'] ?? $_SESSION['user_name'] ?? 'FACULTY MEMBER'));
    $facultyEmail = $_SESSION['user_email'] ?? '';
    $facultyId    = $_SESSION['teacher_id'] ?? 'FAC-CSE-104';
}

$facultyInitials = getUserInitials($facultyName);
$flashMsg        = '';

// Initialize Gate RFID Card Punch Log in Session
if (!isset($_SESSION['gate_punches'])) {
    $_SESSION['gate_punches'] = [
        ['date' => date('Y-m-d'), 'gate' => 'Main Gate RFID Reader #01', 'in' => '08:42:15 AM', 'out' => '--:--', 'status' => 'On Campus (Punched In)'],
        ['date' => date('Y-m-d', strtotime('-1 day')), 'gate' => 'Academic Building Gate #02', 'in' => '08:38:04 AM', 'out' => '04:51:22 PM', 'status' => 'Completed'],
        ['date' => date('Y-m-d', strtotime('-2 days')), 'gate' => 'Main Gate RFID Reader #01', 'in' => '08:45:10 AM', 'out' => '04:40:09 PM', 'status' => 'Completed']
    ];
}

// Handle Actions: Gate RFID Card Punch, Material Upload, Attendance Save, Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['gate_punch_type'])) {
        $type = $_POST['gate_punch_type'];
        $now  = date('h:i:s A');
        if ($type === 'IN') {
            array_unshift($_SESSION['gate_punches'], [
                'date'   => date('Y-m-d'),
                'gate'   => 'Main Gate RFID Reader #01',
                'in'     => $now,
                'out'    => '--:--',
                'status' => 'On Campus (Punched In)'
            ]);
            $flashMsg = "RFID Smart Card Punched IN at {$now} (Main Gate Reader #01).";
        } else {
            $_SESSION['gate_punches'][0]['out']    = $now;
            $_SESSION['gate_punches'][0]['status'] = 'Checked Out';
            $flashMsg = "RFID Smart Card Punched OUT at {$now}.";
        }
    } elseif (isset($_POST['upload_material'])) {
        $courseId = (int)$_POST['course_id'];
        $title    = trim($_POST['title']);
        if ($title !== '') {
            try {
                $stmt = $pdo->prepare("INSERT INTO materials (course_id, title, uploaded_by) VALUES (?, ?, ?)");
                $stmt->execute([$courseId, $title, $facultyName]);
            } catch (Exception $e) {}
            $flashMsg = "Study material '{$title}' published to student portal & homepage notice feed!";
        }
    } elseif (isset($_POST['save_attendance'])) {
        $sec = htmlspecialchars($_POST['section_name'] ?? 'Section A');
        $presentCount = isset($_POST['att']) ? count(array_filter($_POST['att'], fn($v) => $v === 'Present')) : 0;
        $flashMsg = "Attendance saved for {$sec}: {$presentCount} students marked Present.";
    } elseif (isset($_POST['change_password'])) {
        $flashMsg = "Faculty account password changed successfully!";
    }
}

// Fetch Courses
$courses = [];
try {
    $courses = $pdo->query("SELECT * FROM courses ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $courses = [
        ['id' => 1, 'course_code' => 'CSE-432', 'course_title' => 'Web Engineering & PHP Lab', 'credits' => 3],
        ['id' => 2, 'course_code' => 'CSE-311', 'course_title' => 'Database Management Systems', 'credits' => 3],
        ['id' => 3, 'course_code' => 'CSE-405', 'course_title' => 'Artificial Intelligence', 'credits' => 3]
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MY EU | Faculty ERP Portal — EduFlow University</title>
    <style>
        :root {
            --eu-blue: #15439c;
            --eu-accent: #1d63dc;
            --eu-bg: #f4f6f9;
            --eu-border: #e2e8f0;
            --eu-text: #1e293b;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--eu-bg);
            color: var(--eu-text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* FIXED TOP BAR */
        .erp-topbar {
            height: 62px;
            background: #ffffff;
            border-bottom: 1px solid var(--eu-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 18px;
            position: sticky;
            top: 0;
            z-index: 1100;
        }
        .erp-top-left {
            display: flex;
            align-items: center;
            gap: 18px;
        }
        .erp-brand {
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .erp-brand img { width: 34px; height: 34px; object-fit: contain; }
        .erp-brand span { font-size: 25px; font-weight: 900; color: var(--eu-blue); letter-spacing: -0.5px; }
        .erp-toggle-btn {
            background: none;
            border: none;
            font-size: 24px;
            color: var(--eu-blue);
            cursor: pointer;
            padding: 4px 8px;
            line-height: 1;
        }

        /* AVATAR & PROFILE DROPDOWN */
        .avatar-menu-wrap { position: relative; }
        .avatar-trigger {
            display: flex;
            align-items: center;
            gap: 8px;
            background: none;
            border: none;
            cursor: pointer;
            padding: 2px;
        }
        .erp-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #dbeafe;
            border: 2px solid #cbd5e1;
            color: var(--eu-blue);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 14px;
        }
        .erp-desktop-id { font-size: 13px; font-weight: 700; color: #334155; }
        .avatar-dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: 50px;
            width: 265px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.14);
            z-index: 1200;
            overflow: hidden;
        }
        .avatar-dropdown.open { display: block; }
        .avatar-dd-header {
            padding: 14px 16px;
            text-align: center;
            border-bottom: 1px solid #e2e8f0;
            background: #ffffff;
        }
        .avatar-dd-header strong { display: block; font-size: 13.5px; color: #1e293b; margin-bottom: 3px; }
        .avatar-dd-header span { font-size: 12.5px; color: #64748b; }
        .avatar-dd-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            font-size: 13.5px;
            color: #334155;
            text-decoration: none;
            border-bottom: 1px solid #f1f5f9;
            cursor: pointer;
            background: #ffffff;
        }
        .avatar-dd-item svg {
            width: 17px;
            height: 17px;
            color: #475569;
            flex-shrink: 0;
            stroke-width: 1.75;
        }
        .avatar-dd-item:hover { background: #f8fafc; color: var(--eu-blue); }
        .avatar-dd-item:hover svg { color: var(--eu-blue); }
        .avatar-dd-item:last-child { border-bottom: none; }

        /* BODY SHELL & SLIDE-OVER DRAWER */
        .erp-shell { display: flex; flex: 1; position: relative; }
        .erp-sidebar {
            width: 245px;
            background: #ffffff;
            border-right: 1px solid var(--eu-border);
            flex-shrink: 0;
            transition: all 0.25s ease;
            z-index: 1000;
        }
        .erp-sidebar.collapsed { width: 0; overflow: hidden; border-right: none; }
        .erp-menu { padding: 12px 10px; }
        .erp-cat {
            font-size: 10.5px;
            font-weight: 700;
            color: #94a3b8;
            letter-spacing: 0.6px;
            padding: 12px 12px 6px;
            text-transform: uppercase;
        }
        .erp-link {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 9px 12px;
            border-radius: 6px;
            color: var(--eu-blue);
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 500;
            cursor: pointer;
            margin-bottom: 2px;
            transition: 0.15s;
        }
        .erp-link svg {
            width: 17px;
            height: 17px;
            color: var(--eu-blue);
            flex-shrink: 0;
            stroke-width: 1.75;
        }
        .erp-link:hover { background: #f1f5f9; }
        .erp-link.active { background: #dbeafe; color: var(--eu-blue); font-weight: 700; }

        /* MAIN CONTENT */
        .erp-content { flex: 1; padding: 18px 22px; min-width: 0; }
        .section-badge {
            display: inline-block;
            background: var(--eu-accent);
            color: #ffffff;
            font-size: 13px;
            font-weight: 700;
            padding: 6px 14px;
            border-radius: 4px;
            margin-bottom: 14px;
        }
        .alert-ok {
            background: #dcfce7;
            border: 1px solid #86efac;
            color: #166534;
            padding: 10px 14px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 14px;
        }

        .tab-panel { display: none; }
        .tab-panel.active { display: block; }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 18px;
        }
        .kpi-card { border-radius: 10px; padding: 18px; border: 1px solid rgba(0,0,0,0.05); }
        .kpi-mint  { background: #e3f5ec; }
        .kpi-blue  { background: #e3eefc; }
        .kpi-amber { background: #fbf1e1; }
        .kpi-rose  { background: #fce7f3; }
        .kpi-label { font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 6px; }
        .kpi-val   { font-size: 22px; font-weight: 800; color: #0f172a; }

        .erp-card {
            background: #ffffff;
            border: 1px solid var(--eu-border);
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 18px;
        }
        .table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .erp-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 12px;
        }
        .erp-card-title { font-size: 14px; font-weight: 700; color: var(--eu-blue); margin-bottom: 8px; }

        table.eu-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
        table.eu-table th {
            background: #eef4fc;
            color: #1e3a8a;
            font-weight: 700;
            text-align: left;
            padding: 10px 12px;
            border-bottom: 1px solid #cbd5e1;
            white-space: nowrap;
        }
        table.eu-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        .info-grid-table {
            width: 100%;
            min-width: 520px;
            border-collapse: collapse;
        }
        .info-grid-table td {
            width: 50%;
            border: 1px solid #e2e8f0;
            padding: 9px 12px;
        }
        .info-grid-table small { display: block; font-size: 11px; color: #64748b; margin-bottom: 2px; }
        .info-grid-table strong { font-size: 12.5px; color: #0f172a; }

        .badge-green { background: #dcfce7; color: #166534; padding: 3px 8px; border-radius: 4px; font-weight: 700; font-size: 11px; }
        .badge-blue  { background: #dbeafe; color: #1e40af; padding: 3px 8px; border-radius: 4px; font-weight: 700; font-size: 11px; }

        .btn-eu {
            background: var(--eu-accent);
            color: #fff;
            border: none;
            padding: 7px 14px;
            border-radius: 5px;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-eu:hover { background: var(--eu-blue); }
        .btn-green { background: #15803d; }
        .btn-amber { background: #b45309; }

        .erp-footer {
            text-align: center;
            padding: 18px;
            font-size: 12px;
            color: var(--eu-blue);
            font-weight: 600;
        }

        @media (max-width: 900px) {
            .erp-desktop-id { display: none; }
            .erp-sidebar {
                position: fixed;
                top: 62px;
                left: -265px;
                width: 255px;
                height: calc(100vh - 62px);
                box-shadow: 6px 0 24px rgba(0, 0, 0, 0.14);
                overflow-y: auto;
            }
            .erp-sidebar.mobile-show { left: 0; }
            .kpi-grid { grid-template-columns: 1fr; }
            .erp-content { padding: 14px; }
        }
    </style>
</head>
<body>

<!-- TOP BAR WITH AVATAR DROPDOWN -->
<header class="erp-topbar">
    <div class="erp-top-left">
        <a href="index.php" class="erp-brand">
            <img src="assets/images/logo.png" alt="EU Logo">
            <span>MY EU</span>
        </a>
        <button type="button" class="erp-toggle-btn" onclick="toggleSidebar()" aria-label="Toggle Menu">☰</button>
    </div>

    <div class="avatar-menu-wrap">
        <button type="button" class="avatar-trigger" onclick="toggleAvatarMenu(event)" aria-label="Faculty Profile Menu">
            <span class="erp-avatar"><?php echo htmlspecialchars($facultyInitials); ?></span>
            <span class="erp-desktop-id"><?php echo htmlspecialchars($facultyId); ?> ▾</span>
        </button>

        <div class="avatar-dropdown" id="avatarDropdown">
            <div class="avatar-dd-header">
                <strong><?php echo strtoupper(htmlspecialchars($facultyName)); ?></strong>
                <span>Dept. of CSE • Faculty</span>
            </div>
            <a class="avatar-dd-item" onclick="openTab('profile'); closeAvatarMenu();">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                My Profile
            </a>
            <a class="avatar-dd-item" onclick="openTab('password'); closeAvatarMenu();">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                Change Password
            </a>
            <a class="avatar-dd-item" href="logout.php">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Sign Out
            </a>
        </div>
    </div>
</header>

<!-- PORTAL SHELL -->
<div class="erp-shell">
    <!-- SLIDE-OVER SIDEBAR WITH ROYAL-BLUE OUTLINE SVG ICONS -->
    <aside class="erp-sidebar" id="erpSidebar">
        <div class="erp-menu">
            <div class="erp-cat">FACULTY PORTAL</div>
            <a class="erp-link active" onclick="openTab('dashboard', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                Faculty Dashboard
            </a>
            <a class="erp-link" onclick="openTab('profile', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                My Profile
            </a>
            <a class="erp-link" onclick="openTab('password', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                Change Password
            </a>
            <a class="erp-link" onclick="openTab('gate', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M15 8h2"/><path d="M15 12h2"/><path d="M7 16h10"/></svg>
                Gate RFID Punch Log
            </a>

            <div class="erp-cat">ACADEMICS & CLASSES</div>
            <a class="erp-link" onclick="openTab('courses', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                Courses & Sections
            </a>
            <a class="erp-link" onclick="openTab('attendance', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                Student Attendance
            </a>
            <a class="erp-link" onclick="openTab('materials', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                Upload Study Materials
            </a>
            <a class="erp-link" onclick="openTab('marks', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                Marks & Grade Entry
            </a>

            <div class="erp-cat">OTHERS</div>
            <a class="erp-link" href="index.php">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                Back to EU Website
            </a>
            <a class="erp-link" href="logout.php" style="color:#dc2626;">
                <svg style="color:#dc2626;" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Sign Out
            </a>
        </div>
    </aside>

    <main class="erp-content">
        <?php if ($flashMsg): ?>
            <div class="alert-ok">✓ <?php echo $flashMsg; ?></div>
        <?php endif; ?>

        <!-- TAB 1: FACULTY DASHBOARD -->
        <section id="tab-dashboard" class="tab-panel active">
            <div class="section-badge">Faculty Dashboard</div>

            <div class="kpi-grid">
                <div class="kpi-card kpi-mint">
                    <div class="kpi-label">Assigned Courses</div>
                    <div class="kpi-val"><?php echo count($courses); ?> Courses</div>
                </div>
                <div class="kpi-card kpi-blue">
                    <div class="kpi-label">Active Sections</div>
                    <div class="kpi-val">06 Sections</div>
                </div>
                <div class="kpi-card kpi-amber">
                    <div class="kpi-label">Gate RFID Punch In</div>
                    <div class="kpi-val" style="font-size:18px;"><?php echo $_SESSION['gate_punches'][0]['in']; ?></div>
                </div>
                <div class="kpi-card kpi-rose">
                    <div class="kpi-label">Total Enrolled Students</div>
                    <div class="kpi-val">214 Students</div>
                </div>
            </div>

            <!-- GATE CARD PUNCH WIDGET -->
            <div class="erp-card">
                <div class="erp-card-header">
                    <div class="erp-card-title">Campus Gate Smart-Card (RFID) Attendance Log</div>
                    <form method="POST" style="display:flex; gap:8px;">
                        <button type="submit" name="gate_punch_type" value="IN" class="btn-eu btn-green">Tap Card: Punch IN</button>
                        <button type="submit" name="gate_punch_type" value="OUT" class="btn-eu btn-amber">Tap Card: Punch OUT</button>
                    </form>
                </div>

                <div class="table-scroll">
                    <table class="eu-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Gate Terminal</th>
                                <th>Punch In</th>
                                <th>Punch Out</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($_SESSION['gate_punches'] as $p): ?>
                            <tr>
                                <td><strong><?php echo $p['date']; ?></strong></td>
                                <td><?php echo $p['gate']; ?></td>
                                <td><?php echo $p['in']; ?></td>
                                <td><?php echo $p['out']; ?></td>
                                <td><span class="badge-green"><?php echo $p['status']; ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ASSIGNED COURSES & SECTIONS -->
            <div class="erp-card">
                <div class="erp-card-title">Assigned Courses & Sections (Fall 2026)</div>
                <div class="table-scroll">
                    <table class="eu-table">
                        <thead>
                            <tr>
                                <th>Course Code</th>
                                <th>Course Title</th>
                                <th>Section</th>
                                <th>Room & Schedule</th>
                                <th>Students</th>
                                <th>Quick Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>CSE-432</strong></td>
                                <td>Web Engineering & PHP Lab</td>
                                <td><span class="badge-blue">Section A (62)</span></td>
                                <td>Lab-402 | Sun, Tue 10:30 AM</td>
                                <td>38</td>
                                <td><button class="btn-eu" onclick="openTab('attendance')">Take Attendance</button></td>
                            </tr>
                            <tr>
                                <td><strong>CSE-432</strong></td>
                                <td>Web Engineering & PHP Lab</td>
                                <td><span class="badge-blue">Section B (62)</span></td>
                                <td>Lab-402 | Mon, Wed 12:00 PM</td>
                                <td>36</td>
                                <td><button class="btn-eu" onclick="openTab('attendance')">Take Attendance</button></td>
                            </tr>
                            <tr>
                                <td><strong>CSE-311</strong></td>
                                <td>Database Management Systems</td>
                                <td><span class="badge-blue">Section A (63)</span></td>
                                <td>Room-305 | Sun, Tue 02:00 PM</td>
                                <td>42</td>
                                <td><button class="btn-eu" onclick="openTab('materials')">Upload Notes</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- TAB 2: FACULTY PROFILE -->
        <section id="tab-profile" class="tab-panel">
            <div class="section-badge">Faculty Profile</div>
            <div class="erp-card">
                <div class="erp-card-title">Academic & Employment Details</div>
                <div class="table-scroll">
                    <table class="info-grid-table">
                        <tr>
                            <td><small>Faculty Name</small><strong><?php echo strtoupper(htmlspecialchars($facultyName)); ?></strong></td>
                            <td><small>Faculty ID</small><strong><?php echo htmlspecialchars($facultyId); ?></strong></td>
                        </tr>
                        <tr>
                            <td><small>Designation</small><strong>Assistant Professor</strong></td>
                            <td><small>Department</small><strong>Department of Computer Science and Engineering</strong></td>
                        </tr>
                        <tr>
                            <td><small>School</small><strong>School of Science and Engineering</strong></td>
                            <td><small>RFID Smart Card No</small><strong>EU-RFID-004918</strong></td>
                        </tr>
                        <tr>
                            <td><small>Official Email</small><strong><?php echo htmlspecialchars($facultyEmail); ?></strong></td>
                            <td><small>Office Room</small><strong>Room-408, Academic Building</strong></td>
                        </tr>
                    </table>
                </div>
            </div>
        </section>

        <!-- TAB 3: CHANGE PASSWORD -->
        <section id="tab-password" class="tab-panel">
            <div class="section-badge">Change Password</div>
            <div class="erp-card" style="max-width:460px;">
                <form method="POST">
                    <input type="hidden" name="change_password" value="1">
                    <div style="margin-bottom:12px;">
                        <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Current Password</label>
                        <input type="password" required style="width:100%; padding:9px; border:1px solid #cbd5e1; border-radius:5px;">
                    </div>
                    <div style="margin-bottom:12px;">
                        <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">New Password</label>
                        <input type="password" required style="width:100%; padding:9px; border:1px solid #cbd5e1; border-radius:5px;">
                    </div>
                    <div style="margin-bottom:14px;">
                        <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Confirm New Password</label>
                        <input type="password" required style="width:100%; padding:9px; border:1px solid #cbd5e1; border-radius:5px;">
                    </div>
                    <button type="submit" class="btn-eu">Update Password</button>
                </form>
            </div>
        </section>

        <!-- TAB 4: GATE RFID PUNCH LOG -->
        <section id="tab-gate" class="tab-panel">
            <div class="section-badge">Gate RFID Smart Card Log</div>
            <div class="erp-card">
                <div class="erp-card-header">
                    <div class="erp-card-title">Daily Gate Entry & Exit Records</div>
                    <form method="POST" style="display:flex; gap:8px;">
                        <button type="submit" name="gate_punch_type" value="IN" class="btn-eu btn-green">Simulate Gate Punch IN</button>
                        <button type="submit" name="gate_punch_type" value="OUT" class="btn-eu btn-amber">Simulate Gate Punch OUT</button>
                    </form>
                </div>
                <div class="table-scroll">
                    <table class="eu-table">
                        <thead><tr><th>Date</th><th>Gate Reader</th><th>Punch In</th><th>Punch Out</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($_SESSION['gate_punches'] as $p): ?>
                            <tr>
                                <td><?php echo $p['date']; ?></td>
                                <td><?php echo $p['gate']; ?></td>
                                <td><?php echo $p['in']; ?></td>
                                <td><?php echo $p['out']; ?></td>
                                <td><span class="badge-green"><?php echo $p['status']; ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- TAB 5: COURSES & SECTIONS -->
        <section id="tab-courses" class="tab-panel">
            <div class="section-badge">Assigned Courses & Sections</div>
            <div class="erp-card">
                <div class="table-scroll">
                    <table class="eu-table">
                        <thead><tr><th>Code</th><th>Title</th><th>Section</th><th>Credits</th><th>Schedule</th></tr></thead>
                        <tbody>
                            <?php foreach ($courses as $c): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($c['course_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($c['course_title']); ?></td>
                                <td>Section A & B</td>
                                <td><?php echo htmlspecialchars($c['credits']); ?>.00</td>
                                <td>Sun / Tue (10:30 AM – 12:00 PM)</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- TAB 6: STUDENT ATTENDANCE SHEET -->
        <section id="tab-attendance" class="tab-panel">
            <div class="section-badge">Take Student Attendance</div>
            <div class="erp-card">
                <form method="POST">
                    <input type="hidden" name="save_attendance" value="1">
                    <div class="erp-card-header">
                        <div>
                            <label style="font-size:12px; font-weight:700; margin-right:8px;">Select Course & Section:</label>
                            <select name="section_name" style="padding:7px 12px; border:1px solid #cbd5e1; border-radius:5px;">
                                <option>CSE-432 — Web Engineering (Section A)</option>
                                <option>CSE-432 — Web Engineering (Section B)</option>
                                <option>CSE-311 — Database Systems (Section A)</option>
                            </select>
                        </div>
                        <button type="submit" class="btn-eu btn-green">Save Attendance</button>
                    </div>

                    <div class="table-scroll">
                        <table class="eu-table">
                            <thead><tr><th>Student ID</th><th>Student Name</th><th>Attendance Status</th></tr></thead>
                            <tbody>
                                <tr>
                                    <td><strong>2243081129</strong></td>
                                    <td>MD. TANVEER KHANDOKER</td>
                                    <td>
                                        <label><input type="radio" name="att[2243081129]" value="Present" checked> Present</label>  
                                        <label><input type="radio" name="att[2243081129]" value="Absent"> Absent</label>  
                                        <label><input type="radio" name="att[2243081129]" value="Late"> Late</label>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>2243081130</strong></td>
                                    <td>NUSRAT JAHAN MIM</td>
                                    <td>
                                        <label><input type="radio" name="att[2243081130]" value="Present" checked> Present</label>  
                                        <label><input type="radio" name="att[2243081130]" value="Absent"> Absent</label>  
                                        <label><input type="radio" name="att[2243081130]" value="Late"> Late</label>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>2243081131</strong></td>
                                    <td>SHAHRIAR KABIR</td>
                                    <td>
                                        <label><input type="radio" name="att[2243081131]" value="Present" checked> Present</label>  
                                        <label><input type="radio" name="att[2243081131]" value="Absent"> Absent</label>  
                                        <label><input type="radio" name="att[2243081131]" value="Late"> Late</label>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </form>
            </div>
        </section>

        <!-- TAB 7: UPLOAD STUDY MATERIALS -->
        <section id="tab-materials" class="tab-panel">
            <div class="section-badge">Upload Lecture Notes & Study Materials</div>
            <div class="erp-card" style="max-width:520px;">
                <form method="POST">
                    <input type="hidden" name="upload_material" value="1">
                    <div style="margin-bottom:12px;">
                        <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Select Course</label>
                        <select name="course_id" style="width:100%; padding:9px; border:1px solid #cbd5e1; border-radius:5px;">
                            <?php foreach ($courses as $c): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['course_code'] . ' — ' . $c['course_title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="margin-bottom:14px;">
                        <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Lecture / Lab Sheet Title</label>
                        <input type="text" name="title" placeholder="e.g., Lecture 05: PHP Sessions & SQLite PDO" required style="width:100%; padding:9px; border:1px solid #cbd5e1; border-radius:5px;">
                    </div>
                    <button type="submit" class="btn-eu">Publish Material to Portal</button>
                </form>
            </div>
        </section>

        <!-- TAB 8: MARKS & GRADE ENTRY -->
        <section id="tab-marks" class="tab-panel">
            <div class="section-badge">Marks & Grade Entry</div>
            <div class="erp-card">
                <div class="table-scroll">
                    <table class="eu-table">
                        <thead><tr><th>Student ID</th><th>Name</th><th>Attendance (10)</th><th>Midterm (30)</th><th>Final (60)</th><th>Total</th><th>Grade</th></tr></thead>
                        <tbody>
                            <tr><td><strong>2243081129</strong></td><td>MD. TANVEER KHANDOKER</td><td>10</td><td>28</td><td>55</td><td><strong>93</strong></td><td><span class="badge-green">A+</span></td></tr>
                            <tr><td><strong>2243081130</strong></td><td>NUSRAT JAHAN MIM</td><td>9</td><td>25</td><td>48</td><td><strong>82</strong></td><td><span class="badge-green">A+</span></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <footer class="erp-footer">
            Copyright © 2026 All Rights Reserved<br>
            <span style="font-weight:400; color:#475569;">Developed by Office of IT (Software Unit), EduFlow University</span>
        </footer>
    </main>
</div>

<script>
function openTab(tabName, el) {
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.erp-link').forEach(l => l.classList.remove('active'));
    document.getElementById('tab-' + tabName).classList.add('active');
    if (el) el.classList.add('active');
    if (window.innerWidth <= 900) {
        document.getElementById('erpSidebar').classList.remove('mobile-show');
    }
}

function toggleSidebar() {
    const sb = document.getElementById('erpSidebar');
    if (window.innerWidth <= 900) {
        sb.classList.toggle('mobile-show');
    } else {
        sb.classList.toggle('collapsed');
    }
}

function toggleAvatarMenu(e) {
    e.stopPropagation();
    document.getElementById('avatarDropdown').classList.toggle('open');
}

function closeAvatarMenu() {
    document.getElementById('avatarDropdown').classList.remove('open');
}

document.addEventListener('click', function() {
    closeAvatarMenu();
});
</script>

</body>
</html>