<?php
require 'vendor/autoload.php'; // PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\IOFactory;

$conn = new mysqli("localhost", "root", "", "admin");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['excel_file'])) {
    $type = $_POST['type'];
    $file = $_FILES['excel_file']['tmp_name'];

    $spreadsheet = IOFactory::load($file);
    $data = $spreadsheet->getActiveSheet()->toArray();

    if ($type === 'student') {
        $stmt = $conn->prepare("INSERT INTO students (roll_number, full_name, email, password, department, batch, section, phone_number, parent_phone_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    } else {
        $stmt = $conn->prepare("INSERT INTO teachers (full_name, email, password, department, designation, phone_number, is_hod) VALUES (?, ?, ?, ?, ?, ?, ?)");
    }

    for ($i = 1; $i < count($data); $i++) {
        $row = $data[$i];
        if ($type === 'student') {
            [$roll, $name, $email, $pass, $dept, $batch, $section, $phone, $pphone] = $row;
            $stmt->bind_param("sssssssss", $roll, $name, $email, $pass, $dept, $batch, $section, $phone, $pphone);
        } else {
            [$name, $email, $pass, $dept, $desig, $phone, $is_hod] = $row;
            $stmt->bind_param("ssssssi", $name, $email, $pass, $dept, $desig, $phone, $is_hod);
        }
        $stmt->execute();
    }
    $message = ucfirst($type) . " data imported successfully!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Excel Import</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container py-5">
    <div class="card shadow-lg p-4">
      <h2 class="mb-4 text-center text-primary">Excel Import to Database</h2>

      <?php if ($message): ?>
        <div class="alert alert-success"><?= $message ?></div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
          <label for="type" class="form-label">Select Table</label>
          <select name="type" id="type" class="form-select" required>
            <option value="" disabled selected>Select one</option>
            <option value="student">Student</option>
            <option value="teacher">Teacher</option>
          </select>
        </div>

        <div class="mb-3">
          <label for="excel_file" class="form-label">Upload Excel File</label>
          <input type="file" name="excel_file" id="excel_file" class="form-control" accept=".xlsx,.xls" required>
        </div>

        <button type="submit" class="btn btn-primary w-100">Import</button>
      </form>
    </div>
  </div>
</body>
</html>
