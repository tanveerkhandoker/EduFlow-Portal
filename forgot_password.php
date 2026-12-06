<?php
require_once 'includes/auth_helper.php';

$step     = $_SESSION['fp_step'] ?? 1;
$flashMsg = '';
$errorMsg = '';

function normalizeBdPhone(string $rawPhone): string {
    $digits = preg_replace('/\D+/', '', $rawPhone);
    if (strpos($digits, '8801') === 0 && strlen($digits) === 13) {
        return '0' . substr($digits, 3);
    }
    if (strpos($digits, '1') === 0 && strlen($digits) === 10) {
        return '0' . $digits;
    }
    return $digits;
}

if (isset($_GET['reset'])) {
    unset($_SESSION['fp_step'], $_SESSION['fp_id'], $_SESSION['fp_email'], $_SESSION['fp_phone'], $_SESSION['fp_otp'], $_SESSION['fp_otp_exp']);
    $step = 1;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['send_otp'])) {
        $idNumber = strtoupper(trim($_POST['id_number'] ?? ''));
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');

        if ($idNumber === '' || $email === '' || $phone === '') {
            $errorMsg = 'Please enter your ID Number, Registered Email, and Registered Phone Number.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE (UPPER(student_id) = ? OR UPPER(user_code) = ?) AND LOWER(email) = LOWER(?) LIMIT 1");
            $stmt->execute([$idNumber, $idNumber, $email]);
            $candidate = $stmt->fetch(PDO::FETCH_ASSOC);

            $matchedUser = null;
            if ($candidate) {
                $dbPhoneNorm    = normalizeBdPhone((string)($candidate['phone'] ?? ''));
                $inputPhoneNorm = normalizeBdPhone($phone);
                if ($dbPhoneNorm !== '' && $dbPhoneNorm === $inputPhoneNorm) {
                    $matchedUser = $candidate;
                }
            }

            if (!$matchedUser) {
                $errorMsg = 'No matching account found. Your ID Number, Email, and Phone Number must match the details used during registration.';
            } else {
                $otp     = (string)random_int(100000, 999999);
                $mailErr = '';
                $sent    = sendOtpVerificationEmail($matchedUser['email'], $matchedUser['full_name'] ?? '', $otp, 'Password Reset Request', $mailErr);

                if (!$sent) {
                    $errorMsg = 'Could not send password reset OTP email: ' . $mailErr;
                } else {
                    $_SESSION['fp_id']      = $matchedUser['student_id'] ?: $matchedUser['user_code'];
                    $_SESSION['fp_email']   = $matchedUser['email'];
                    $_SESSION['fp_phone']   = $matchedUser['phone'];
                    $_SESSION['fp_otp']     = $otp;
                    $_SESSION['fp_otp_exp'] = time() + 600;
                    $_SESSION['fp_step']    = 2;
                    $step = 2;

                    $flashMsg = "Identity verified! A 6-digit password reset OTP has been emailed to {$matchedUser['email']}. Please check your Gmail Inbox (or Spam folder).";
                }
            }
        }
    } elseif (isset($_POST['reset_password'])) {
        $enteredOtp = trim($_POST['otp_code'] ?? '');
        $newPass    = trim($_POST['new_password'] ?? '');
        $confPass   = trim($_POST['confirm_password'] ?? '');

        if (time() > (int)($_SESSION['fp_otp_exp'] ?? 0)) {
            $errorMsg = 'Your OTP has expired. Please start password recovery again.';
        } elseif ($enteredOtp === '' || $enteredOtp !== ($_SESSION['fp_otp'] ?? '')) {
            $errorMsg = 'Invalid OTP code. Please check your email and try again.';
        } elseif (strlen($newPass) < 4) {
            $errorMsg = 'New password must be at least 4 characters.';
        } elseif ($newPass !== $confPass) {
            $errorMsg = 'Passwords do not match.';
        } else {
            $hashed = password_hash($newPass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ?, failed_attempts = 0, lock_level = 0, lock_until = 0 WHERE (UPPER(student_id) = ? OR UPPER(user_code) = ?) AND LOWER(email) = LOWER(?)");
            $stmt->execute([$hashed, $_SESSION['fp_id'], $_SESSION['fp_id'], $_SESSION['fp_email']]);

            unset($_SESSION['fp_step'], $_SESSION['fp_id'], $_SESSION['fp_email'], $_SESSION['fp_phone'], $_SESSION['fp_otp'], $_SESSION['fp_otp_exp']);
            $step = 3;
            $flashMsg = 'Your MY EU password has been updated successfully! You can now sign in with your new password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MY EU | Forgot Password — EduFlow University</title>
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
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        .eu-sub {
            font-size: 13px;
            font-weight: 700;
            color: var(--eu-blue);
            margin-bottom: 22px;
        }
        .alert-ok {
            background: #dcfce7;
            border: 1px solid #86efac;
            color: #166534;
            padding: 10px 12px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 16px;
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
            margin-bottom: 16px;
            text-align: left;
            line-height: 1.45;
        }
        .form-group { margin-bottom: 15px; text-align: left; }
        .form-group label {
            display: block;
            font-size: 12.5px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 5px;
        }
        .form-control {
            width: 100%;
            height: 48px;
            padding: 0 14px;
            font-size: 15px;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            outline: none;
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
            margin-top: 4px;
        }
        .btn-eu:hover { background: var(--eu-blue-dark); }
        .back-links {
            margin-top: 20px;
            font-size: 13.5px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .back-links a {
            color: var(--eu-blue);
            font-weight: 700;
            text-decoration: none;
        }
        .back-links a:hover { text-decoration: underline; }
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
    <div class="eu-sub">Verify Account & Reset Portal Password</div>

    <?php if ($flashMsg): ?>
        <div class="alert-ok"><?php echo htmlspecialchars($flashMsg); ?></div>
    <?php endif; ?>
    <?php if ($errorMsg): ?>
        <div class="alert-err"><?php echo htmlspecialchars($errorMsg); ?></div>
    <?php endif; ?>

    <?php if ($step === 1): ?>
        <form method="POST">
            <div class="form-group">
                <label>Organizational ID Number</label>
                <input type="text" name="id_number" class="form-control" placeholder="Enter your registered ID Number" required>
            </div>
            <div class="form-group">
                <label>Registered Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="Enter email used during registration" required>
            </div>
            <div class="form-group">
                <label>Registered Phone Number</label>
                <input type="tel" name="phone" class="form-control" placeholder="Enter phone number used during registration" required>
            </div>
            <button type="submit" name="send_otp" class="btn-eu">VERIFY & SEND EMAIL OTP</button>
        </form>

    <?php elseif ($step === 2): ?>
        <form method="POST">
            <div class="form-group">
                <label>6-Digit Verification Code (OTP)</label>
                <input type="text" name="otp_code" class="form-control" placeholder="Enter 6-digit OTP from your email" maxlength="6" required>
            </div>
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" class="form-control" placeholder="Enter new password" required>
            </div>
            <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" class="form-control" placeholder="Re-enter new password" required>
            </div>
            <button type="submit" name="reset_password" class="btn-eu">RESET PASSWORD</button>
        </form>
        <div class="back-links">
            <a href="forgot_password.php?reset=1">Re-enter ID, Email, or Phone</a>
        </div>

    <?php else: ?>
        <a href="login.php" class="btn-eu" style="display:inline-flex; align-items:center; justify-content:center; text-decoration:none;">RETURN TO SIGN IN</a>
    <?php endif; ?>

    <div class="back-links">
        <div>Remembered your password? <a href="login.php">Sign In Here</a></div>
        <div>Visit EduFlow University <a href="index.php">Official Website</a></div>
    </div>
</div>

</body>
</html>