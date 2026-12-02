<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php?role=student");
    exit();
}

$studentId = $_SESSION['user_id'];
$msg = "";
$error = "";
$perCreditFee = 3000; // 3,000 BDT per credit

if (isset($_POST['choose_course'])) {
    $courseId = $_POST['course_id'];
    $paymentMethod = trim($_POST['payment_method']);
    $transactionId = strtoupper(trim($_POST['transaction_id']));

    // Fetch credits to calculate exact course fee
    $cStmt = $pdo->prepare("SELECT credits FROM courses WHERE id = ?");
    $cStmt->execute([$courseId]);
    $courseData = $cStmt->fetch(PDO::FETCH_ASSOC);
    $feeAmount = ($courseData ? $courseData['credits'] : 3) * $perCreditFee;

    try {
        $stmt = $pdo->prepare("INSERT INTO enrollments (student_id, course_id, fee_amount, payment_method, transaction_id, payment_status) VALUES (?, ?, ?, ?, ?, 'Paid')");
        $stmt->execute([$studentId, $courseId, $feeAmount, $paymentMethod, $transactionId]);
        $msg = "Payment of {$feeAmount} BDT via {$paymentMethod} successful! Course enrolled.";
    } catch (PDOException $e) {
        $error = "You are already enrolled in this course.";
    }
}

$allCourses = $pdo->query("SELECT * FROM courses")->fetchAll(PDO::FETCH_ASSOC);

$myStmt = $pdo->prepare("
    SELECT c.*, e.id AS enrollment_id, e.fee_amount, e.payment_method, e.transaction_id, e.payment_status 
    FROM courses c 
    JOIN enrollments e ON c.id = e.course_id 
    WHERE e.student_id = ? 
    ORDER BY e.id DESC
");
$myStmt->execute([$studentId]);
$myCourses = $myStmt->fetchAll(PDO::FETCH_ASSOC);

$matStmt = $pdo->prepare("SELECT m.*, c.course_code, c.course_title FROM materials m JOIN courses c ON m.course_id = c.id JOIN enrollments e ON c.id = e.course_id WHERE e.student_id = ? ORDER BY m.id DESC");
$matStmt->execute([$studentId]);
$myMaterials = $matStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Portal - EduFlow</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="uni-header">
    <div class="uni-brand">
        <h1>STUDENT ACADEMIC PORTAL</h1>
        <p>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?> (ID: <?php echo $_SESSION['user_code']; ?>)</p>
    </div>
    <nav class="uni-nav">
        <a href="index.php">University Home</a>
        <a href="dashboard.php">Lab Demos</a>
        <a href="logout.php" class="btn-danger">Logout</a>
    </nav>
</header>

<div class="container">
    <?php if ($msg): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="grid-2">
        <!-- Course Registration & Tuition Payment -->
        <div class="card">
            <h3>Course Registration & Fee Payment</h3>
            <p style="font-size:13px; color:#64748b; margin-bottom:12px;">Tuition Rate: <b>3,000 BDT / Credit</b></p>
            <form method="POST" action="student_panel.php">
                <label>Select Course</label>
                <select name="course_id" required>
                    <?php foreach ($allCourses as $c): ?>
                        <?php $fee = $c['credits'] * $perCreditFee; ?>
                        <option value="<?php echo $c['id']; ?>">
                            <?php echo htmlspecialchars($c['course_code'] . " — " . $c['course_title'] . " (" . $c['credits'] . " Cr • " . number_format($fee) . " BDT)"); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Payment Method</label>
                <select name="payment_method" required>
                    <option value="bKash">bKash Mobile Banking</option>
                    <option value="Nagad">Nagad Mobile Banking</option>
                    <option value="Rocket">Rocket (DBBL)</option>
                    <option value="Visa / MasterCard">Visa / MasterCard</option>
                </select>

                <label>Transaction ID (TrxID)</label>
                <input type="text" name="transaction_id" placeholder="e.g., TXN9A8B7C6" required>

                <button type="submit" name="choose_course" class="btn btn-gold" style="width:100%;">Pay Fee & Enroll Course</button>
            </form>
        </div>

        <!-- Enrolled Courses & Printable Invoices -->
        <div class="card">
            <h3>My Enrolled Courses & Payment Invoices</h3>
            <?php if (empty($myCourses)): ?>
                <p style="font-size:14px; color:#64748b;">No courses enrolled yet. Complete payment on the left to enroll.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Fee & Method</th>
                            <th>Invoice</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($myCourses as $mc): ?>
                            <tr>
                                <td>
                                    <b><?php echo htmlspecialchars($mc['course_code']); ?></b><br>
                                    <small><?php echo htmlspecialchars($mc['course_title']); ?></small>
                                </td>
                                <td>
                                    <b><?php echo number_format($mc['fee_amount']); ?> BDT</b><br>
                                    <small style="color:#16a34a; font-weight:bold;">
                                        <?php echo htmlspecialchars($mc['payment_status'] . " (" . $mc['payment_method'] . ")"); ?>
                                    </small>
                                </td>
                                <td>
                                    <a href="invoice.php?id=<?php echo $mc['enrollment_id']; ?>" target="_blank" class="btn btn-sm">Print Invoice</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Study Materials -->
    <div class="card">
        <h3>Lecture Notes & Study Materials (For Your Enrolled Courses)</h3>
        <?php if (empty($myMaterials)): ?>
            <p style="font-size:14px; color:#64748b;">Enroll in a course above to unlock teacher study materials.</p>
        <?php else: ?>
            <?php foreach ($myMaterials as $mat): ?>
                <div style="border-bottom:1px solid #e2e8f0; padding:12px 0;">
                    <span style="background:#002147; color:white; padding:2px 8px; border-radius:4px; font-size:12px;">
                        <?php echo htmlspecialchars($mat['course_code']); ?>
                    </span>
                    <b style="margin-left:8px; color:#002147;"><?php echo htmlspecialchars($mat['title']); ?></b>
                    <p style="font-size:14px; color:#334155; margin-top:6px;"><?php echo htmlspecialchars($mat['description']); ?></p>
                    <small style="color:#64748b;">Uploaded by: <?php echo htmlspecialchars($mat['uploaded_by']); ?></small>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

</body>
</html>