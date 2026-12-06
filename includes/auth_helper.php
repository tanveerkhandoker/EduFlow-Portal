<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (file_exists(__DIR__ . '/../config/db.php')) {
    require_once __DIR__ . '/../config/db.php';
}
if (file_exists(__DIR__ . '/../config/smtp_mail.php')) {
    require_once __DIR__ . '/../config/smtp_mail.php';
}

// Fallback SQLite connection matching root eduflow.sqlite
if (!isset($pdo) || !($pdo instanceof PDO)) {
    $pdo = new PDO('sqlite:' . __DIR__ . '/../eduflow.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
}

// Ensure users table exists
$pdo->exec("CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_code TEXT,
    student_id TEXT,
    full_name TEXT,
    email TEXT,
    phone TEXT DEFAULT '',
    age INTEGER DEFAULT NULL,
    occupation TEXT DEFAULT '',
    password TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'student',
    failed_attempts INTEGER NOT NULL DEFAULT 0,
    lock_level INTEGER NOT NULL DEFAULT 0,
    lock_until INTEGER NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// Ensure student_payments table exists for invoice & admin approval workflow
$pdo->exec("CREATE TABLE IF NOT EXISTS student_payments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    student_id TEXT NOT NULL,
    student_name TEXT NOT NULL,
    invoice_no TEXT NOT NULL,
    purpose TEXT NOT NULL DEFAULT 'Tuition / Semester Fee',
    gateway TEXT NOT NULL DEFAULT 'Online / Invoice',
    amount REAL NOT NULL DEFAULT 0,
    status TEXT NOT NULL DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    approved_at DATETIME DEFAULT NULL
)");

function getUsersTableColumns(PDO $pdo): array {
    $cols = [];
    $stmt = $pdo->query("PRAGMA table_info(users)");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $colInfo) {
        $cols[strtolower($colInfo['name'])] = $colInfo;
    }
    return $cols;
}

$existingCols = getUsersTableColumns($pdo);

$requiredColumns = [
    'user_code'       => "TEXT DEFAULT ''",
    'student_id'      => 'TEXT',
    'full_name'       => 'TEXT',
    'email'           => 'TEXT',
    'phone'           => "TEXT DEFAULT ''",
    'age'             => 'INTEGER DEFAULT NULL',
    'occupation'      => "TEXT DEFAULT ''",
    'password'        => "TEXT DEFAULT ''",
    'role'            => "TEXT DEFAULT 'student'",
    'failed_attempts' => 'INTEGER NOT NULL DEFAULT 0',
    'lock_level'      => 'INTEGER NOT NULL DEFAULT 0',
    'lock_until'      => 'INTEGER NOT NULL DEFAULT 0'
];

foreach ($requiredColumns as $colName => $colDef) {
    if (!isset($existingCols[$colName])) {
        try {
            $pdo->exec("ALTER TABLE users ADD COLUMN {$colName} {$colDef}");
        } catch (Exception $e) {}
    }
}

$existingCols = getUsersTableColumns($pdo);

if (isset($existingCols['user_code'])) {
    try {
        $pdo->exec("UPDATE users SET student_id = user_code WHERE (student_id IS NULL OR student_id = '') AND user_code IS NOT NULL AND user_code != ''");
        $pdo->exec("UPDATE users SET user_code = student_id WHERE (user_code IS NULL OR user_code = '') AND student_id IS NOT NULL AND student_id != ''");
    } catch (Exception $e) {}
}
if (isset($existingCols['username'])) {
    try {
        $pdo->exec("UPDATE users SET student_id = username WHERE (student_id IS NULL OR student_id = '') AND username IS NOT NULL");
    } catch (Exception $e) {}
}
if (isset($existingCols['name'])) {
    try {
        $pdo->exec("UPDATE users SET full_name = name WHERE (full_name IS NULL OR full_name = '') AND name IS NOT NULL");
    } catch (Exception $e) {}
}

function insertUserSafely(PDO $pdo, array $data): int {
    $colsMeta = getUsersTableColumns($pdo);
    $idVal    = $data['student_id'] ?? $data['user_code'] ?? '';
    $nameVal  = $data['full_name'] ?? '';

    $row = [
        'user_code'       => $idVal,
        'student_id'      => $idVal,
        'full_name'       => $nameVal,
        'email'           => $data['email'] ?? '',
        'phone'           => $data['phone'] ?? '',
        'age'             => $data['age'] ?? null,
        'occupation'      => $data['occupation'] ?? '',
        'password'        => $data['password'] ?? '',
        'role'            => $data['role'] ?? 'student',
        'failed_attempts' => 0,
        'lock_level'      => 0,
        'lock_until'      => 0
    ];

    if (isset($colsMeta['username'])) {
        $row['username'] = $idVal;
    }
    if (isset($colsMeta['name'])) {
        $row['name'] = $nameVal;
    }

    foreach ($colsMeta as $colName => $info) {
        if ($colName === 'id') {
            continue;
        }
        if (!array_key_exists($colName, $row) && (int)$info['notnull'] === 1 && $info['dflt_value'] === null) {
            $type = strtoupper((string)$info['type']);
            $row[$colName] = (strpos($type, 'INT') !== false || strpos($type, 'REAL') !== false) ? 0 : '';
        }
    }

    $finalRow = [];
    foreach ($row as $k => $v) {
        if (isset($colsMeta[$k])) {
            $finalRow[$k] = $v;
        }
    }

    $colNames     = array_keys($finalRow);
    $placeholders = implode(', ', array_fill(0, count($colNames), '?'));
    $colList      = implode(', ', $colNames);

    $stmt = $pdo->prepare("INSERT INTO users ({$colList}) VALUES ({$placeholders})");
    $stmt->execute(array_values($finalRow));

    return (int)$pdo->lastInsertId();
}

// Seed exclusive Admin account (9901 / 1234) if not present
$adminCheck = $pdo->prepare("SELECT id FROM users WHERE UPPER(student_id) = ? OR UPPER(user_code) = ? LIMIT 1");
$adminCheck->execute(['9901', '9901']);
if (!$adminCheck->fetch()) {
    insertUserSafely($pdo, [
        'user_code'  => '9901',
        'student_id' => '9901',
        'full_name'  => 'Tanveer Khandoker',
        'email'      => 'tanveerkhandoker11@gmail.com',
        'phone'      => '01700000000',
        'age'        => 22,
        'occupation' => 'Student',
        'password'   => password_hash('1234', PASSWORD_DEFAULT),
        'role'       => 'admin'
    ]);
}

/**
 * Generate 2-letter initials from any full name (e.g., "Sadia Islam" -> "SI")
 */
function getUserInitials(string $fullName): string {
    $clean = trim(preg_replace('/^(MD\.?|MRS\.?|MR\.?|MS\.?|DR\.?)\s+/i', '', trim($fullName)));
    if ($clean === '') {
        return 'EU';
    }
    $parts = preg_split('/\s+/', $clean);
    if (count($parts) >= 2) {
        return strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1));
    }
    return strtoupper(substr($parts[0], 0, 2));
}

/**
 * Record a pending student payment or invoice download
 */
function recordStudentPayment(PDO $pdo, string $studentId, string $studentName, string $invoiceNo, string $purpose, float $amount, string $gateway = 'Online / Invoice'): void {
    if ($studentId === '' || $amount <= 0) {
        return;
    }
    $chk = $pdo->prepare("SELECT id FROM student_payments WHERE invoice_no = ? AND UPPER(student_id) = UPPER(?) LIMIT 1");
    $chk->execute([$invoiceNo, $studentId]);
    if (!$chk->fetch()) {
        $ins = $pdo->prepare("INSERT INTO student_payments (student_id, student_name, invoice_no, purpose, gateway, amount, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
        $ins->execute([$studentId, $studentName, $invoiceNo, $purpose, $gateway, $amount]);
    }
}

/**
 * Fetch student's pending adjustments and admin-approved paid totals
 */
function getStudentBillingSummary(PDO $pdo, string $studentId): array {
    $pendingStmt = $pdo->prepare("SELECT * FROM student_payments WHERE UPPER(student_id) = UPPER(?) AND status = 'pending' ORDER BY id DESC");
    $pendingStmt->execute([$studentId]);
    $pendingRows = $pendingStmt->fetchAll(PDO::FETCH_ASSOC);

    $paidStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) AS total_paid FROM student_payments WHERE UPPER(student_id) = UPPER(?) AND status = 'approved'");
    $paidStmt->execute([$studentId]);
    $totalPaid = (float)($paidStmt->fetch(PDO::FETCH_ASSOC)['total_paid'] ?? 0);

    $approvedStmt = $pdo->prepare("SELECT * FROM student_payments WHERE UPPER(student_id) = UPPER(?) AND status = 'approved' ORDER BY id DESC");
    $approvedStmt->execute([$studentId]);
    $approvedRows = $approvedStmt->fetchAll(PDO::FETCH_ASSOC);

    return [
        'pending'    => $pendingRows,
        'total_paid' => $totalPaid,
        'approved'   => $approvedRows
    ];
}

/**
 * Send OTP using config/smtp_mail.php -> sendSmtpOtp()
 */
function sendOtpVerificationEmail(string $toEmail, string $recipientName, string $otp, string $purpose, string &$errorOut = ''): bool {
    if (!function_exists('sendSmtpOtp')) {
        $errorOut = 'config/smtp_mail.php was not found on the server.';
        return false;
    }

    $result = sendSmtpOtp($toEmail, $recipientName ?: 'Member', $otp);

    if ($result === true) {
        return true;
    }

    if (is_array($result)) {
        $status = $result['status'] ?? $result['success'] ?? $result['ok'] ?? null;
        if ($status === true || $status === 1 || $status === 'success' || $status === 'ok') {
            return true;
        }
        $msg = (string)($result['message'] ?? $result['error'] ?? '');
        if ($msg !== '' && stripos($msg, 'has been sent') !== false) {
            return true;
        }
        $errorOut = $msg !== '' ? $msg : 'SMTP email delivery failed.';
        return false;
    }

    if (is_string($result) && $result !== '') {
        if (stripos($result, 'has been sent') !== false || stripos($result, 'success') !== false) {
            return true;
        }
        $errorOut = $result;
        return false;
    }

    $errorOut = 'Unable to send OTP via SMTP.';
    return false;
}

/**
 * Smartphone-style progressive lockout duration in seconds
 */
function getProgressiveLockSeconds(int $lockLevel): int {
    $sequence = [
        1 => 60,
        2 => 300,
        3 => 900,
        4 => 3600
    ];
    return $sequence[$lockLevel] ?? 3600;
}

/**
 * Mask email for public error notice (e.g. ta***@gmail.com)
 */
function maskEmailAddress(string $email): string {
    if (!strpos($email, '@')) {
        return $email;
    }
    [$local, $domain] = explode('@', $email, 2);
    $prefix = substr($local, 0, min(2, strlen($local)));
    return $prefix . '***@' . $domain;
}

/**
 * Send security alert email directly to the user's registered Gmail
 */
function sendSecurityLockoutAlert(string $recipientEmail, string $recipientName, string $accountId, int $lockSeconds, int $lockLevel): bool {
    if ($recipientEmail === '' || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $minutes  = round($lockSeconds / 60);
    $ipAddr   = $_SERVER['REMOTE_ADDR'] ?? 'Unknown IP';
    $browser  = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Web Browser', 0, 90);
    $timeStr  = date('M d, Y \a\t h:i A');
    $safeName = htmlspecialchars($recipientName ?: 'EduFlow Member');
    $safeId   = htmlspecialchars($accountId);

    $smtpUser = '';
    $smtpPass = '';
    $smtpFile = __DIR__ . '/../config/smtp_mail.php';
    if (file_exists($smtpFile)) {
        $raw = file_get_contents($smtpFile);
        if (preg_match('/\$smtpUser\s*=\s*["\']([^"\']+)["\']/', $raw, $mUser)) {
            $smtpUser = trim($mUser[1]);
        }
        if (preg_match('/\$smtpPass\s*=\s*["\']([^"\']+)["\']/', $raw, $mPass)) {
            $smtpPass = str_replace(' ', '', trim($mPass[1]));
        }
    }

    $subject = "Security Alert: Someone is trying to log in to your EduFlow account";

    if ($smtpUser !== '' && $smtpPass !== '') {
        $context = stream_context_create([
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true
            ]
        ]);

        $socket = @stream_socket_client("tcp://smtp.gmail.com:587", $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
        if ($socket) {
            $readResp = function ($sock): string {
                $resp = '';
                while ($line = fgets($sock, 515)) {
                    $resp .= $line;
                    if (isset($line[3]) && $line[3] === ' ') {
                        break;
                    }
                }
                return $resp;
            };

            $cmd = function ($sock, string $line, string $code) use ($readResp): bool {
                fwrite($sock, $line . "\r\n");
                return strpos($readResp($sock), $code) === 0;
            };

            $readResp($socket);
            if (
                $cmd($socket, "EHLO eduflow.edu.bd", "250") &&
                $cmd($socket, "STARTTLS", "220") &&
                @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) &&
                $cmd($socket, "EHLO eduflow.edu.bd", "250") &&
                $cmd($socket, "AUTH LOGIN", "334") &&
                $cmd($socket, base64_encode($smtpUser), "334") &&
                $cmd($socket, base64_encode($smtpPass), "235") &&
                $cmd($socket, "MAIL FROM:<{$smtpUser}>", "250") &&
                $cmd($socket, "RCPT TO:<{$recipientEmail}>", "250") &&
                $cmd($socket, "DATA", "354")
            ) {
                $htmlBody = "
                <div style='font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;max-width:500px;margin:0 auto;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;background:#ffffff;'>
                    <div style='background:#1644a3;color:#ffffff;padding:18px 24px;'>
                        <h2 style='margin:0;font-size:18px;letter-spacing:0.4px;'>EDUFLOW UNIVERSITY — SECURITY ALERT</h2>
                    </div>
                    <div style='padding:24px;color:#1e293b;'>
                        <h3 style='margin:0 0 12px;font-size:17px;color:#0f172a;'>Someone is trying to log in to your account. Was this you?</h3>
                        <p style='margin:0 0 14px;font-size:14px;line-height:1.55;color:#334155;'>
                            Hi <strong>{$safeName}</strong>,<br>
                            We noticed <strong>3 consecutive incorrect password attempts</strong> on your MY EU ERP account (<strong>ID: {$safeId}</strong>). To protect your account, sign-in has been temporarily locked for <strong>{$minutes} minute(s)</strong>.
                        </p>
                        <div style='background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;padding:14px 16px;margin:16px 0;font-size:13px;color:#334155;line-height:1.65;'>
                            <div><strong>Account ID:</strong> {$safeId}</div>
                            <div><strong>Time:</strong> {$timeStr}</div>
                            <div><strong>IP Address:</strong> " . htmlspecialchars($ipAddr) . "</div>
                            <div><strong>Device / Browser:</strong> " . htmlspecialchars($browser) . "</div>
                            <div><strong>Lockout Duration:</strong> {$minutes} minute(s) (Stage {$lockLevel})</div>
                        </div>
                    </div>
                </div>";

                $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
                $headers  = "From: EduFlow University Security <{$smtpUser}>\r\n";
                $headers .= "To: <{$recipientEmail}>\r\n";
                $headers .= "Subject: {$encodedSubject}\r\n";
                $headers .= "MIME-Version: 1.0\r\n";
                $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
                $headers .= "Date: " . date('r') . "\r\n";

                $sent = $cmd($socket, $headers . "\r\n" . $htmlBody . "\r\n.", "250");
                fwrite($socket, "QUIT\r\n");
                fclose($socket);
                if ($sent) {
                    return true;
                }
            } else {
                fclose($socket);
            }
        }
    }

    if (function_exists('sendSmtpOtp')) {
        @sendSmtpOtp(
            $recipientEmail,
            $recipientName ?: 'EduFlow Member',
            "SECURITY ALERT: Someone tried 3 wrong passwords on ID {$accountId}. Was this you? Locked for {$minutes} min."
        );
        return true;
    }

    return false;
}