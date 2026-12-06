<?php
require_once 'includes/auth_helper.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Ensure student_payments table exists so Admin Panel never crashes
$pdo->exec("CREATE TABLE IF NOT EXISTS student_payments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    student_id TEXT NOT NULL,
    student_name TEXT NOT NULL,
    invoice_no TEXT NOT NULL,
    purpose TEXT NOT NULL,
    gateway TEXT NOT NULL,
    amount REAL NOT NULL,
    status TEXT NOT NULL DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    approved_at DATETIME DEFAULT NULL
)");

$msg = "";

if (isset($_POST['approve_payment_id'])) {
    $payId = (int)$_POST['approve_payment_id'];
    $stmt = $pdo->prepare("UPDATE student_payments SET status = 'approved', approved_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->execute([$payId]);
    $msg = "Payment approved! Added to student's paid balance and removed from their Awaiting Payment Adjustment list.";
}

if (isset($_POST['reject_payment_id'])) {
    $payId = (int)$_POST['reject_payment_id'];
    $stmt = $pdo->prepare("DELETE FROM student_payments WHERE id = ?");
    $stmt->execute([$payId]);
    $msg = "Pending payment adjustment removed.";
}

if (isset($_POST['reset_user_password'])) {
    $targetUserId = (int)$_POST['target_user_id'];
    $newPass      = trim($_POST['admin_new_password'] ?? '');
    if (strlen($newPass) >= 4 && $targetUserId > 0) {
        $hashed = password_hash($newPass, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ?, failed_attempts = 0, lock_level = 0, lock_until = 0 WHERE id = ?");
        $stmt->execute([$hashed, $targetUserId]);
        $msg = "Password reset successfully for User #{$targetUserId} (lockout counters also cleared).";
    }
}

if (isset($_POST['add_course'])) {
    $stmt = $pdo->prepare("INSERT INTO courses (course_code, course_title, department, credits, instructor_name) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$_POST['course_code'], $_POST['course_title'], $_POST['department'], $_POST['credits'], $_POST['instructor_name']]);
    $msg = "New course added to SQL database!";
}

if (isset($_POST['update_course'])) {
    $stmt = $pdo->prepare("UPDATE courses SET course_code=?, course_title=?, department=?, credits=?, instructor_name=? WHERE id=?");
    $stmt->execute([$_POST['course_code'], $_POST['course_title'], $_POST['department'], $_POST['credits'], $_POST['instructor_name'], $_POST['course_id']]);
    $msg = "Course updated successfully!";
}

if (isset($_GET['delete_course'])) {
    $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->execute([$_GET['delete_course']]);
    $msg = "Course deleted from database.";
}

if (isset($_GET['delete_material'])) {
    $stmt = $pdo->prepare("DELETE FROM materials WHERE id = ?");
    $stmt->execute([$_GET['delete_material']]);
    $msg = "Study material removed.";
}

$editCourse = null;
if (isset($_GET['edit_course'])) {
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$_GET['edit_course']]);
    $editCourse = $stmt->fetch(PDO::FETCH_ASSOC);
}

$registeredUsers = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$pendingPayments = $pdo->query("SELECT * FROM student_payments WHERE status = 'pending' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$courses         = $pdo->query("SELECT * FROM courses ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$materials       = $pdo->query("SELECT m.*, c.course_code FROM materials m JOIN courses c ON m.course_id = c.id ORDER BY m.id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Control Panel - EduFlow</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="uni-header">
    <div class="uni-brand">
        <h1>ADMIN CONTROL PANEL</h1>
        <p>Logged in as: <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Admin'); ?></p>
    </div>
    <nav class="uni-nav">
        <a href="index.php">Public Site</a>
        <a href="api/export_data.php?format=json" target="_blank">JSON API</a>
        <a href="api/export_data.php?format=xml" target="_blank">XML API</a>
        <a href="logout.php" class="btn-danger">Logout</a>
    </nav>
</header>

<div class="container">
    <?php if ($msg): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <!-- REGISTERED ACCOUNTS DIRECTORY -->
    <div class="card">
        <h3>Registered Accounts Directory (<?php echo count($registeredUsers); ?> Users)</h3>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID Number</th>
                        <th>Full Name</th>
                        <th>Role</th>
                        <th>Registered Email</th>
                        <th>Registered Phone</th>
                        <th>Set New Password</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registeredUsers as $u): ?>
                        <?php $displayId = ($u['student_id'] ?? '') !== '' ? $u['student_id'] : ($u['user_code'] ?? ''); ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($displayId); ?></b></td>
                            <td><?php echo htmlspecialchars($u['full_name'] ?? ''); ?></td>
                            <td><?php echo strtoupper(htmlspecialchars($u['role'] ?? 'student')); ?></td>
                            <td><?php echo htmlspecialchars($u['email'] ?? ''); ?></td>
                            <td><b><?php echo htmlspecialchars(($u['phone'] ?? '') !== '' ? $u['phone'] : 'Not Provided'); ?></b></td>
                            <td>
                                <form method="POST" action="admin_panel.php" style="display:flex; gap:6px; align-items:center; margin:0;">
                                    <input type="hidden" name="target_user_id" value="<?php echo (int)$u['id']; ?>">
                                    <input type="text" name="admin_new_password" placeholder="New pass (min 4)" minlength="4" required style="width:130px; padding:5px 8px; margin:0;">
                                    <button type="submit" name="reset_user_password" class="btn btn-sm">Reset</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- PENDING STUDENT PAYMENTS -->
    <div class="card">
        <h3>Pending Student Payments & Invoice Adjustments (<?php echo count($pendingPayments); ?>)</h3>
        <?php if (empty($pendingPayments)): ?>
            <p style="color:#64748b; margin:8px 0 0;">No pending student payments or invoices awaiting approval.</p>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>Invoice / Txn ID</th>
                            <th>Purpose / Gateway</th>
                            <th>Amount (BDT)</th>
                            <th>Submitted</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingPayments as $p): ?>
                            <tr>
                                <td><b><?php echo htmlspecialchars($p['student_id']); ?></b></td>
                                <td><?php echo htmlspecialchars($p['student_name']); ?></td>
                                <td><code><?php echo htmlspecialchars($p['invoice_no']); ?></code></td>
                                <td><?php echo htmlspecialchars($p['purpose'] . ' (' . $p['gateway'] . ')'); ?></td>
                                <td><b>৳<?php echo number_format((float)$p['amount'], 2); ?></b></td>
                                <td><?php echo htmlspecialchars($p['created_at']); ?></td>
                                <td>
                                    <form method="POST" action="admin_panel.php" style="display:inline;">
                                        <input type="hidden" name="approve_payment_id" value="<?php echo (int)$p['id']; ?>">
                                        <button type="submit" class="btn btn-sm" style="background:#16a34a;">Accept</button>
                                    </form>
                                    <form method="POST" action="admin_panel.php" style="display:inline;" onsubmit="return confirm('Reject and remove this payment request?');">
                                        <input type="hidden" name="reject_payment_id" value="<?php echo (int)$p['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="grid-2">
        <div class="card">
            <h3><?php echo $editCourse ? "Edit Course (ID #{$editCourse['id']})" : "Add New University Course"; ?></h3>
            <form method="POST" action="admin_panel.php">
                <?php if ($editCourse): ?>
                    <input type="hidden" name="course_id" value="<?php echo $editCourse['id']; ?>">
                <?php endif; ?>

                <label>Course Code</label>
                <input type="text" name="course_code" value="<?php echo htmlspecialchars($editCourse['course_code'] ?? ''); ?>" placeholder="e.g., CSE-410" required>

                <label>Course Title</label>
                <input type="text" name="course_title" value="<?php echo htmlspecialchars($editCourse['course_title'] ?? ''); ?>" placeholder="e.g., Computer Networking" required>

                <label>Department</label>
                <input type="text" name="department" value="<?php echo htmlspecialchars($editCourse['department'] ?? 'CSE'); ?>" required>

                <label>Credits</label>
                <input type="number" name="credits" value="<?php echo htmlspecialchars($editCourse['credits'] ?? '3'); ?>" required>

                <label>Assigned Teacher</label>
                <input type="text" name="instructor_name" value="<?php echo htmlspecialchars($editCourse['instructor_name'] ?? ''); ?>" placeholder="e.g., Md. Harun-Ar-Rashid" required>

                <?php if ($editCourse): ?>
                    <button type="submit" name="update_course" class="btn btn-gold">Save Changes</button>
                    <a href="admin_panel.php" class="btn">Cancel</a>
                <?php else: ?>
                    <button type="submit" name="add_course" class="btn">Add Course to SQL</button>
                <?php endif; ?>
            </form>
        </div>

        <div class="card">
            <h3>Manage Course Materials (All Faculty)</h3>
            <table>
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Title</th>
                        <th>By</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($materials as $m): ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($m['course_code']); ?></b></td>
                            <td><?php echo htmlspecialchars($m['title']); ?></td>
                            <td><?php echo htmlspecialchars($m['uploaded_by']); ?></td>
                            <td>
                                <a href="admin_panel.php?delete_material=<?php echo $m['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this material?');">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h3>SQL Courses Directory (Edit / Delete)</h3>
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Course Title</th>
                    <th>Dept</th>
                    <th>Credits</th>
                    <th>Instructor</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($courses as $c): ?>
                    <tr>
                        <td><b><?php echo htmlspecialchars($c['course_code']); ?></b></td>
                        <td><?php echo htmlspecialchars($c['course_title']); ?></td>
                        <td><?php echo htmlspecialchars($c['department']); ?></td>
                        <td><?php echo $c['credits']; ?></td>
                        <td><?php echo htmlspecialchars($c['instructor_name']); ?></td>
                        <td>
                            <a href="admin_panel.php?edit_course=<?php echo $c['id']; ?>" class="btn btn-gold btn-sm">Edit</a>
                            <a href="admin_panel.php?delete_course=<?php echo $c['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this course?');">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>