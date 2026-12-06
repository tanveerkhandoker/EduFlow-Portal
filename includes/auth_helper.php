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
 * Send OTP using config/smtp_mail.php -> sendSmtpOtp()
 * Handles boolean, array (['status' => true]), and string return formats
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
 * Smartphone-style progressive lockout duration in seconds:
 * 60s (1 min) -> 300s (5 min) -> 900s (15 min) -> 3600s (60 min)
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
 * Send security alert to Tanveer's Gmail on >3 failed login attempts
 */
function sendSecurityLockoutAlert(string $attemptedId, int $lockSeconds, int $lockLevel): void {
    $adminGmail = 'tanveerkhandoker11@gmail.com';
    $minutes    = round($lockSeconds / 60);
    if (function_exists('sendSmtpOtp')) {
        @sendSmtpOtp(
            $adminGmail,
            'Tanveer Khandoker (Security Alert)',
            "ALERT: ID {$attemptedId} locked for {$minutes} min (Stage {$lockLevel})"
        );
    }
}