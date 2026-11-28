<?php
session_start();

$records = isset($_SESSION['records']) ? $_SESSION['records'] : [];
$query = isset($_POST['query']) ? strtolower(trim($_POST['query'])) : '';

$found = false;
foreach ($records as $row) {
    if ($query === '' || strpos(strtolower($row['name']), $query) !== false || strpos(strtolower($row['id']), $query) !== false) {
        echo "<tr>
                <td><b>" . htmlspecialchars($row['id']) . "</b></td>
                <td>" . htmlspecialchars($row['name']) . "</td>
                <td>" . htmlspecialchars($row['course']) . "</td>
              </tr>";
        $found = true;
    }
}

if (!$found) {
    echo "<tr><td colspan='3' style='text-align:center; color:#64748b;'>No matching student found.</td></tr>";
}
?>