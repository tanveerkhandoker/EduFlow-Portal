<?php
session_start();
require_once 'config/db.php';

// Allow access if logged in as student, or provide preview fallback if opened directly
$studentName  = $_SESSION['user_name']  ?? 'MD. TANVEER KHANDOKER';
$studentEmail = $_SESSION['user_email'] ?? 'tanveer.k@eduflow.edu.bd';
$studentId    = $_SESSION['student_id'] ?? '2243081129';
$regNo        = 'EU24381129';
$ugcId        = '03824205101129';
$flashMsg     = '';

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

// Handle Course Enrollment or Online Payment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['enroll_course_id'])) {
        $cid = (int)$_POST['enroll_course_id'];
        try {
            $stmt = $pdo->prepare("INSERT OR IGNORE INTO enrollments (student_email, course_id, status) VALUES (?, ?, 'Enrolled')");
            $stmt->execute([$studentEmail, $cid]);
        } catch (Exception $e) {}
        $flashMsg = "Course enrolled successfully! Your current credit load has been updated.";
    } elseif (isset($_POST['pay_amount'])) {
        $amt = htmlspecialchars($_POST['pay_amount']);
        $gw  = htmlspecialchars($_POST['gateway'] ?? 'Rocket');
        $txn = rand(710000000, 799999999);
        $_SESSION['last_txn'] = ['id' => $txn, 'date' => date('Y-m-d'), 'amount' => number_format((float)$amt, 2), 'gateway' => $gw];
        $flashMsg = "Payment of BDT {$amt} via {$gw} submitted (Txn ID: {$txn}). Awaiting adjustment.";
    } elseif (isset($_POST['update_contact'])) {
        $flashMsg = "Contact information updated successfully.";
    }
}

$lastTxn = $_SESSION['last_txn'] ?? [
    'id'      => '7235710532',
    'date'    => date('Y-m-d'),
    'amount'  => '3526.00',
    'gateway' => 'Rocket'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MY EU | Student ERP Portal — EduFlow University</title>
    <style>
        :root {
            --eu-blue: #0b4499;
            --eu-navy: #072352;
            --eu-accent: #1d63dc;
            --eu-bg: #f4f6f9;
            --eu-border: #e2e8f0;
            --eu-text: #1e293b;
            --eu-muted: #64748b;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--eu-bg);
            color: var(--eu-text);
            display: flex;
            min-height: 100vh;
        }

        /* LEFT SIDEBAR */
        .erp-sidebar {
            width: 245px;
            background: #ffffff;
            border-right: 1px solid var(--eu-border);
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            transition: all 0.25s ease;
            z-index: 100;
        }
        .erp-sidebar.collapsed { width: 0; overflow: hidden; border-right: none; }
        .erp-brand {
            height: 62px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0 18px;
            border-bottom: 1px solid var(--eu-border);
            text-decoration: none;
        }
        .erp-brand img { width: 34px; height: 34px; object-fit: contain; }
        .erp-brand span {
            font-size: 24px;
            font-weight: 900;
            color: var(--eu-blue);
            letter-spacing: -0.5px;
        }
        .erp-menu { padding: 12px 10px; overflow-y: auto; flex: 1; }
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
            gap: 10px;
            padding: 9px 12px;
            border-radius: 6px;
            color: #334155;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            margin-bottom: 2px;
            transition: 0.15s;
        }
        .erp-link:hover { background: #f1f5f9; color: var(--eu-blue); }
        .erp-link.active {
            background: #dbeafe;
            color: var(--eu-blue);
            font-weight: 700;
        }

        /* MAIN AREA */
        .erp-main { flex: 1; display: flex; flex-direction: column; min-width: 0; }
        .erp-topbar {
            height: 62px;
            background: #ffffff;
            border-bottom: 1px solid var(--eu-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 22px;
        }
        .erp-toggle-btn {
            background: none;
            border: none;
            font-size: 22px;
            color: var(--eu-blue);
            cursor: pointer;
            padding: 4px 8px;
        }
        .erp-user-pill {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 13px;
            font-weight: 700;
            color: #334155;
        }
        .erp-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: var(--eu-blue);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 13px;
        }
        .erp-logout {
            background: #fee2e2;
            color: #b91c1c;
            padding: 5px 11px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
        }

        /* CONTENT WRAPPER */
        .erp-content { padding: 20px 24px; flex: 1; }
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

        /* TAB PANELS */
        .tab-panel { display: none; }
        .tab-panel.active { display: block; }

        /* DASHBOARD CARDS (Matches Reference Screenshot 3) */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 20px;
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
            width: 34px;
            height: 34px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            margin-bottom: 14px;
        }
        .kpi-mint .kpi-icon  { background: #c5ebd8; color: #15803d; }
        .kpi-blue .kpi-icon  { background: #c7defb; color: #1d4ed8; }
        .kpi-amber .kpi-icon { background: #f5dfb9; color: #b45309; }
        .kpi-label { font-size: 12.5px; font-weight: 600; color: #475569; margin-bottom: 4px; }
        .kpi-val   { font-size: 26px; font-weight: 800; color: #0f172a; }

        /* DATA CARDS & TABLES */
        .erp-card {
            background: #ffffff;
            border: 1px solid var(--eu-border);
            border-radius: 8px;
            padding: 18px;
            margin-bottom: 18px;
            overflow-x: auto;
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
        }
        table.eu-table tr.summary-row td {
            font-weight: 800;
            background: #f8fafc;
            border-top: 2px solid #cbd5e1;
        }

        /* PROFILE HEADER & INFO TABLE (Matches Reference Screenshot 1) */
        .profile-banner {
            background: #dbeafe;
            border-radius: 8px;
            padding: 16px;
            display: flex;
            gap: 20px;
            align-items: center;
            margin-bottom: 16px;
        }
        .profile-photo {
            width: 112px;
            height: 126px;
            border-radius: 6px;
            object-fit: cover;
            background: #93c5fd;
            border: 2px solid #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 38px;
            font-weight: 800;
            color: #1e3a8a;
            flex-shrink: 0;
        }
        .profile-meta-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px 40px;
            flex: 1;
        }
        .meta-item small { display: block; font-size: 11px; color: #475569; }
        .meta-item strong { font-size: 13px; color: #0f172a; }

        .sub-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 14px;
            border-bottom: 1px solid var(--eu-border);
            padding-bottom: 8px;
        }
        .sub-tab {
            padding: 5px 12px;
            border-radius: 4px;
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
        }
        .sub-tab.active { background: var(--eu-accent); color: #ffffff; }

        .info-grid-table {
            width: 100%;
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

        .btn-eu {
            background: var(--eu-accent);
            color: #fff;
            border: none;
            padding: 7px 14px;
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
            .erp-sidebar { position: fixed; height: 100vh; left: -250px; }
            .erp-sidebar.mobile-show { left: 0; }
            .kpi-grid { grid-template-columns: 1fr; }
            .profile-banner { flex-direction: column; text-align: center; }
            .profile-meta-grid { grid-template-columns: 1fr; width: 100%; }
            .info-grid-table td { display: block; width: 100%; }
        }
    </style>
</head>
<body>

<!-- LEFT SIDEBAR -->
<aside class="erp-sidebar" id="erpSidebar">
    <a href="index.php" class="erp-brand">
        <img src="assets/images/logo.png" alt="EU Logo">
        <span>MY EU</span>
    </a>

    <div class="erp-menu">
        <div class="erp-cat">EU PORTAL</div>
        <a class="erp-link active" onclick="openTab('dashboard', this)">⊞ Dashboard</a>
        <a class="erp-link" onclick="openTab('profile', this)">👤 My Profile</a>
        <a class="erp-link" onclick="openTab('contact', this)">📞 Update Contact</a>
        <a class="erp-link" onclick="openTab('bus', this)">🚌 EU Bus Service</a>

        <div class="erp-cat">ACADEMICS</div>
        <a class="erp-link" onclick="openTab('classes', this)">📘 My Classes</a>
        <a class="erp-link" onclick="openTab('results', this)">📊 My Results</a>

        <div class="erp-cat">FINANCIAL</div>
        <a class="erp-link" onclick="openTab('dues', this)">💳 Payment Dues</a>
        <a class="erp-link" onclick="openTab('pay', this)">🧾 Online Payment</a>
        <a class="erp-link" href="invoice.php" target="_blank">🖨️ Generate Payslip</a>

        <div class="erp-cat">OTHERS</div>
        <a class="erp-link" href="index.php">🏠 Back to EU Website</a>
        <a class="erp-link" href="logout.php" style="color:#dc2626;">🚪 Sign Out</a>
    </div>
</aside>

<!-- MAIN PORTAL AREA -->
<div class="erp-main">
    <header class="erp-topbar">
        <button class="erp-toggle-btn" onclick="toggleSidebar()" aria-label="Toggle Menu">☰</button>

        <div class="erp-user-pill">
            <span class="erp-avatar">TK</span>
            <span><?php echo htmlspecialchars($studentId); ?> ▾</span>
            <a href="logout.php" class="erp-logout">Logout</a>
        </div>
    </header>

    <main class="erp-content">
        <?php if ($flashMsg): ?>
            <div class="alert-ok">✅ <?php echo $flashMsg; ?></div>
        <?php endif; ?>

        <!-- TAB 1: DASHBOARD -->
        <section id="tab-dashboard" class="tab-panel active">
            <div class="section-badge">Dashboard</div>

            <div class="kpi-grid">
                <div class="kpi-card kpi-mint">
                    <div class="kpi-icon">📄</div>
                    <div class="kpi-label">Required Credit</div>
                    <div class="kpi-val">145.00</div>
                </div>
                <div class="kpi-card kpi-blue">
                    <div class="kpi-icon">🎓</div>
                    <div class="kpi-label">Earned Credit</div>
                    <div class="kpi-val">83.00</div>
                </div>
                <div class="kpi-card kpi-amber">
                    <div class="kpi-icon">📖</div>
                    <div class="kpi-label">Current Credit Load</div>
                    <div class="kpi-val">14.00</div>
                </div>
            </div>

            <div class="erp-card">
                <div class="erp-card-title">Awaiting Payment Adjustment</div>
                <table class="eu-table">
                    <thead>
                        <tr>
                            <th>SL</th>
                            <th>Txn ID</th>
                            <th>Txn Date</th>
                            <th>Amount</th>
                            <th>Gateway</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>1</td>
                            <td><?php echo $lastTxn['id']; ?></td>
                            <td><?php echo $lastTxn['date']; ?></td>
                            <td><?php echo $lastTxn['amount']; ?></td>
                            <td><?php echo $lastTxn['gateway']; ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- TAB 2: MY PROFILE -->
        <section id="tab-profile" class="tab-panel">
            <div class="section-badge">My Profile</div>

            <div class="erp-card">
                <div class="profile-banner">
                    <div class="profile-photo">TK</div>
                    <div class="profile-meta-grid">
                        <div class="meta-item">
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

                <div class="sub-tabs">
                    <span class="sub-tab active">General</span>
                    <span class="sub-tab">Education</span>
                    <span class="sub-tab">Guardian</span>
                    <span class="sub-tab">Sibling</span>
                    <span class="sub-tab">Spouse</span>
                    <span class="sub-tab">Documents</span>
                </div>

                <div class="erp-card-title">Academic Information</div>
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
                        <td><small>Shift</small><strong>Day</strong></td>
                        <td><small>Program Type</small><strong>Bachelor</strong></td>
                    </tr>
                    <tr>
                        <td><small>Admission Date</small><strong>2024-08-12</strong></td>
                        <td><small>Waiver</small><strong>100.00 %</strong></td>
                    </tr>
                </table>

                <div class="erp-card-title">Personal Information</div>
                <table class="info-grid-table">
                    <tr>
                        <td><small>Phone Number</small><strong>01521738871</strong></td>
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
        </section>

        <!-- TAB 3: PAYMENT DUES (Matches Reference Screenshot 2) -->
        <section id="tab-dues" class="tab-panel">
            <div class="section-badge">Payment Dues</div>

            <div class="erp-card">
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
                            <td><strong>Fall 24</strong><br><small>18.00 Credit</small></td>
                            <td>40800</td><td>64980</td><td>0</td><td>105780</td><td>64980</td><td>100.00</td><td>22500</td><td>18300</td><td>3250</td><td>18300</td><td>0</td><td>0</td>
                        </tr>
                        <tr>
                            <td><strong>Spring 25</strong><br><small>20.00 Credit</small></td>
                            <td>24000</td><td>72200</td><td>0</td><td>96200</td><td>72200</td><td>100.00</td><td>13000</td><td>11000</td><td>3250</td><td>11000</td><td>0</td><td>0</td>
                        </tr>
                        <tr>
                            <td><strong>Summer 25</strong><br><small>7.00 Credit</small></td>
                            <td>8001</td><td>25270</td><td>0</td><td>33271</td><td>25270</td><td>100.00</td><td>4333</td><td>3668</td><td>3251</td><td>3667</td><td>0</td><td>1</td>
                        </tr>
                        <tr>
                            <td><strong>Fall 25</strong><br><small>11.00 Credit</small></td>
                            <td>15999</td><td>39710</td><td>0</td><td>55709</td><td>39710</td><td>100.00</td><td>8667</td><td>7332</td><td>3250</td><td>7333</td><td>0</td><td>-1</td>
                        </tr>
                        <tr>
                            <td><strong>Spring 26</strong><br><small>14.00 Credit</small></td>
                            <td>15999</td><td>50540</td><td>0</td><td>66539</td><td>50540</td><td>100.00</td><td>8667</td><td>7332</td><td>3250</td><td>7335</td><td>0</td><td>-3</td>
                        </tr>
                        <tr>
                            <td><strong>Summer 26</strong><br><small>16.00 Credit</small></td>
                            <td>15999</td><td>57760</td><td>0</td><td>73759</td><td>34656</td><td>60.00</td><td>8667</td><td>30436</td><td>9026</td><td>30437</td><td>0</td><td>-1</td>
                        </tr>
                        <tr>
                            <td><strong>Fall 26</strong><br><small>14.00 Credit</small></td>
                            <td>15999</td><td>50540</td><td>0</td><td>66539</td><td>45486</td><td>90.00</td><td>8667</td><td>17386</td><td>4513</td><td>8860</td><td>0</td><td><strong>3526</strong></td>
                        </tr>
                        <tr class="summary-row">
                            <td>Summary<br><small>Cr. 100.00</small></td>
                            <td>--</td><td>--</td><td>--</td><td>497797</td><td>332842</td><td>--</td><td>113502</td><td>51453</td><td>--</td><td>86932</td><td>--</td><td>3522</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- TAB 4: MY CLASSES & COURSE ENROLLMENT -->
        <section id="tab-classes" class="tab-panel">
            <div class="section-badge">My Classes & Registration</div>

            <div class="erp-card">
                <div class="erp-card-title">Current Semester Offered Courses (Fall 2026)</div>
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
        </section>

        <!-- TAB 5: MY RESULTS -->
        <section id="tab-results" class="tab-panel">
            <div class="section-badge">My Results (CGPA: 3.88)</div>
            <div class="erp-card">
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
        </section>

        <!-- TAB 6: ONLINE PAYMENT -->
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
                    <a href="invoice.php" target="_blank" class="btn-eu" style="background:#0f172a; margin-left:8px;">Print Payslip</a>
                </form>
            </div>
        </section>

        <!-- TAB 7: UPDATE CONTACT & BUS -->
        <section id="tab-contact" class="tab-panel">
            <div class="section-badge">Update Contact</div>
            <div class="erp-card" style="max-width:520px;">
                <form method="POST">
                    <input type="hidden" name="update_contact" value="1">
                    <div style="margin-bottom:12px;">
                        <label style="display:block; font-size:12px; font-weight:700; margin-bottom:4px;">Mobile Number</label>
                        <input type="text" value="01521738871" style="width:100%; padding:9px; border:1px solid #cbd5e1; border-radius:5px;">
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
                <table class="eu-table">
                    <thead><tr><th>Route</th><th>Pickup Points</th><th>Morning Departure</th><th>Return Departure</th></tr></thead>
                    <tbody>
                        <tr><td><strong>Route 01</strong></td><td>Mirpur-10 → Kazipara → Agargaon → EU Campus</td><td>07:30 AM</td><td>04:30 PM</td></tr>
                        <tr><td><strong>Route 02</strong></td><td>Uttara House Building → Airport → EU Campus</td><td>08:00 AM</td><td>05:00 PM</td></tr>
                    </tbody>
                </table>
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
</script>

</body>
</html>