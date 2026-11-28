<?php
// Base Class demonstrating Encapsulation & Constructor/Destructor
class Person {
    protected $name;
    public static $logs = [];

    public function __construct($name) {
        $this->name = $name;
        self::$logs[] = "[Constructor] Initialized Person object for: <b>{$this->name}</b>";
    }

    public function getRoleSummary() {
        return "General University Member: {$this->name}";
    }

    public function __destruct() {
        self::$logs[] = "[Destructor] Cleaned up memory for: <b>{$this->name}</b>";
    }
}

// Child Class demonstrating Inheritance, Method Overriding, Static Variables & Static Methods
class Student extends Person {
    private $studentId;
    private $course;
    public static $totalStudents = 0; // Static Variable

    public function __construct($name, $studentId, $course) {
        parent::__construct($name); // Call parent constructor
        $this->studentId = $studentId;
        $this->course = $course;
        self::$totalStudents++; // Increment static counter
    }

    // Overriding parent method (Polymorphism)
    public function getRoleSummary() {
        return "Student <b>{$this->name}</b> (ID: {$this->studentId}) — Enrolled in <b>{$this->course}</b>";
    }

    public function toArray() {
        return [
            'name' => $this->name,
            'id' => $this->studentId,
            'course' => $this->course
        ];
    }

    // Static Method
    public static function getPortalBanner() {
        return "EduFlow Academic Engine v1.0 | Active Objects Processed: " . self::$totalStudents;
    }
}
?>