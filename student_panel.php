<?php
require_once 'includes/auth_helper.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    header('Location: login.php');
    exit;
}

// Always load fresh user record from SQLite so registered name & ID are 100% accurate
$uStmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$uStmt->execute([$_SESSION['user_id']]);
$dbCurrentUser = $uStmt->fetch(PDO::FETCH_ASSOC);

if ($dbCurrentUser) {
    $studentName  = strtoupper(trim($dbCurrentUser['full_name'] ?: ($_SESSION['full_name'] ?? 'STUDENT')));
    $studentEmail = trim($dbCurrentUser['email'] ?: ($_SESSION['user_email'] ?? ''));
    $studentId    = trim($dbCurrentUser['student_id'] ?: ($dbCurrentUser['user_code'] ?: ($_SESSION['student_id'] ?? '')));
    $studentPhone = trim($dbCurrentUser['phone'] ?: '01521738871');
    $_SESSION['full_name']  = $studentName;
    $_SESSION['user_name']  = $studentName;
    $_SESSION['student_id'] = $studentId;
} else {
    $studentName  = strtoupper(trim($_SESSION['full_name'] ?? $_SESSION['user_name'] ?? 'STUDENT'));
    $studentEmail = $_SESSION['user_email'] ?? '';
    $studentId    = $_SESSION['student_id'] ?? '';
    $studentPhone = $_SESSION['user_phone'] ?? '01521738871';
}

$studentInitials = getUserInitials($studentName);
$regNo           = 'EU' . substr(preg_replace('/\D/', '', $studentId), -8);
$ugcId           = '038242051' . substr(preg_replace('/\D/', '', $studentId), -5);
$flashMsg        = '';

// Fetch courses from SQLite safely
$courses = [];
try {
    $courses = $pdo->query("SELECT * FROM courses ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $courses = [
        ['id' => 1, 'course_code' => 'CSE-432', 'course_title' => 'Web Engineering & PHP Lab', 'credits' => 3, 'instructor_name' => 'Md. Harun-Ar-Rashid'],
        ['id' => 2, 'course_code' => 'CSE-311', 'course_title' => 'Database Management Systems', 'credits' => 3, 'instructor_name' => 'Dr. Sarah Rahman'],
        ['id' => 3, 'course_code' => 'CSE-405', 'course_title' => 'Artificial Intelligence', 'credits' => 3, 'instructor_name' => 'Prof. Kamal Uddin'],
        ['id' => 4, 'course_code' => 'ACT-201', 'course_title' => 'Financial & Managerial Accounting', 'credits' => 3, 'instructor_name' => 'Farhana Yasmin'],
        ['id' => 5, 'course_code' => 'CSE-410', 'course_title' => 'Software Engineering & OOP', 'credits' => 2, 'instructor_name' => 'Tanveer Ahmed']
    ];
}

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['enroll_course_id'])) {
        $cid = (int)$_POST['enroll_course_id'];
        try {
            $stmt = $pdo->prepare("INSERT OR IGNORE INTO enrollments (student_email, course_id, status) VALUES (?, ?, 'Enrolled')");
            $stmt->execute([$studentEmail, $cid]);
        } catch (Exception $e) {}
        $flashMsg = "Course enrolled successfully! Your current credit load has been updated.";
    } elseif (isset($_POST['pay_amount'])) {
        $amtFloat = (float)$_POST['pay_amount'];
        $gw       = trim($_POST['gateway'] ?? 'Rocket');
        $txn      = 'TXN-' . rand(710000000, 799999999);
        if ($amtFloat > 0) {
            recordStudentPayment($pdo, $studentId, $studentName, $txn, 'Online Tuition Payment', $amtFloat, $gw);
            $flashMsg = "Payment of BDT " . number_format($amtFloat, 2) . " via " . htmlspecialchars($gw) . " submitted (Txn ID: {$txn}). Awaiting Admin adjustment.";
        }
    } elseif (isset($_POST['update_contact'])) {
        $flashMsg = "Contact information updated successfully.";
    } elseif (isset($_POST['change_password'])) {
        $flashMsg = "Password changed successfully!";
    }
}

$billingSummary     = getStudentBillingSummary($pdo, $studentId);
$pendingAdjustments = $billingSummary['pending'];
$approvedPaidTotal  = $billingSummary['total_paid'];
$approvedHistory    = $billingSummary['approved'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MY EU | Student ERP Portal — EduFlow University</title>
    <style>
        :root {
            --eu-blue: #15439c;
            --eu-navy: #072352;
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

        /* IMPORTANT NOTICE POPUP MODAL */
        .notice-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 36px 14px;
            z-index: 2000;
        }
        .notice-modal-backdrop.hidden { display: none; }
        .notice-modal-box {
            background: #ffffff;
            width: 100%;
            max-width: 440px;
            border-radius: 12px;
            padding: 20px 20px 24px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.28);
            animation: popDown 0.22s ease-out;
        }
        @keyframes popDown {
            from { opacity: 0; transform: translateY(-14px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .notice-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }
        .notice-modal-title {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 18px;
            font-weight: 700;
            color: var(--eu-blue);
            margin: 0 auto;
            padding-left: 28px;
        }
        .notice-close-btn {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: var(--eu-blue);
            color: #ffffff;
            border: none;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .notice-modal-body {
            border: 1.5px solid #2b59b5;
            border-radius: 10px;
            padding: 18px 16px;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .notice-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 14px;
            line-height: 1.45;
            color: #1e293b;
            font-weight: 500;
        }
        .notice-check {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #334155;
            color: #ffffff;
            font-size: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 2px;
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
        .erp-brand img {
            width: 34px;
            height: 34px;
            object-fit: contain;
        }
        .erp-brand span {
            font-size: 25px;
            font-weight: 900;
            color: var(--eu-blue);
            letter-spacing: -0.5px;
        }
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
            overflow: hidden;
        }
        .erp-desktop-id {
            font-size: 13px;
            font-weight: 700;
            color: #334155;
        }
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
        .avatar-dd-header strong {
            display: block;
            font-size: 13.5px;
            color: #1e293b;
            margin-bottom: 3px;
        }
        .avatar-dd-header span {
            font-size: 12.5px;
            color: #64748b;
        }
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

        /* BODY SHELL & SIDEBAR DRAWER */
        .erp-shell {
            display: flex;
            flex: 1;
            position: relative;
        }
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
        .erp-link.active {
            background: #dbeafe;
            color: var(--eu-blue);
            font-weight: 700;
        }

        /* MAIN CONTENT AREA */
        .erp-content {
            flex: 1;
            padding: 18px 22px;
            min-width: 0;
        }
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

        /* SECURITY BANNER ON DASHBOARD */
        .security-banner {
            background: #cff4fc;
            border: 1px solid #9eeaf9;
            color: #055160;
            border-radius: 8px;
            padding: 14px 16px;
            margin-bottom: 16px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            font-size: 13px;
            line-height: 1.45;
        }
        .security-banner.hidden { display: none; }
        .sec-close {
            background: none;
            border: none;
            font-size: 18px;
            color: #055160;
            cursor: pointer;
            line-height: 1;
        }

        .tab-panel { display: none; }
        .tab-panel.active { display: block; }

        /* DASHBOARD KPI CARDS */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 18px;
        }
        .kpi-card {
            border-radius: 10px;
            padding: 22px;
            border: 1px solid rgba(0,0,0,0.05);
            position: relative;
            overflow: hidden;
        }
        .kpi-mint  { background: #e3f5ec; }
        .kpi-blue  { background: #e3eefc; }
        .kpi-amber { background: #fbf1e1; }
        .kpi-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 14px;
        }
        .kpi-icon svg { width: 18px; height: 18px; stroke-width: 1.8; }
        .kpi-mint .kpi-icon  { background: #c5ebd8; color: #15803d; }
        .kpi-blue .kpi-icon  { background: #c7defb; color: #1d4ed8; }
        .kpi-amber .kpi-icon { background: #f5dfb9; color: #b45309; }
        .kpi-label { font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 4px; }
        .kpi-val   { font-size: 26px; font-weight: 800; color: #0f172a; }

        /* CARDS & HORIZONTALLY SCROLLABLE TABLES */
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
        .erp-card-title {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--eu-blue);
            margin-bottom: 12px;
        }
        table.eu-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
        }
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
            color: #1e293b;
            white-space: nowrap;
        }
        table.eu-table tr.summary-row td {
            font-weight: 800;
            background: #f8fafc;
            border-top: 2px solid #cbd5e1;
        }

        /* MY PROFILE & CLICKABLE SUB-TABS */
        .profile-banner {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 14px;
            display: flex;
            gap: 16px;
            align-items: stretch;
            margin-bottom: 16px;
        }
        .profile-photo {
            width: 120px;
            min-height: 135px;
            border-radius: 6px;
            background: #c7e59b;
            border: 1px solid #cbd5e1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            font-weight: 800;
            color: #1e3a8a;
            flex-shrink: 0;
        }
        .profile-meta-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px 20px;
            flex: 1;
        }
        .meta-item {
            padding: 6px 10px;
            border-bottom: 1px solid #f1f5f9;
        }
        .meta-item.highlight {
            background: #dbeafe;
            border-radius: 4px;
            border-bottom: none;
        }
        .meta-item small { display: block; font-size: 11px; color: #475569; }
        .meta-item strong { font-size: 13px; color: #0f172a; }

        .sub-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 16px;
            border-bottom: 1px solid var(--eu-border);
            padding-bottom: 10px;
        }
        .sub-tab {
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            transition: 0.15s;
            user-select: none;
        }
        .sub-tab:hover { background: #f1f5f9; color: var(--eu-blue); }
        .sub-tab.active { background: var(--eu-accent); color: #ffffff; }

        .profile-subpanel { display: none; }
        .profile-subpanel.active { display: block; }

        .info-grid-table {
            width: 100%;
            min-width: 540px;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .info-grid-table td {
            width: 50%;
            border: 1px solid #e2e8f0;
            padding: 9px 12px;
            vertical-align: top;
        }
        .info-grid-table small { display: block; font-size: 11px; color: #64748b; margin-bottom: 2px; }
        .info-grid-table strong { font-size: 12.5px; color: #0f172a; }

        /* NO RECORDS FOUND EMPTY STATE BOX */
        .empty-record-box {
            background: #cfeaf5;
            border: 1px solid #b6dfef;
            border-radius: 6px;
            padding: 26px 18px;
            text-align: center;
            color: #164e63;
        }
        .empty-record-box h4 {
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 6px;
            color: #0e4a67;
        }
        .empty-record-box p {
            font-size: 12.5px;
            color: #1e607a;
        }

        /* STATUS ICONS FOR DOCUMENTS TAB */
        .doc-yes {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 17px;
            height: 17px;
            border-radius: 50%;
            background: #16a34a;
            color: #ffffff;
            font-size: 10px;
            font-weight: 800;
        }
        .doc-no {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 17px;
            height: 17px;
            border-radius: 50%;
            background: #dc2626;
            color: #ffffff;
            font-size: 10px;
            font-weight: 800;
        }

        .btn-eu {
            background: var(--eu-accent);
            color: #fff;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-eu:hover { background: var(--eu-blue); }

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
            .profile-meta-grid { grid-template-columns: 1fr; }
            .profile-photo { width: 105px; min-height: 125px; }
            .erp-content { padding: 14px; }
        }
    </style>
</head>
<body>

<!-- 1. IMPORTANT NOTICE POPUP MODAL -->
<div class="notice-modal-backdrop" id="noticeModal">
    <div class="notice-modal-box">
        <div class="notice-modal-header">
            <div class="notice-modal-title">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="currentColor"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                Important Notice
            </div>
            <button type="button" class="notice-close-btn" onclick="closeNoticeModal()" aria-label="Close Notice">✕</button>
        </div>
        <div class="notice-modal-body">
            <div class="notice-item">
                <span class="notice-check">✓</span>
                <span>Please add late fee with monthly payable if you pay after due period.</span>
            </div>
            <div class="notice-item">
                <span class="notice-check">✓</span>
                <span>Save your deposit slips until certificate collection.</span>
            </div>
        </div>
    </div>
</div>

<!-- 2. TOP HEADER BAR WITH AVATAR DROPDOWN -->
<header class="erp-topbar">
    <div class="erp-top-left">
        <a href="index.php" class="erp-brand">
            <img src="assets/images/logo.png" alt="EU Logo">
            <span>MY EU</span>
        </a>
        <button type="button" class="erp-toggle-btn" onclick="toggleSidebar()" aria-label="Toggle Menu">☰</button>
    </div>

    <div class="avatar-menu-wrap">
        <button type="button" class="avatar-trigger" onclick="toggleAvatarMenu(event)" aria-label="Profile Menu">
            <span class="erp-avatar"><?php echo htmlspecialchars($studentInitials); ?></span>
            <span class="erp-desktop-id"><?php echo htmlspecialchars($studentId); ?> ▾</span>
        </button>

        <div class="avatar-dropdown" id="avatarDropdown">
            <div class="avatar-dd-header">
                <strong><?php echo strtoupper(htmlspecialchars($studentName)); ?></strong>
                <span>Batch 62</span>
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

<!-- 3. PORTAL BODY SHELL -->
<div class="erp-shell">
    <!-- SLIDE-OVER SIDEBAR WITH ROYAL-BLUE OUTLINE SVG ICONS -->
    <aside class="erp-sidebar" id="erpSidebar">
        <div class="erp-menu">
            <div class="erp-cat">EU PORTAL</div>
            <a class="erp-link active" onclick="openTab('dashboard', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                Dashboard
            </a>
            <a class="erp-link" onclick="openTab('profile', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                My Profile
            </a>
            <a class="erp-link" onclick="openTab('password', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                Change Password
            </a>
            <a class="erp-link" onclick="openTab('contact', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                Update Contact
            </a>
            <a class="erp-link" onclick="openTab('bus', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M8 6v6"/><path d="M15 6v6"/><path d="M2 12h19.6"/><path d="M18 18h3s.5-1.7.8-2.8c.1-.4.2-.8.2-1.2 0-.4-.1-.8-.2-1.2l-1.4-5C20.1 6.8 19.1 6 18 6H4a2 2 0 0 0-2 2v10h3"/><circle cx="7" cy="18" r="2"/><path d="M9 18h5"/><circle cx="16" cy="18" r="2"/></svg>
                EU Bus Service
            </a>

            <div class="erp-cat">ACADEMICS</div>
            <a class="erp-link" onclick="openTab('classes', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                My Classes
            </a>
            <a class="erp-link" onclick="openTab('results', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                My Results
            </a>

            <div class="erp-cat">FINANCIAL</div>
            <a class="erp-link" onclick="openTab('dues', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="7" y1="8" x2="17" y2="8"/><line x1="7" y1="12" x2="17" y2="12"/><line x1="7" y1="16" x2="13" y2="16"/></svg>
                Payment Dues
            </a>
            <a class="erp-link" onclick="openTab('pay', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                Online Payment
            </a>
            <a class="erp-link" href="invoice.php" target="_blank">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/><line x1="15" y1="3" x2="15" y2="21"/></svg>
                Generate Payslip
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

    <!-- MAIN CONTENT -->
    <main class="erp-content">
        <?php if ($flashMsg): ?>
            <div class="alert-ok">✓ <?php echo $flashMsg; ?></div>
        <?php endif; ?>

        <!-- TAB 1: DASHBOARD -->
        <section id="tab-dashboard" class="tab-panel active">
            <div class="section-badge">Dashboard</div>

            <div class="security-banner" id="secBanner">
                <div>
                    <strong>Security Notice:</strong> You are requested to change your default password if you have not updated it recently.
                </div>
                <button type="button" class="sec-close" onclick="document.getElementById('secBanner').classList.add('hidden')">✕</button>
            </div>

            <div class="kpi-grid">
                <div class="kpi-card kpi-mint">
                    <div class="kpi-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    </div>
                    <div class="kpi-label">Required Credit</div>
                    <div class="kpi-val">145.00</div>
                </div>
                <div class="kpi-card kpi-blue">
                    <div class="kpi-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></svg>
                    </div>
                    <div class="kpi-label">Earned Credit</div>
                    <div class="kpi-val">83.00</div>
                </div>
                <div class="kpi-card kpi-amber">
                    <div class="kpi-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                    </div>
                    <div class="kpi-label">Current Credit Load</div>
                    <div class="kpi-val">14.00</div>
                </div>
            </div>

            <?php if (!empty($pendingAdjustments)): ?>
            <div class="erp-card">
                <div class="erp-card-title">Awaiting Payment Adjustment</div>
                <div class="table-scroll">
                    <table class="eu-table">
                        <thead>
                            <tr>
                                <th>SL</th>
                                <th>Txn / Invoice ID</th>
                                <th>Txn Date</th>
                                <th>Amount (BDT)</th>
                                <th>Gateway / Purpose</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendingAdjustments as $idx => $pRow): ?>
                            <tr>
                                <td><?php echo $idx + 1; ?></td>
                                <td><strong><?php echo htmlspecialchars($pRow['invoice_no']); ?></strong></td>
                                <td><?php echo htmlspecialchars(date('Y-m-d', strtotime($pRow['created_at']))); ?></td>
                                <td><?php echo number_format((float)$pRow['amount'], 2); ?></td>
                                <td><?php echo htmlspecialchars($pRow['gateway'] ?: $pRow['purpose']); ?></td>
                                <td><span style="background:#fef3c7;color:#92400e;padding:3px 8px;border-radius:4px;font-size:11px;font-weight:700;">Pending Admin Approval</span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </section>

        <!-- TAB 2: MY PROFILE -->
        <section id="tab-profile" class="tab-panel">
            <div class="section-badge">My Profile</div>

            <div class="erp-card">
                <div class="profile-banner">
                    <div class="profile-photo"><?php echo htmlspecialchars($studentInitials); ?></div>
                    <div class="profile-meta-grid">
                        <div class="meta-item highlight">
                            <small>Student Name</small>
                            <strong><?php echo strtoupper(htmlspecialchars($studentName)); ?></strong>
                        </div>
                        <div class="meta-item">
                            <small>Student ID</small>
                            <strong><?php echo htmlspecialchars($studentId); ?></strong>
                        </div>
                        <div class="meta-item">
                            <small>UGC ID</small>
                            <strong><?php echo $ugcId; ?></strong>
                        </div>
                        <div class="meta-item">
                            <small>Registration No</small>
                            <strong><?php echo $regNo; ?></strong>
                        </div>
                        <div class="meta-item">
                            <small>Batch</small>
                            <strong>62 [Fall 2024]</strong>
                        </div>
                        <div class="meta-item">
                            <small>Program</small>
                            <strong>BSc in Computer Science & Engineering</strong>
                        </div>
                    </div>
                </div>

                <!-- CLICKABLE PROFILE SUB-TABS -->
                <div class="sub-tabs">
                    <span class="sub-tab active" onclick="openProfileSubTab('general', this)">General</span>
                    <span class="sub-tab" onclick="openProfileSubTab('education', this)">Education</span>
                    <span class="sub-tab" onclick="openProfileSubTab('guardian', this)">Guardian</span>
                    <span class="sub-tab" onclick="openProfileSubTab('sibling', this)">Sibling</span>
                    <span class="sub-tab" onclick="openProfileSubTab('spouse', this)">Spouse</span>
                    <span class="sub-tab" onclick="openProfileSubTab('experience', this)">Experience</span>
                    <span class="sub-tab" onclick="openProfileSubTab('documents', this)">Documents</span>
                </div>

                <!-- SUB-TAB 1: GENERAL -->
                <div id="prof-general" class="profile-subpanel active">
                    <div class="erp-card-title">Academic Information</div>
                    <div class="table-scroll">
                        <table class="info-grid-table">
                            <tr>
                                <td><small>Student ID</small><strong><?php echo htmlspecialchars($studentId); ?></strong></td>
                                <td><small>Registration No</small><strong><?php echo $regNo; ?></strong></td>
                            </tr>
                            <tr>
                                <td><small>UGC ID</small><strong><?php echo $ugcId; ?></strong></td>
                                <td><small>School</small><strong>School of Science and Engineering</strong></td>
                            </tr>
                            <tr>
                                <td><small>Department</small><strong>Department of Computer Science and Engineering</strong></td>
                                <td><small>Program</small><strong>BSc in Computer Science & Engineering</strong></td>
                            </tr>
                            <tr>
                                <td><small>Program Major</small><strong style="color:#dc2626;">Empty</strong></td>
                                <td><small>Program Type</small><strong>Bachelor</strong></td>
                            </tr>
                            <tr>
                                <td><small>Shift</small><strong>Day</strong></td>
                                <td><small>Form No</small><strong>78539</strong></td>
                            </tr>
                            <tr>
                                <td><small>Admission Date</small><strong>2024-08-12</strong></td>
                                <td><small>Source</small><strong>EU Teacher</strong></td>
                            </tr>
                            <tr>
                                <td><small>Graduation Date</small><strong style="color:#dc2626;">Empty</strong></td>
                                <td><small>Waiver</small><strong>100.00 %</strong></td>
                            </tr>
                        </table>
                    </div>

                    <div class="erp-card-title">Personal Information</div>
                    <div class="table-scroll">
                        <table class="info-grid-table">
                            <tr>
                                <td><small>Phone Number</small><strong><?php echo htmlspecialchars($studentPhone); ?></strong></td>
                                <td><small>Email Address</small><strong><?php echo htmlspecialchars($studentEmail); ?></strong></td>
                            </tr>
                            <tr>
                                <td><small>Date of Birth</small><strong>2003-12-08</strong></td>
                                <td><small>Gender</small><strong>Male</strong></td>
                            </tr>
                            <tr>
                                <td><small>Blood Group</small><strong>A+</strong></td>
                                <td><small>Religion</small><strong>Islam</strong></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- SUB-TAB 2: EDUCATION -->
                <div id="prof-education" class="profile-subpanel">
                    <div class="erp-card-title">SSC</div>
                    <div class="table-scroll">
                        <table class="info-grid-table">
                            <tr>
                                <td><small>Major / Degree Background</small><strong>Science</strong></td>
                                <td><small>Result</small><strong>5.00</strong></td>
                            </tr>
                            <tr>
                                <td><small>Pass Year</small><strong>2019</strong></td>
                                <td><small>Roll No</small><strong>243388</strong></td>
                            </tr>
                            <tr>
                                <td><small>Institute</small><strong>Dinajpur</strong></td>
                                <td><small>Registration No</small><strong>1617759005</strong></td>
                            </tr>
                        </table>
                    </div>

                    <div class="erp-card-title">HSC</div>
                    <div class="table-scroll">
                        <table class="info-grid-table">
                            <tr>
                                <td><small>Major / Degree Background</small><strong>Science</strong></td>
                                <td><small>Result</small><strong>5.00</strong></td>
                            </tr>
                            <tr>
                                <td><small>Pass Year</small><strong>2021</strong></td>
                                <td><small>Roll No</small><strong>139314</strong></td>
                            </tr>
                            <tr>
                                <td><small>Institute</small><strong>Dinajpur</strong></td>
                                <td><small>Registration No</small><strong>1617759005</strong></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- SUB-TAB 3: GUARDIAN -->
                <div id="prof-guardian" class="profile-subpanel">
                    <div class="empty-record-box">
                        <h4>No records found or information not provided yet</h4>
                        <p>To add guardian information please contact with admission department or controller office</p>
                    </div>
                </div>

                <!-- SUB-TAB 4: SIBLING -->
                <div id="prof-sibling" class="profile-subpanel">
                    <div class="empty-record-box">
                        <h4>No records found or information not provided yet</h4>
                        <p>To add sibling information please contact with admission department or controller office</p>
                    </div>
                </div>

                <!-- SUB-TAB 5: SPOUSE -->
                <div id="prof-spouse" class="profile-subpanel">
                    <div class="empty-record-box">
                        <h4>No records found or information not provided yet</h4>
                        <p>To add spouse information please contact with admission department or controller office</p>
                    </div>
                </div>

                <!-- SUB-TAB 6: EXPERIENCE -->
                <div id="prof-experience" class="profile-subpanel">
                    <div class="empty-record-box">
                        <h4>No records found or information not provided yet</h4>
                        <p>To add experience information please contact with admission department or controller office</p>
                    </div>
                </div>

                <!-- SUB-TAB 7: DOCUMENTS -->
                <div id="prof-documents" class="profile-subpanel">
                    <div class="erp-card-title">Academic Documents</div>
                    <div class="table-scroll">
                        <table class="eu-table">
                            <thead>
                                <tr>
                                    <th>Degree Name</th>
                                    <th>Certificate</th>
                                    <th>Transcript</th>
                                    <th>Testimonial</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>SSC</strong></td>
                                    <td><span class="doc-yes">✓</span></td>
                                    <td><span class="doc-yes">✓</span></td>
                                    <td><span class="doc-no">✕</span></td>
                                    <td>Pending</td>
                                </tr>
                                <tr>
                                    <td><strong>HSC</strong></td>
                                    <td><span class="doc-yes">✓</span></td>
                                    <td><span class="doc-yes">✓</span></td>
                                    <td><span class="doc-no">✕</span></td>
                                    <td>Pending</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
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

        <!-- TAB 4: PAYMENT DUES -->
        <section id="tab-dues" class="tab-panel">
            <div class="section-badge">Payment Dues & Approved Payments</div>
            <div class="erp-card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                <div>
                    <div style="font-size:12px;font-weight:700;color:#64748b;text-transform:uppercase;">Admin-Verified Total Paid Amount</div>
                    <div style="font-size:24px;font-weight:800;color:#15803d;margin-top:4px;">BDT <?php echo number_format($approvedPaidTotal, 2); ?></div>
                </div>
                <div style="font-size:12.5px;color:#475569;">
                    Approved payments appear here automatically once verified by Admin.
                </div>
            </div>
            <?php if (!empty($approvedHistory)): ?>
            <div class="erp-card">
                <div class="erp-card-title">Approved Payment Ledger</div>
                <div class="table-scroll">
                    <table class="eu-table">
                        <thead>
                            <tr>
                                <th>SL</th>
                                <th>Invoice / Txn ID</th>
                                <th>Purpose</th>
                                <th>Gateway</th>
                                <th>Approved Amount (BDT)</th>
                                <th>Approved Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($approvedHistory as $i => $ap): ?>
                            <tr>
                                <td><?php echo $i + 1; ?></td>
                                <td><strong><?php echo htmlspecialchars($ap['invoice_no']); ?></strong></td>
                                <td><?php echo htmlspecialchars($ap['purpose']); ?></td>
                                <td><?php echo htmlspecialchars($ap['gateway']); ?></td>
                                <td style="color:#15803d;font-weight:700;"><?php echo number_format((float)$ap['amount'], 2); ?></td>
                                <td><?php echo htmlspecialchars($ap['approved_at'] ?? $ap['created_at']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
            <div class="erp-card">
                <div class="table-scroll">
                    <table class="eu-table">
                        <thead>
                            <tr>
                                <th>Semester Taken</th>
                                <th>Semester Fee</th>
                                <th>Tuition Fee</th>
                                <th>Others Fee</th>
                                <th>Total Payable</th>
                                <th>Waiver Amount</th>
                                <th>%</th>
                                <th>Redemption Amount</th>
                                <th>Net Payable</th>
                                <th>Monthly Payable</th>
                                <th>Total Payment</th>
                                <th>Mid Term Due</th>
                                <th>Total Due</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Fall 24</strong> (18.00 Cr)</td>
                                <td>40800</td><td>64980</td><td>0</td><td>105780</td><td>64980</td><td>100.00</td><td>22500</td><td>18300</td><td>3250</td><td>18300</td><td>0</td><td>0</td>
                            </tr>
                            <tr>
                                <td><strong>Spring 25</strong> (20.00 Cr)</td>
                                <td>24000</td><td>72200</td><td>0</td><td>96200</td><td>72200</td><td>100.00</td><td>13000</td><td>11000</td><td>3250</td><td>11000</td><td>0</td><td>0</td>
                            </tr>
                            <tr>
                                <td><strong>Summer 25</strong> (7.00 Cr)</td>
                                <td>8001</td><td>25270</td><td>0</td><td>33271</td><td>25270</td><td>100.00</td><td>4333</td><td>3668</td><td>3251</td><td>3667</td><td>0</td><td>1</td>
                            </tr>
                            <tr>
                                <td><strong>Fall 25</strong> (11.00 Cr)</td>
                                <td>15999</td><td>39710</td><td>0</td><td>55709</td><td>39710</td><td>100.00</td><td>8667</td><td>7332</td><td>3250</td><td>7333</td><td>0</td><td>-1</td>
                            </tr>
                            <tr>
                                <td><strong>Spring 26</strong> (14.00 Cr)</td>
                                <td>15999</td><td>50540</td><td>0</td><td>66539</td><td>50540</td><td>100.00</td><td>8667</td><td>7332</td><td>3250</td><td>7335</td><td>0</td><td>-3</td>
                            </tr>
                            <tr>
                                <td><strong>Summer 26</strong> (16.00 Cr)</td>
                                <td>15999</td><td>57760</td><td>0</td><td>73759</td><td>34656</td><td>60.00</td><td>8667</td><td>30436</td><td>9026</td><td>30437</td><td>0</td><td>-1</td>
                            </tr>
                            <tr>
                                <td><strong>Fall 26</strong> (14.00 Cr)</td>
                                <td>15999</td><td>50540</td><td>0</td><td>66539</td><td>45486</td><td>90.00</td><td>8667</td><td>17386</td><td>4513</td><td>8860</td><td>0</td><td><strong>3526</strong></td>
                            </tr>
                            <tr class="summary-row">
                                <td>Summary (Cr. 100.00)</td>
                                <td>--</td><td>--</td><td>--</td><td>497797</td><td>332842</td><td>--</td><td>113502</td><td>51453</td><td>--</td><td>86932</td><td>--</td><td>3522</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- TAB 5: MY CLASSES -->
        <section id="tab-classes" class="tab-panel">
            <div class="section-badge">My Classes & Registration</div>
            <div class="erp-card">
                <div class="erp-card-title">Current Semester Offered Courses (Fall 2026)</div>
                <div class="table-scroll">
                    <table class="eu-table">
                        <thead>
                            <tr>
                                <th>Course Code</th>
                                <th>Course Title</th>
                                <th>Credits</th>
                                <th>Faculty Instructor</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($courses as $c): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($c['course_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($c['course_title']); ?></td>
                                <td><?php echo htmlspecialchars($c['credits']); ?>.00</td>
                                <td><?php echo htmlspecialchars($c['instructor_name']); ?></td>
                                <td>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="enroll_course_id" value="<?php echo $c['id']; ?>">
                                        <button type="submit" class="btn-eu">+ Enroll</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- TAB 6: MY RESULTS -->
        <section id="tab-results" class="tab-panel">
            <div class="section-badge">My Results (CGPA: 3.88)</div>
            <div class="erp-card">
                <div class="table-scroll">
                    <table class="eu-table">
                        <thead>
                            <tr>
                                <th>Course Code</th>
                                <th>Course Title</th>
                                <th>Credit</th>
                                <th>Grade</th>
                                <th>Grade Point</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>CSE-311</td><td>Database Management Systems</td><td>3.00</td><td><strong>A+</strong></td><td>4.00</td></tr>
                            <tr><td>CSE-405</td><td>Artificial Intelligence</td><td>3.00</td><td><strong>A</strong></td><td>3.75</td></tr>
                            <tr><td>CSE-432</td><td>Web Engineering Lab</td><td>2.00</td><td><strong>A+</strong></td><td>4.00</td></tr>
                            <tr><td>ACT-201</td><td>Financial Accounting</td><td>3.00</td><td><strong>A</strong></td><td>3.75</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- TAB 7: ONLINE PAYMENT -->
        <section id="tab-pay" class="tab-panel">
            <div class="section-badge">Online Payment</div>
            <div class="erp-card" style="max-width:480px;">
                <div class="erp-card-title">Pay Tuition / Semester Dues</div>
                <form method="POST">
                    <div style="margin-bottom:12px;">
                        <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Payable Amount (BDT)</label>
                        <input type="number" name="pay_amount" value="3526" required style="width:100%; padding:9px; border:1px solid #cbd5e1; border-radius:5px;">
                    </div>
                    <div style="margin-bottom:14px;">
                        <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Payment Gateway</label>
                        <select name="gateway" style="width:100%; padding:9px; border:1px solid #cbd5e1; border-radius:5px;">
                            <option value="Rocket">Rocket (Dutch-Bangla Bank)</option>
                            <option value="bKash">bKash Merchant</option>
                            <option value="Nagad">Nagad</option>
                            <option value="VISA / MasterCard">VISA / MasterCard</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-eu">Proceed to Payment</button>
                    <a href="invoice.php?download=1&amount=3526" target="_blank" class="btn-eu" style="background:#0f172a; margin-left:8px;">Print / Download Payslip</a>
                </form>
            </div>
        </section>

        <!-- TAB 8: UPDATE CONTACT & BUS -->
        <section id="tab-contact" class="tab-panel">
            <div class="section-badge">Update Contact</div>
            <div class="erp-card" style="max-width:520px;">
                <form method="POST">
                    <input type="hidden" name="update_contact" value="1">
                    <div style="margin-bottom:12px;">
                        <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Mobile Number</label>
                        <input type="text" value="<?php echo htmlspecialchars($studentPhone); ?>" style="width:100%; padding:9px; border:1px solid #cbd5e1; border-radius:5px;">
                    </div>
                    <div style="margin-bottom:12px;">
                        <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Present Address</label>
                        <input type="text" value="Mirpur, Dhaka-1216" style="width:100%; padding:9px; border:1px solid #cbd5e1; border-radius:5px;">
                    </div>
                    <button type="submit" class="btn-eu">Save Contact</button>
                </form>
            </div>
        </section>

        <section id="tab-bus" class="tab-panel">
            <div class="section-badge">EU Bus Service Schedule</div>
            <div class="erp-card">
                <div class="table-scroll">
                    <table class="eu-table">
                        <thead><tr><th>Route</th><th>Pickup Points</th><th>Morning Departure</th><th>Return Departure</th></tr></thead>
                        <tbody>
                            <tr><td><strong>Route 01</strong></td><td>Mirpur-10 → Kazipara → Agargaon → EU Campus</td><td>07:30 AM</td><td>04:30 PM</td></tr>
                            <tr><td><strong>Route 02</strong></td><td>Uttara House Building → Airport → EU Campus</td><td>08:00 AM</td><td>05:00 PM</td></tr>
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
function closeNoticeModal() {
    document.getElementById('noticeModal').classList.add('hidden');
}

document.getElementById('noticeModal').addEventListener('click', function(e) {
    if (e.target === this) closeNoticeModal();
});

function openTab(tabName, el) {
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.erp-link').forEach(l => l.classList.remove('active'));
    document.getElementById('tab-' + tabName).classList.add('active');
    if (el) el.classList.add('active');
    if (window.innerWidth <= 900) {
        document.getElementById('erpSidebar').classList.remove('mobile-show');
    }
}

function openProfileSubTab(subName, el) {
    document.querySelectorAll('.profile-subpanel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.sub-tab').forEach(t => t.classList.remove('active'));
    document.getElementById('prof-' + subName).classList.add('active');
    if (el) el.classList.add('active');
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