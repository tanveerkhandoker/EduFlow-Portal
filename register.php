<?php
require_once 'includes/auth_helper.php';

$step     = $_SESSION['reg_step'] ?? 1;
$flashMsg = '';
$errorMsg = '';

if (isset($_GET['restart'])) {
    unset($_SESSION['reg_step'], $_SESSION['reg_data'], $_SESSION['reg_otp'], $_SESSION['reg_otp_exp']);
    $step = 1;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['start_register'])) {
        $role     = trim($_POST['role'] ?? 'student');
        $idNumber = strtoupper(trim($_POST['id_number'] ?? ''));
        $fullName = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (!in_array($role, ['student', 'teacher'], true)) {
            $role = 'student';
        }

        if ($idNumber === '' || $fullName === '' || $email === '' || $phone === '' || $password === '') {
            $errorMsg = 'Please fill out all required fields (including Email and Phone Number).';
        } elseif ($idNumber === '9901' || strpos($idNumber, '99') === 0 || strpos($idNumber, 'ADM') === 0) {
            $errorMsg = 'This ID range is reserved and cannot be registered.';
        } elseif ($role === 'student' && !preg_match('/^22\d{8}$/', $idNumber)) {
            $errorMsg = 'Student ID must be exactly 10 digits starting with 22 (e.g., 2243081130).';
        } elseif ($role === 'teacher' && !preg_match('/^55\d+$/', $idNumber)) {
            $errorMsg = 'Teacher ID must start with 55 (e.g., 5501 or 55104).';
        } elseif (strlen($password) < 4) {
            $errorMsg = 'Password must be at least 4 characters long.';
        } else {
            $dup = $pdo->prepare("SELECT student_id, email, phone FROM users WHERE UPPER(student_id) = ? OR UPPER(user_code) = ? OR LOWER(email) = LOWER(?) OR phone = ? LIMIT 1");
            $dup->execute([$idNumber, $idNumber, $email, $phone]);
            $existing = $dup->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $errorMsg = 'An account with this ID Number, Email, or Phone Number is already registered. Please sign in or use Forgot Password.';
            } else {
                $otp     = (string)random_int(100000, 999999);
                $mailErr = '';
                $sent    = sendOtpVerificationEmail($email, $fullName, $otp, 'New Account Registration', $mailErr);

                if (!$sent) {
                    $errorMsg = 'Could not send verification OTP email: ' . $mailErr;
                } else {
                    $_SESSION['reg_data'] = [
                        'role'      => $role,
                        'id_number' => $idNumber,
                        'full_name' => $fullName,
                        'email'     => $email,
                        'phone'     => $phone,
                        'password'  => password_hash($password, PASSWORD_DEFAULT)
                    ];
                    $_SESSION['reg_otp']     = $otp;
                    $_SESSION['reg_otp_exp'] = time() + 600;
                    $_SESSION['reg_step']    = 2;
                    $step = 2;

                    $flashMsg = "A 6-digit verification code (OTP) has been emailed to {$email}. Please check your Gmail Inbox (or Spam folder) and enter it below.";
                }
            }
        }
    } elseif (isset($_POST['verify_otp'])) {
        $code = trim($_POST['otp_code'] ?? '');
        if (time() > (int)($_SESSION['reg_otp_exp'] ?? 0)) {
            $errorMsg = 'Your OTP has expired. Please restart registration to receive a new code.';
        } elseif ($code === '' || $code !== ($_SESSION['reg_otp'] ?? '')) {
            $errorMsg = 'Incorrect verification code (OTP). Please check your email and try again.';
        } else {
            $d = $_SESSION['reg_data'];
            $newUserId = insertUserSafely($pdo, [
                'user_code'  => $d['id_number'],
                'student_id' => $d['id_number'],
                'full_name'  => $d['full_name'],
                'email'      => $d['email'],
                'phone'      => $d['phone'],
                'password'   => $d['password'],
                'role'       => $d['role']
            ]);

            $_SESSION['user_id']    = $newUserId;
            $_SESSION['user_name']  = strtoupper($d['full_name']);
            $_SESSION['full_name']  = strtoupper($d['full_name']);
            $_SESSION['user_email'] = $d['email'];
            $_SESSION['user_phone'] = $d['phone'];
            $_SESSION['student_id'] = $d['id_number'];
            $_SESSION['teacher_id'] = $d['id_number'];
            $_SESSION['user_role']  = $d['role'];
            $_SESSION['role']       = $d['role'];

            unset($_SESSION['reg_step'], $_SESSION['reg_data'], $_SESSION['reg_otp'], $_SESSION['reg_otp_exp']);

            if ($d['role'] === 'teacher') {
                header('Location: teacher_panel.php');
            } else {
                header('Location: student_panel.php');
            }
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MY EU | Create Academic Account — EduFlow University</title>
    <style>
        :root {
            --eu-blue: #1644a3;
            --eu-blue-dark: #0f327d;
            --eu-focus-ring: rgba(59, 130, 246, 0.25);
            --eu-text: #1e293b;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f1f5f9;
            color: var(--eu-text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 28px 16px;
        }
        .card-box {
            width: 100%;
            max-width: 450px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 36px 34px 32px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.07), 0 1px 3px rgba(15, 23, 42, 0.04);
            text-align: center;
        }
        .eu-logo-img {
            width: 112px;
            height: 120px;
            object-fit: contain;
            margin-bottom: 14px;
        }
        .eu-uni-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--eu-blue);
            letter-spacing: 0.8px;
            line-height: 1.2;
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        .eu-sub {
            font-size: 13px;
            font-weight: 700;
            color: var(--eu-blue);
            margin-bottom: 20px;
        }
        .alert-ok {
            background: #dcfce7;
            border: 1px solid #86efac;
            color: #166534;
            padding: 10px 12px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 15px;
            text-align: left;
            line-height: 1.45;
        }
        .alert-err {
            background: #fee2e2;
            border: 1px solid #fca5a5;
            color: #991b1b;
            padding: 10px 12px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 15px;
            text-align: left;
            line-height: 1.45;
        }
        .form-group { margin-bottom: 14px; text-align: left; }
        .form-group label {
            display: block;
            font-size: 12.5px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 5px;
        }
        .form-control {
            width: 100%;
            height: 46px;
            padding: 0 14px;
            font-size: 14.5px;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            outline: none;
            background: #ffffff;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .form-control:focus {
            border-color: #60a5fa;
            box-shadow: 0 0 0 3.5px var(--eu-focus-ring);
        }
        .btn-eu {
            width: 100%;
            height: 46px;
            background: var(--eu-blue);
            color: #ffffff;
            border: none;
            border-radius: 7px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 6px;
        }
        .btn-eu:hover { background: var(--eu-blue-dark); }
        .links {
            margin-top: 18px;
            font-size: 13.5px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .links a {
            color: var(--eu-blue);
            font-weight: 700;
            text-decoration: none;
        }
        .links a:hover { text-decoration: underline; }
        @media (max-width: 480px) {
            .card-box { padding: 28px 20px 26px; }
            .eu-uni-title { font-size: 21px; letter-spacing: 0.5px; }
        }
    </style>
</head>
<body>

<div class="card-box">
    <img src="assets/images/logo.png" alt="EduFlow University Shield" class="eu-logo-img" onerror="this.style.display='none'">
    <div class="eu-uni-title">EDUFLOW UNIVERSITY</div>
    <div class="eu-sub">New Account Registration & Email OTP Verification</div>

    <?php if ($flashMsg): ?>
        <div class="alert-ok"><?php echo htmlspecialchars($flashMsg); ?></div>
    <?php endif; ?>
    <?php if ($errorMsg): ?>
        <div class="alert-err"><?php echo htmlspecialchars($errorMsg); ?></div>
    <?php endif; ?>

    <?php if ($step === 1): ?>
        <form method="POST">
            <div class="form-group">
                <label>Account Role</label>
                <select name="role" id="roleSelect" class="form-control" onchange="updateIdField()">
                    <option value="student">Student</option>
                    <option value="teacher">Faculty / Teacher</option>
                </select>
            </div>
            <div class="form-group">
                <label id="idLabel">Student ID</label>
                <input type="text" name="id_number" id="regIdInput" class="form-control" maxlength="10" placeholder="Enter your 10-digit Student ID" required>
            </div>
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" class="form-control" placeholder="Enter your full name" required>
            </div>
            <div class="form-group">
                <label>Email Address (6-digit OTP will be emailed here)</label>
                <input type="email" name="email" class="form-control" placeholder="yourname@gmail.com" required>
            </div>
            <div class="form-group">
                <label>Phone Number</label>
                <input type="tel" name="phone" class="form-control" placeholder="01XXXXXXXXX" required>
            </div>
            <div class="form-group">
                <label>Create Password</label>
                <input type="password" name="password" class="form-control" placeholder="Create a strong password" required>
            </div>
            <button type="submit" name="start_register" class="btn-eu">Register & Send Email OTP</button>
        </form>
    <?php else: ?>
        <form method="POST">
            <div class="form-group">
                <label>Enter 6-Digit Verification Code (OTP)</label>
                <input type="text" name="otp_code" class="form-control" placeholder="Enter 6-digit OTP from your email" maxlength="6" required>
            </div>
            <button type="submit" name="verify_otp" class="btn-eu">Verify OTP & Activate Account</button>
        </form>
        <div class="links">
            <a href="register.php?restart=1">Edit Registration Details</a>
        </div>
    <?php endif; ?>

    <div class="links">
        <div>Already have an account? <a href="login.php">Sign In Here</a></div>
        <div>Visit EduFlow University <a href="index.php">Official Website</a></div>
    </div>
</div>

<script>
function updateIdField() {
    const role  = document.getElementById('roleSelect').value;
    const label = document.getElementById('idLabel');
    const input = document.getElementById('regIdInput');
    if (role === 'teacher') {
        label.textContent = 'Teacher ID';
        input.removeAttribute('maxlength');
        input.placeholder = 'Enter your Faculty / Teacher ID';
    } else {
        label.textContent = 'Student ID';
        input.setAttribute('maxlength', '10');
        input.placeholder = 'Enter your 10-digit Student ID';
    }
}
</script>

</body>
</html>