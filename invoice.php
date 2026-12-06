<?php
require_once 'includes/auth_helper.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$stuId    = $_SESSION['student_id'] ?? '';
$stuName  = $_SESSION['full_name'] ?? $_SESSION['user_name'] ?? 'Student';
$stuEmail = $_SESSION['user_email'] ?? '';

$inv = null;
if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("
        SELECT e.*, u.user_code, u.full_name, u.email, 
               c.course_code, c.course_title, c.department, c.credits, c.instructor_name
        FROM enrollments e
        JOIN users u ON e.student_id = u.id
        JOIN courses c ON e.course_id = c.id
        WHERE e.id = ? AND e.student_id = ?
    ");
    $stmt->execute([$_GET['id'], $_SESSION['user_id']]);
    $inv = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($inv) {
    $invoiceNo   = "INV-" . date("Y") . "-" . str_pad($inv['id'], 5, "0", STR_PAD_LEFT);
    $amount      = (float)$inv['fee_amount'];
    $courseCode  = $inv['course_code'];
    $courseTitle = $inv['course_title'];
    $instructor  = $inv['instructor_name'];
    $credits     = $inv['credits'];
    $dept        = $inv['department'];
    $payMethod   = $inv['payment_method'] ?: 'Online / Invoice';
    $txnId       = $inv['transaction_id'] ?: $invoiceNo;
    $invDate     = date("d M Y, h:i A", strtotime($inv['enrolled_at']));
} else {
    $invoiceNo   = "INV-" . date("Ymd") . "-" . substr(preg_replace('/\D/', '', $stuId) ?: '1001', -4);
    $amount      = isset($_GET['amount']) ? max(1, (float)$_GET['amount']) : 3526.00;
    $courseCode  = "FALL-2026";
    $courseTitle = "Semester Tuition & Academic Fee Payslip";
    $instructor  = "Office of the Treasurer";
    $credits     = "14";
    $dept        = "CSE";
    $payMethod   = "Bank / Online Payslip";
    $txnId       = $invoiceNo;
    $invDate     = date("d M Y, h:i A");
}

// Record this invoice as Awaiting Payment Adjustment unless already recorded/approved
recordStudentPayment($pdo, $stuId, $stuName, $invoiceNo, $courseCode . ' — ' . $courseTitle, $amount, $payMethod);

// Check live approval status from student_payments
$stChk = $pdo->prepare("SELECT status FROM student_payments WHERE invoice_no = ? AND UPPER(student_id) = UPPER(?) LIMIT 1");
$stChk->execute([$invoiceNo, $stuId]);
$currentPayStatus = $stChk->fetchColumn() ?: 'pending';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($invoiceNo); ?> - EduFlow University Invoice</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f1f5f9; padding: 30px; color: #1e293b; }
        .invoice-box { max-width: 750px; margin: auto; background: #fff; padding: 40px; border: 1px solid #cbd5e1; border-top: 6px solid #002147; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #f59e0b; padding-bottom: 20px; margin-bottom: 25px; }
        .header h1 { color: #002147; margin: 0; font-size: 24px; }
        .header p { margin: 4px 0 0; color: #64748b; font-size: 13px; }
        .badge-paid { background: #dcfce7; color: #166534; border: 1px solid #16a34a; padding: 6px 14px; border-radius: 4px; font-weight: bold; font-size: 13px; }
        .badge-pending { background: #fef3c7; color: #92400e; border: 1px solid #f59e0b; padding: 6px 14px; border-radius: 4px; font-weight: bold; font-size: 13px; }
        .info-grid { display: flex; justify-content: space-between; margin-bottom: 30px; font-size: 14px; line-height: 1.6; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 25px; }
        th { background: #002147; color: #fff; text-align: left; padding: 12px; font-size: 14px; }
        td { padding: 12px; border-bottom: 1px solid #e2e8f0; font-size: 14px; }
        .total-row td { font-weight: bold; font-size: 16px; background: #f8fafc; color: #002147; border-top: 2px solid #002147; }
        .footer-note { font-size: 12px; color: #64748b; text-align: center; margin-top: 30px; border-top: 1px dashed #cbd5e1; padding-top: 15px; }
        .actions { max-width: 750px; margin: 0 auto 15px; display: flex; justify-content: space-between; }
        .btn { padding: 10px 18px; background: #002147; color: #fff; text-decoration: none; border: none; border-radius: 4px; font-weight: 600; cursor: pointer; font-size: 14px; }
        .btn-gold { background: #f59e0b; color: #002147; }
        @media print {
            body { background: #fff; padding: 0; }
            .actions { display: none; }
            .invoice-box { box-shadow: none; border: 1px solid #000; }
        }
    </style>
</head>
<body>

<div class="actions">
    <a href="student_panel.php" class="btn">← Back to Student Portal</a>
    <button onclick="window.print()" class="btn btn-gold">Print / Save as PDF</button>
</div>

<div class="invoice-box">
    <div class="header">
        <div>
            <h1>EDUFLOW UNIVERSITY</h1>
            <p>Office of the Treasurer & Student Accounts • Dhaka, Bangladesh</p>
        </div>
        <?php if ($currentPayStatus === 'approved'): ?>
            <div class="badge-paid">STATUS: APPROVED & PAID</div>
        <?php else: ?>
            <div class="badge-pending">STATUS: AWAITING ADMIN APPROVAL</div>
        <?php endif; ?>
    </div>

    <div class="info-grid">
        <div>
            <strong>Billed To (Student):</strong><br>
            Name: <b><?php echo strtoupper(htmlspecialchars($stuName)); ?></b><br>
            Student ID: <b><?php echo htmlspecialchars($stuId); ?></b><br>
            Email: <?php echo htmlspecialchars($stuEmail); ?><br>
            Department: <?php echo htmlspecialchars($dept); ?>
        </div>
        <div style="text-align: right;">
            <strong>Invoice Details:</strong><br>
            Invoice No: <b><?php echo htmlspecialchars($invoiceNo); ?></b><br>
            Date: <?php echo htmlspecialchars($invDate); ?><br>
            Payment Method: <b><?php echo htmlspecialchars($payMethod); ?></b><br>
            Reference ID: <code><?php echo htmlspecialchars($txnId); ?></code>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Code</th>
                <th>Description</th>
                <th>Office / Instructor</th>
                <th>Credits</th>
                <th style="text-align: right;">Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><b><?php echo htmlspecialchars($courseCode); ?></b></td>
                <td><?php echo htmlspecialchars($courseTitle); ?></td>
                <td><?php echo htmlspecialchars($instructor); ?></td>
                <td><?php echo htmlspecialchars($credits); ?></td>
                <td style="text-align: right;"><?php echo number_format($amount, 2); ?> BDT</td>
            </tr>
            <tr class="total-row">
                <td colspan="4" style="text-align: right;">Total Invoice Amount:</td>
                <td style="text-align: right;"><?php echo number_format($amount, 2); ?> BDT</td>
            </tr>
        </tbody>
    </table>

    <div class="footer-note">
        This is a computer-generated official tuition fee receipt from EduFlow University Portal.<br>
        Once approved by the Accounts Admin, this amount is credited to your Payment Dues ledger.
    </div>
</div>

</body>
</html>