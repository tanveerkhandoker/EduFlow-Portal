<?php
require_once 'includes/auth_helper.php';

$errorMsg      = '';
$lockRemaining = 0;

// Check active session-level lockout
$sessionLockUntil = (int)($_SESSION['login_lock_until'] ?? 0);
if ($sessionLockUntil > time()) {
    $lockRemaining = $sessionLockUntil - time();
}

// Generate a fresh math CAPTCHA on GET or refresh
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || isset($_GET['refresh_captcha'])) {
    $a  = rand(10, 20);
    $b  = rand(1, 9);
    $op = rand(0, 1) ? '+' : '-';
    $_SESSION['captcha_q']   = "{$a} {$op} {$b} = ?";
    $_SESSION['captcha_ans'] = ($op === '+') ? ($a + $b) : ($a - $b);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idNumber  = strtoupper(trim($_POST['id_number'] ?? ''));
    $password  = trim($_POST['password'] ?? '');
    $captchaIn = trim($_POST['captcha_ans'] ?? '');
    $expected  = (string)($_SESSION['captcha_ans'] ?? '');

    // Refresh CAPTCHA for next try
    $a  = rand(10, 20);
    $b  = rand(1, 9);
    $op = rand(0, 1) ? '+' : '-';
    $_SESSION['captcha_q']   = "{$a} {$op} {$b} = ?";
    $_SESSION['captcha_ans'] = ($op === '+') ? ($a + $b) : ($a - $b);

    // Check database-level lockout for this specific ID as well
    $dbUser = null;
    if ($idNumber !== '') {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE UPPER(student_id) = ? LIMIT 1");
        $stmt->execute([$idNumber]);
        $dbUser = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($dbUser && (int)$dbUser['lock_until'] > time()) {
            $lockRemaining = max($lockRemaining, (int)$dbUser['lock_until'] - time());
        }
    }

    if ($lockRemaining > 0) {
        $errorMsg = "ERP is disabled due to too many wrong attempts. Try again when the timer finishes.";
    } elseif ($captchaIn === '' || $captchaIn !== $expected) {
        $errorMsg = 'Incorrect CAPTCHA answer. Please solve the math question and try again.';
    } elseif ($idNumber === '' || $password === '') {
        $errorMsg = 'Please enter both your ID Number and Password.';
    } elseif (!$dbUser) {
        // ID does not exist in registered database records
        $sessFails = (int)($_SESSION['session_failed_attempts'] ?? 0) + 1;
        $_SESSION['session_failed_attempts'] = $sessFails;

        if ($sessFails >= 3) {
            $newLevel    = (int)($_SESSION['session_lock_level'] ?? 0) + 1;
            $lockSeconds = getProgressiveLockSeconds($newLevel);
            $lockUntil   = time() + $lockSeconds;

            $_SESSION['session_lock_level']      = $newLevel;
            $_SESSION['login_lock_until']        = $lockUntil;
            $_SESSION['session_failed_attempts'] = 0;
            $lockRemaining = $lockSeconds;

            sendSecurityLockoutAlert($idNumber, $lockSeconds, $newLevel);
            $mins = round($lockSeconds / 60);
            $errorMsg = "ID Number not found. 3 failed attempts reached — locked for {$mins} minute(s) and alert sent to Gmail.";
        } else {
            $left = 3 - $sessFails;
            $errorMsg = "ID Number not found in system records. Please register first. ({$left} attempt(s) left)";
        }
    } else {
        // ID exists in database — strictly verify password hash
        $passwordValid = password_verify($password, $dbUser['password']);

        if (!$passwordValid) {
            $newAttempts = (int)$dbUser['failed_attempts'] + 1;
            $sessFails   = (int)($_SESSION['session_failed_attempts'] ?? 0) + 1;
            $_SESSION['session_failed_attempts'] = $sessFails;

            if ($newAttempts >= 3 || $sessFails >= 3) {
                $newLevel    = max((int)$dbUser['lock_level'], (int)($_SESSION['session_lock_level'] ?? 0)) + 1;
                $lockSeconds = getProgressiveLockSeconds($newLevel);
                $lockUntil   = time() + $lockSeconds;

                $upd = $pdo->prepare("UPDATE users SET failed_attempts = 0, lock_level = ?, lock_until = ? WHERE id = ?");
                $upd->execute([$newLevel, $lockUntil, $dbUser['id']]);

                $_SESSION['session_lock_level']      = $newLevel;
                $_SESSION['login_lock_until']        = $lockUntil;
                $_SESSION['session_failed_attempts'] = 0;
                $lockRemaining = $lockSeconds;

                sendSecurityLockoutAlert($dbUser['student_id'], $lockSeconds, $newLevel);
                $mins = round($lockSeconds / 60);
                $errorMsg = "3 incorrect password attempts! ERP is locked for {$mins} minute(s) and a security alert has been sent to tanveerkhandoker11@gmail.com.";
            } else {
                $upd = $pdo->prepare("UPDATE users SET failed_attempts = ? WHERE id = ?");
                $upd->execute([$newAttempts, $dbUser['id']]);
                $remainingTries = 3 - $newAttempts;
                $errorMsg = "Incorrect password. Please try again. ({$remainingTries} attempt(s) left)";
            }
        } else {
            // Password verified! Reset all failure & progressive lockout counters
            $resetStmt = $pdo->prepare("UPDATE users SET failed_attempts = 0, lock_level = 0, lock_until = 0 WHERE id = ?");
            $resetStmt->execute([$dbUser['id']]);
            unset($_SESSION['session_failed_attempts'], $_SESSION['session_lock_level'], $_SESSION['login_lock_until']);

            $role = strtolower(trim($dbUser['role']));
            if ($role === 'faculty') {
                $role = 'teacher';
            }

            $_SESSION['user_id']    = $dbUser['id'];
            $_SESSION['user_name']  = strtoupper($dbUser['full_name']);
            $_SESSION['full_name']  = strtoupper($dbUser['full_name']);
            $_SESSION['user_email'] = $dbUser['email'];
            $_SESSION['user_phone'] = $dbUser['phone'] ?? '';
            $_SESSION['student_id'] = $dbUser['student_id'];
            $_SESSION['teacher_id'] = $dbUser['student_id'];
            $_SESSION['admin_id']   = $dbUser['student_id'];
            $_SESSION['user_role']  = $role;
            $_SESSION['role']       = $role;

            if ($role === 'admin') {
                if (file_exists('admin_panel.php')) {
                    header('Location: admin_panel.php');
                } else {
                    header('Location: teacher_panel.php');
                }
            } elseif ($role === 'teacher') {
                header('Location: teacher_panel.php');
            } else {
                header('Location: student_panel.php');
            }
            exit;
        }
    }
}

function formatMMSS(int $seconds): string {
    $m = intdiv($seconds, 60);
    $s = $seconds % 60;
    return sprintf('%02d:%02d', $m, $s);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MY EU | Sign In — EduFlow University</title>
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

        .login-card {
            width: 100%;
            max-width: 450px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 36px 34px 32px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.07), 0 1px 3px rgba(15, 23, 42, 0.04);
            text-align: center;
        }

        .eu-logo-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 14px;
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
            text-transform: uppercase;
        }
        .eu-sub-hint {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 13px;
            font-weight: 700;
            color: var(--eu-blue);
            margin-top: 14px;
            margin-bottom: 22px;
        }
        .info-badge {
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: var(--eu-blue);
            color: #ffffff;
            font-size: 10.5px;
            font-style: italic;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .alert-error {
            background: #fee2e2;
            border: 1px solid #fca5a5;
            color: #991b1b;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 16px;
            text-align: center;
            line-height: 1.45;
        }
        .phone-lock-display {
            display: block;
            margin-top: 8px;
            font-size: 22px;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            letter-spacing: 1px;
            color: #7f1d1d;
        }

        .floating-group {
            position: relative;
            margin-bottom: 16px;
            text-align: left;
        }
        .floating-input {
            width: 100%;
            height: 54px;
            padding: 20px 42px 6px 14px;
            font-size: 15px;
            color: #0f172a;
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .floating-input:disabled {
            background: #f8fafc;
            color: #94a3b8;
            cursor: not-allowed;
        }
        .floating-input:focus {
            border-color: #60a5fa;
            box-shadow: 0 0 0 3.5px var(--eu-focus-ring);
        }
        .floating-label {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 14.5px;
            color: #64748b;
            pointer-events: none;
            transition: all 0.15s ease;
        }
        .floating-input:focus ~ .floating-label,
        .floating-input:not(:placeholder-shown) ~ .floating-label {
            top: 13px;
            font-size: 11.5px;
            font-weight: 600;
            color: #64748b;
        }

        .pwd-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #475569;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            padding: 4px;
        }

        .captcha-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 20px;
        }
        .captcha-box {
            height: 52px;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            padding-right: 22px;
            overflow: hidden;
            user-select: none;
        }
        .captcha-text {
            font-family: "Courier New", Courier, monospace;
            font-size: 19px;
            font-weight: 900;
            letter-spacing: 1.5px;
            color: #1e293b;
            transform: rotate(-3deg);
            z-index: 2;
        }
        .captcha-noise {
            position: absolute;
            inset: 0;
            pointer-events: none;
            opacity: 0.6;
        }
        .captcha-refresh {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            font-size: 15px;
            font-weight: 800;
            color: #334155;
            cursor: pointer;
            z-index: 3;
            padding: 4px;
            text-decoration: none;
        }
        .answer-input {
            width: 100%;
            height: 52px;
            padding: 0 14px;
            font-size: 15px;
            color: #0f172a;
            background: #ffffff;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .answer-input:disabled {
            background: #f8fafc;
            color: #94a3b8;
            cursor: not-allowed;
        }
        .answer-input:focus {
            border-color: #60a5fa;
            box-shadow: 0 0 0 3.5px var(--eu-focus-ring);
        }

        .btn-signin {
            width: 100%;
            height: 46px;
            background: var(--eu-blue);
            color: #ffffff;
            border: none;
            border-radius: 7px;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.5px;
            cursor: pointer;
            transition: background 0.15s;
        }
        .btn-signin:hover:not(:disabled) {
            background: var(--eu-blue-dark);
        }
        .btn-signin:disabled {
            background: #94a3b8;
            cursor: not-allowed;
        }

        .login-links {
            margin-top: 20px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 13.5px;
            color: #334155;
        }
        .login-links a {
            color: var(--eu-blue);
            font-weight: 700;
            text-decoration: none;
        }
        .login-links a:hover {
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .login-card { padding: 28px 20px 26px; }
            .eu-uni-title { font-size: 21px; letter-spacing: 0.5px; }
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="eu-logo-wrap">
        <img src="assets/images/logo.png" alt="EduFlow University Shield" class="eu-logo-img" onerror="this.style.display='none'; document.getElementById('fallbackShield').style.display='block';">
        <svg id="fallbackShield" style="display:none; width:110px; height:122px; margin-bottom:14px;" viewBox="0 0 100 112" fill="none">
            <path d="M8 6H92V56C92 82 50 104 50 104C50 104 8 82 8 56V6Z" fill="#ffffff" stroke="#1644a3" stroke-width="5"/>
            <rect x="14" y="12" width="34" height="36" fill="#1644a3"/>
            <rect x="52" y="12" width="34" height="36" fill="#1644a3"/>
            <path d="M14 52H48V86C30 76 14 64 14 52Z" fill="#1644a3"/>
            <path d="M52 52H86C86 64 70 76 52 86V52Z" fill="#1644a3"/>
            <path d="M21 24C25 22 29 24 31 26C33 24 37 22 41 24V37C37 35 33 37 31 39C29 37 25 35 21 37V24Z" fill="#ffffff"/>
            <circle cx="69" cy="30" r="7" stroke="#ffffff" stroke-width="2.5"/>
            <circle cx="69" cy="64" r="6" stroke="#ffffff" stroke-width="2.5"/>
            <path d="M23 64H39" stroke="#ffffff" stroke-width="3" stroke-linecap="round"/>
        </svg>
        <div class="eu-uni-title">EDUFLOW UNIVERSITY</div>
    </div>

    <div class="eu-sub-hint">
        <span class="info-badge">i</span>
        <span>Sign in with your organizational ID number</span>
    </div>

    <?php if ($errorMsg || $lockRemaining > 0): ?>
        <div class="alert-error" id="alertBox">
            <div id="alertText"><?php echo htmlspecialchars($errorMsg ?: "ERP is disabled due to too many wrong attempts."); ?></div>
            <?php if ($lockRemaining > 0): ?>
                <span class="phone-lock-display">Try again in <span id="countdownClock"><?php echo formatMMSS($lockRemaining); ?></span></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form method="POST" autocomplete="on" id="loginForm">
        <div class="floating-group">
            <input type="text" name="id_number" id="idInput" class="floating-input" placeholder=" " autocomplete="username" value="<?php echo htmlspecialchars($_POST['id_number'] ?? ''); ?>" <?php echo ($lockRemaining > 0) ? 'disabled' : ''; ?> required>
            <label for="idInput" class="floating-label">ID Number</label>
        </div>

        <div class="floating-group">
            <input type="password" name="password" id="pwdInput" class="floating-input" placeholder=" " autocomplete="current-password" <?php echo ($lockRemaining > 0) ? 'disabled' : ''; ?> required>
            <label for="pwdInput" class="floating-label">Password</label>
            <button type="button" class="pwd-toggle" onclick="togglePassword()" aria-label="Show or Hide Password">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                    <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                    <line x1="1" y1="1" x2="23" y2="23"/>
                </svg>
            </button>
        </div>

        <div class="captcha-row">
            <div class="captcha-box">
                <svg class="captcha-noise" viewBox="0 0 180 50">
                    <path d="M5 35 Q 60 10, 175 28" stroke="#94a3b8" stroke-width="1.5" fill="none"/>
                    <path d="M10 15 Q 95 45, 170 18" stroke="#cbd5e1" stroke-width="1.5" fill="none"/>
                    <circle cx="32" cy="14" r="2" fill="#86efac"/>
                    <circle cx="138" cy="36" r="2.5" fill="#93c5fd"/>
                    <circle cx="88" cy="12" r="2" fill="#fca5a5"/>
                </svg>
                <span class="captcha-text"><?php echo htmlspecialchars($_SESSION['captcha_q']); ?></span>
                <a href="login.php?refresh_captcha=1" class="captcha-refresh" title="Refresh CAPTCHA">↻</a>
            </div>
            <input type="text" name="captcha_ans" id="captchaInput" class="answer-input" placeholder="Answer" autocomplete="off" <?php echo ($lockRemaining > 0) ? 'disabled' : ''; ?> required>
        </div>

        <button type="submit" class="btn-signin" id="submitBtn" <?php echo ($lockRemaining > 0) ? 'disabled' : ''; ?>>
            <?php echo ($lockRemaining > 0) ? 'TRY AGAIN IN ' . formatMMSS($lockRemaining) : 'SIGN IN'; ?>
        </button>
    </form>

    <div class="login-links">
        <div>Forgot your password? <a href="forgot_password.php">Click Here</a></div>
        <div>New Student or Faculty? <a href="register.php">Create an Account</a></div>
        <div>Visit EduFlow University <a href="index.php">Official Website</a></div>
    </div>
</div>

<script>
function togglePassword() {
    const input = document.getElementById('pwdInput');
    if (!input.disabled) {
        input.type = (input.type === 'password') ? 'text' : 'password';
    }
}

function formatMMSS(sec) {
    const m = Math.floor(sec / 60);
    const s = sec % 60;
    return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
}

// Smartphone-style progressive countdown timer
let remaining = <?php echo (int)$lockRemaining; ?>;
if (remaining > 0) {
    const btn      = document.getElementById('submitBtn');
    const clock    = document.getElementById('countdownClock');
    const idIn     = document.getElementById('idInput');
    const pwdIn    = document.getElementById('pwdInput');
    const capIn    = document.getElementById('captchaInput');
    const alertTxt = document.getElementById('alertText');

    const timer = setInterval(() => {
        remaining--;
        if (remaining <= 0) {
            clearInterval(timer);
            btn.disabled   = false;
            idIn.disabled  = false;
            pwdIn.disabled = false;
            capIn.disabled = false;
            btn.textContent = 'SIGN IN';
            if (clock) clock.parentElement.textContent = 'You can try signing in again now.';
            if (alertTxt) alertTxt.textContent = 'Lockout timer finished.';
        } else {
            const formatted = formatMMSS(remaining);
            btn.textContent = `TRY AGAIN IN ${formatted}`;
            if (clock) clock.textContent = formatted;
        }
    }, 1000);
}
</script>

</body>
</html>