<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header("Location: login.php");
    exit();
}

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

if (!$inv) {
    die("Invoice not found or access denied.");
}

$invoiceNo = "INV-" . date("Y") . "-" . str_pad($inv['id'], 5, "0", STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $invoiceNo; ?> - EduFlow University Invoice</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f1f5f9; padding: 30px; color: #1e293b; }
        .invoice-box { max-width: 750px; margin: auto; background: #fff; padding: 40px; border: 1px solid #cbd5e1; border-top: 6px solid #002147; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #f59e0b; padding-bottom: 20px; margin-bottom: 25px; }
        .header h1 { color: #002147; margin: 0; font-size: 24px; }
        .header p { margin: 4px 0 0; color: #64748b; font-size: 13px; }
        .badge-paid { background: #dcfce7; color: #166534; border: 1px solid #16a34a; padding: 6px 14px; border-radius: 4px; font-weight: bold; font-size: 14px; }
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
        <div class="badge-paid">STATUS: <?php echo strtoupper(htmlspecialchars($inv['payment_status'])); ?></div>
    </div>

    <div class="info-grid">
        <div>
            <strong>Billed To (Student):</strong><br>
            Name: <?php echo htmlspecialchars($inv['full_name']); ?><br>
            Student ID: <b><?php echo htmlspecialchars($inv['user_code']); ?></b><br>
            Email: <?php echo htmlspecialchars($inv['email']); ?><br>
            Department: <?php echo htmlspecialchars($inv['department']); ?>
        </div>
        <div style="text-align: right;">
            <strong>Invoice Details:</strong><br>
            Invoice No: <b><?php echo $invoiceNo; ?></b><br>
            Date: <?php echo date("d M Y, h:i A", strtotime($inv['enrolled_at'])); ?><br>
            Payment Method: <b><?php echo htmlspecialchars($inv['payment_method']); ?></b><br>
            Transaction ID: <code><?php echo htmlspecialchars($inv['transaction_id']); ?></code>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Course Code</th>
                <th>Course Title</th>
                <th>Instructor</th>
                <th>Credits</th>
                <th style="text-align: right;">Tuition Fee</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><b><?php echo htmlspecialchars($inv['course_code']); ?></b></td>
                <td><?php echo htmlspecialchars($inv['course_title']); ?></td>
                <td><?php echo htmlspecialchars($inv['instructor_name']); ?></td>
                <td><?php echo $inv['credits']; ?></td>
                <td style="text-align: right;"><?php echo number_format($inv['fee_amount'], 2); ?> BDT</td>
            </tr>
            <tr class="total-row">
                <td colspan="4" style="text-align: right;">Total Paid Amount:</td>
                <td style="text-align: right;"><?php echo number_format($inv['fee_amount'], 2); ?> BDT</td>
            </tr>
        </tbody>
    </table>

    <div class="footer-note">
        This is a computer-generated official tuition fee receipt from EduFlow University Portal.<br>
        No physical signature is required.
    </div>
</div>

</body>
</html>