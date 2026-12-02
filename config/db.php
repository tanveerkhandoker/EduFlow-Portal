<?php
$dbFile = __DIR__ . '/../eduflow.sqlite';
$isNewDb = !file_exists($dbFile);

try {
    $pdo = new PDO("sqlite:" . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);$pdo->exec("PRAGMA foreign_keys = ON;");

    if ($isNewDb) {$pdo->exec("
            CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_code TEXT NOT NULL UNIQUE,
                full_name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                role TEXT NOT NULL,
                otp_code TEXT DEFAULT NULL,
                is_verified INTEGER DEFAULT 0
            );

            CREATE TABLE courses (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                course_code TEXT NOT NULL UNIQUE,
                course_title TEXT NOT NULL,
                department TEXT NOT NULL,
                credits INTEGER NOT NULL,
                instructor_name TEXT NOT NULL
            );

            CREATE TABLE materials (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                course_id INTEGER NOT NULL,
                title TEXT NOT NULL,
                description TEXT NOT NULL,
                uploaded_by TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
            );

            CREATE TABLE enrollments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                student_id INTEGER NOT NULL,
                course_id INTEGER NOT NULL,
                fee_amount INTEGER DEFAULT 0,
                payment_method TEXT DEFAULT 'bKash',
                transaction_id TEXT DEFAULT '',
                payment_status TEXT DEFAULT 'Paid',
                enrolled_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE(student_id, course_id),
                FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
            );

            INSERT INTO users (user_code, full_name, email, password, role, is_verified) VALUES
            ('admin', 'System Administrator', 'admin@uttara.ac.bd', '1234', 'admin', 1),
            ('T-101', 'Md. Harun-Ar-Rashid', 'harashid@uttara.ac.bd', '1234', 'teacher', 1),
            ('2243081129', 'Tanveer Khandoker', 'tanveer@uttara.ac.bd', '1234', 'student', 1);

            INSERT INTO courses (course_code, course_title, department, credits, instructor_name) VALUES
            ('CSEC-422', 'Web Programming', 'CSE', 3, 'Md. Harun-Ar-Rashid'),
            ('CSE-311', 'Database Management Systems', 'CSE', 3, 'Dr. Sarah Rahman'),
            ('CSE-405', 'Artificial Intelligence', 'CSE', 3, 'Prof. Kamal Uddin');

            INSERT INTO materials (course_id, title, description, uploaded_by) VALUES
            (1, 'Lecture 01: PHP OOP & Sessions', 'Complete slides and code examples for Constructors, Destructors, and Session handling.', 'Md. Harun-Ar-Rashid'),
            (1, 'Lab Sheet: SMTP Mail & AJAX', 'Configuring SMTP TLS sockets in PHP for OTP verification.', 'Md. Harun-Ar-Rashid');
        ");
    } else {
        // Auto-add payment columns to existing eduflow.sqlite if missing
        $cols =$pdo->query("PRAGMA table_info(enrollments)")->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!in_array('fee_amount', $cols)) {$pdo->exec("ALTER TABLE enrollments ADD COLUMN fee_amount INTEGER DEFAULT 9000;");
            $pdo->exec("ALTER TABLE enrollments ADD COLUMN payment_method TEXT DEFAULT 'bKash';");
            $pdo->exec("ALTER TABLE enrollments ADD COLUMN transaction_id TEXT DEFAULT 'TXN-INIT01';");
            $pdo->exec("ALTER TABLE enrollments ADD COLUMN payment_status TEXT DEFAULT 'Paid';");
        }
    }
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>