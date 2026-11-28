<?php
session_start();

$records = isset($_SESSION['records']) ? $_SESSION['records'] : [
    ['name' => 'Tanveer Khandoker', 'id' => '2243081129', 'course' => 'Web Programming']
];

$format = isset($_GET['format']) ? strtolower($_GET['format']) : 'json';

if ($format === 'xml') {
    header("Content-Type: application/xml; charset=UTF-8");
    $xml = new SimpleXMLElement('<EduFlowStudents/>');
    foreach ($records as $rec) {
        $studentNode = $xml->addChild('student');
        $studentNode->addChild('id', htmlspecialchars($rec['id']));
        $studentNode->addChild('name', htmlspecialchars($rec['name']));
        $studentNode->addChild('course', htmlspecialchars($rec['course']));
    }
    echo $xml->asXML();
} else {
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode([
        'status' => 'success',
        'total_students' => count($records),
        'data' => array_values($records)
    ], JSON_PRETTY_PRINT);
}
?>