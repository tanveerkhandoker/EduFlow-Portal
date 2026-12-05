<?php
session_start();
require_once 'config/db.php';

$facultyName = $_SESSION['user_name'] ?? 'MD. HARUN-AR-RASHID';
$facultyId   = 'FAC-CSE-104';
$flashMsg    = '';

// Initialize Gate RFID Card Punch Log in Session
if (!isset($_SESSION['gate_punches'])) {
    $_SESSION['gate_punches'] = [
        ['date' => date('Y-m-d'), 'gate' => 'Main Gate RFID Reader #01', 'in' => '08:42:15 AM', 'out' => '--:--', 'status' => 'On Campus (Punched In)'],
        ['date' => date('Y-m-d', strtotime('-1 day')), 'gate' => 'Academic Building Gate #02', 'in' => '08:38:04 AM', 'out' => '04:51:22 PM', 'status' => 'Completed'],
        ['date' => date('Y-m-d', strtotime('-2 days')), 'gate' => 'Main Gate RFID Reader #01', 'in' => '08:45:10 AM', 'out' => '04:40:09 PM', 'status' => 'Completed']
    ];
}

// Handle Actions: Gate RFID Card Punch, Material Upload, Attendance Save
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
    <title>MY EU Faculty ERP | EduFlow University</title>
    <style>
        :root {
            --eu-blue: #0b4499;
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
            display: flex;
            min-height: 100vh;
        }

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
        .erp-brand span { font-size: 24px; font-weight: 900; color: var(--eu-blue); letter-spacing: -0.5px; }
        .erp-menu { padding: 12px 10px; flex: 1; }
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
        }
        .erp-link:hover { background: #f1f5f9; color: var(--eu-blue); }
        .erp-link.active { background: #dbeafe; color: var(--eu-blue); font-weight: 700; }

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
        .erp-toggle-btn { background: none; border: none; font-size: 22px; color: var(--eu-blue); cursor: pointer; }
        .erp-user-pill { display: flex; align-items: center; gap: 12px; font-size: 13px; font-weight: 700; }
        .erp-avatar {
            width: 34px; height: 34px; border-radius: 50%;
            background: var(--eu-blue); color: #fff;
            display: inline-flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 13px;
        }
        .erp-logout {
            background: #fee2e2; color: #b91c1c; padding: 5px 11px;
            border-radius: 5px; text-decoration: none; font-size: 12px; font-weight: 700;
        }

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

        .tab-panel { display: none; }
        .tab-panel.active { display: block; }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 20px;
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
            padding: 18px;
            margin-bottom: 18px;
            overflow-x: auto;
        }
        .erp-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 12px;
        }
        .erp-card-title { font-size: 14px; font-weight: 700; color: var(--eu-blue); }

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
        table.eu-table td { padding: 10px 12px; border-bottom: 1px solid #e2e8f0; }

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
            .erp-sidebar { position: fixed; height: 100vh; left: -250px; }
            .erp-sidebar.mobile-show { left: 0; }
            .kpi-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<aside class="erp-sidebar" id="erpSidebar">
    <a href="index.php" class="erp-brand">
        <img src="assets/images/logo.png" alt="EU Logo">
        <span>MY EU</span>
    </a>

    <div class="erp-menu">
        <div class="erp-cat">FACULTY PORTAL</div>
        <a class="erp-link active" onclick="openTab('dashboard', this)">⊞ Faculty Dashboard</a>
        <a class="erp-link" onclick="openTab('gate', this)">🪪 Gate RFID Punch Log</a>

        <div class="erp-cat">ACADEMICS & CLASSES</div>
        <a class="erp-link" onclick="openTab('courses', this)">📚 Courses & Sections</a>
        <a class="erp-link" onclick="openTab('attendance', this)">✅ Student Attendance</a>
        <a class="erp-link" onclick="openTab('materials', this)">📤 Upload Study Materials</a>
        <a class="erp-link" onclick="openTab('marks', this)">📝 Marks & Grade Entry</a>

        <div class="erp-cat">OTHERS</div>
        <a class="erp-link" href="index.php">🏠 Back to EU Website</a>
        <a class="erp-link" href="logout.php" style="color:#dc2626;">🚪 Sign Out</a>
    </div>
</aside>

<div class="erp-main">
    <header class="erp-topbar">
        <button class="erp-toggle-btn" onclick="toggleSidebar()" aria-label="Toggle Menu">☰</button>

        <div class="erp-user-pill">
            <span class="erp-avatar">HR</span>
            <span><?php echo htmlspecialchars($facultyId); ?> ▾</span>
            <a href="logout.php" class="erp-logout">Logout</a>
        </div>
    </header>

    <main class="erp-content">
        <?php if ($flashMsg): ?>
            <div class="alert-ok">✅ <?php echo $flashMsg; ?></div>
        <?php endif; ?>

        <!-- TAB 1: FACULTY DASHBOARD -->
        <section id="tab-dashboard" class="tab-panel active">
            <div class="section-badge">Faculty Dashboard — <?php echo strtoupper(htmlspecialchars($facultyName)); ?></div>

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
                    <div class="erp-card-title">🪪 Campus Gate Smart-Card (RFID) Attendance Log</div>
                    <form method="POST" style="display:flex; gap:8px;">
                        <button type="submit" name="gate_punch_type" value="IN" class="btn-eu btn-green">Tap Card: Punch IN</button>
                        <button type="submit" name="gate_punch_type" value="OUT" class="btn-eu btn-amber">Tap Card: Punch OUT</button>
                    </form>
                </div>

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

            <!-- ASSIGNED COURSES & SECTIONS -->
            <div class="erp-card">
                <div class="erp-card-title">Assigned Courses & Sections (Fall 2026)</div>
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
        </section>

        <!-- TAB 2: GATE RFID PUNCH FULL LOG -->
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
        </section>

        <!-- TAB 3: COURSES & SECTIONS -->
        <section id="tab-courses" class="tab-panel">
            <div class="section-badge">Assigned Courses & Sections</div>
            <div class="erp-card">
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
        </section>

        <!-- TAB 4: STUDENT ATTENDANCE SHEET -->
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
                </form>
            </div>
        </section>

        <!-- TAB 5: UPLOAD STUDY MATERIALS (Connected to SQLite & Homepage) -->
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

        <!-- TAB 6: MARKS & GRADE ENTRY -->
        <section id="tab-marks" class="tab-panel">
            <div class="section-badge">Marks & Grade Entry</div>
            <div class="erp-card">
                <table class="eu-table">
                    <thead><tr><th>Student ID</th><th>Name</th><th>Attendance (10)</th><th>Midterm (30)</th><th>Final (60)</th><th>Total</th><th>Grade</th></tr></thead>
                    <tbody>
                        <tr><td><strong>2243081129</strong></td><td>MD. TANVEER KHANDOKER</td><td>10</td><td>28</td><td>55</td><td><strong>93</strong></td><td><span class="badge-green">A+</span></td></tr>
                        <tr><td><strong>2243081130</strong></td><td>NUSRAT JAHAN MIM</td><td>9</td><td>25</td><td>48</td><td><strong>82</strong></td><td><span class="badge-green">A+</span></td></tr>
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