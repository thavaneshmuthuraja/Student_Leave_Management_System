<?php
require 'vendor/autoload.php'; // Load PhpSpreadsheet

use PhpOffice\PhpSpreadsheet\IOFactory;

$conn = new mysqli("localhost", "root", "", "admin");

if (isset($_POST['upload'])) {
    $file = $_FILES['excel_file']['tmp_name'];
    $spreadsheet = IOFactory::load($file);
    $sheet = $spreadsheet->getActiveSheet()->toArray();

    $type = $_POST['type'];
    $inserted = 0;

    foreach ($sheet as $index => $row) {
        if ($index == 0) continue; // Skip header row

        if ($type === 'student') {
            [$name, $email, $department, $batch_year, $section] = $row;

            $stmt = $conn->prepare("INSERT INTO users (name, email, department, role, status) VALUES (?, ?, ?, 'student', 1)");
            $stmt->bind_param("sss", $name, $email, $department);
            $stmt->execute();
            $user_id = $stmt->insert_id;

            $stmt2 = $conn->prepare("INSERT INTO students (user_id, batch_year, section) VALUES (?, ?, ?)");
            $stmt2->bind_param("iis", $user_id, $batch_year, $section);
            $stmt2->execute();

        } elseif ($type === 'faculty') {
            [$name, $email, $department, $role] = $row;

            $stmt = $conn->prepare("INSERT INTO users (name, email, department, role, status) VALUES (?, ?, ?, ?, 1)");
            $stmt->bind_param("ssss", $name, $email, $department, $role);
            $stmt->execute();
        }

        $inserted++;
    }

    echo "<p style='color:green; font-weight:bold;'>$inserted $type records inserted successfully.</p>";
    echo "<a href='admin_mapping.php'>← Go back</a>";
} else {
    echo "Invalid request.";
}
