<?php
// --- DATABASE CONNECTION ---
$servername = "127.0.0.1";
$username = "root"; // Your DB username
$password = ""; // Your DB password
$dbname = "admin";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Include PhpSpreadsheet (ensure you've installed it via Composer)
require 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;

// --- BACKEND LOGIC: HANDLE FORM SUBMISSIONS ---
$message = ''; // To display success or error messages
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // --- ACTION 1: MAP FACULTY ADVISOR ---
    if (isset($_POST['action']) && $_POST['action'] == 'map_advisor') {
        $advisor_id = $_POST['advisor_id'];
        $department = $_POST['department'];
        $batch_year = $_POST['batch_year'];
        $section = $_POST['section'];

        if (!empty($advisor_id) && !empty($department) && !empty($batch_year) && !empty($section)) {
            try {
                // Update the faculty_advisor_id for all matching students
                $stmt_student = $conn->prepare(
                    "UPDATE students 
                     SET faculty_advisor_id = ?
                     WHERE department = ? AND batch_year = ? AND section = ?"
                );
                $stmt_student->bind_param("isis", $advisor_id, $department, $batch_year, $section);
                $stmt_student->execute();
                $affected_rows = $stmt_student->affected_rows;
                $message = "Successfully mapped Advisor. Updated {$affected_rows} student records.";
            } catch (mysqli_sql_exception $exception) {
                $message = "Error: Failed to map advisor. " . $exception->getMessage();
            }
        } else {
            $message = "Error: All fields are required for mapping an advisor.";
        }
    }

    // --- ACTION 2: MAP HOD ---
    if (isset($_POST['action']) && $_POST['action'] == 'map_hod') {
        $hod_id = $_POST['hod_id'];
        $department = $_POST['department'];

        if (!empty($hod_id) && !empty($department)) {
            try {
                // Update the hod_id for all students in that department
                $stmt_student = $conn->prepare(
                    "UPDATE students 
                     SET hod_id = ?
                     WHERE department = ?"
                );
                $stmt_student->bind_param("is", $hod_id, $department);
                $stmt_student->execute();
                $affected_rows = $stmt_student->affected_rows;
                $message = "Successfully mapped HOD. Updated {$affected_rows} student records.";
            } catch (mysqli_sql_exception $exception) {
                $message = "Error: Failed to map HOD. " . $exception->getMessage();
            }
        } else {
            $message = "Error: Department and HOD selection are required.";
        }
    }

    // --- ACTION 3: UPLOAD FACULTY EXCEL ---
    if (isset($_POST['action']) && $_POST['action'] == 'upload_faculty_excel' && isset($_FILES['faculty_excel'])) {
        $file = $_FILES['faculty_excel'];
        if ($file['error'] === UPLOAD_ERR_OK) {
            try {
                $spreadsheet = IOFactory::load($file['tmp_name']);
                $worksheet = $spreadsheet->getActiveSheet();
                $rows = $worksheet->toArray();
                
                $successCount = 0;
                $errorCount = 0;
                
                // Skip header row (index 0)
                for ($i = 1; $i < count($rows); $i++) {
                    $row = $rows[$i];
                    // Validate row
                    if (count($row) < 3) {
                        $errorCount++;
                        continue;
                    }
                    
                    $name = $conn->real_escape_string(trim($row[0]));
                    $email = $conn->real_escape_string(trim($row[1]));
                    $department = $conn->real_escape_string(trim($row[2]));
                    $role = isset($row[3]) ? $conn->real_escape_string(trim($row[3])) : 'faculty';
                    
                    // Insert into teachers table
                    $sql = "INSERT INTO teachers (name, email, department, role) 
                            VALUES ('$name', '$email', '$department', '$role')
                            ON DUPLICATE KEY UPDATE 
                            name = VALUES(name),
                            department = VALUES(department),
                            role = VALUES(role)";
                    
                    if ($conn->query($sql)) {
                        $successCount++;
                    } else {
                        $errorCount++;
                    }
                }
                $message = "Faculty upload complete. Success: $successCount, Errors: $errorCount";
            } catch (Exception $e) {
                $message = "Error processing faculty Excel: " . $e->getMessage();
            }
        } else {
            $message = "Error uploading faculty Excel file";
        }
    }

    // --- ACTION 4: UPLOAD STUDENT EXCEL ---
    if (isset($_POST['action']) && $_POST['action'] == 'upload_student_excel' && isset($_FILES['student_excel'])) {
        $file = $_FILES['student_excel'];
        if ($file['error'] === UPLOAD_ERR_OK) {
            try {
                $spreadsheet = IOFactory::load($file['tmp_name']);
                $worksheet = $spreadsheet->getActiveSheet();
                $rows = $worksheet->toArray();
                
                $successCount = 0;
                $errorCount = 0;
                
                // Skip header row (index 0)
                for ($i = 1; $i < count($rows); $i++) {
                    $row = $rows[$i];
                    // Validate row
                    if (count($row) < 6) {
                        $errorCount++;
                        continue;
                    }
                    
                    $name = $conn->real_escape_string(trim($row[0]));
                    $email = $conn->real_escape_string(trim($row[1]));
                    $department = $conn->real_escape_string(trim($row[2]));
                    $batchYear = intval($row[3]);
                    $section = $conn->real_escape_string(trim($row[4]));
                    $rollNumber = $conn->real_escape_string(trim($row[5]));
                    
                    try {
                        // Insert into students table
                        $studentSql = "INSERT INTO students (name, email, department, batch_year, section, roll_number) 
                                      VALUES ('$name', '$email', '$department', $batchYear, '$section', '$rollNumber')
                                      ON DUPLICATE KEY UPDATE
                                      name = VALUES(name),
                                      email = VALUES(email),
                                      department = VALUES(department),
                                      batch_year = VALUES(batch_year),
                                      section = VALUES(section),
                                      roll_number = VALUES(roll_number)";
                        
                        if ($conn->query($studentSql)) {
                            $successCount++;
                        } else {
                            throw new Exception($conn->error);
                        }
                    } catch (Exception $e) {
                        $errorCount++;
                    }
                }
                $message = "Student upload complete. Success: $successCount, Errors: $errorCount";
            } catch (Exception $e) {
                $message = "Error processing student Excel: " . $e->getMessage();
            }
        } else {
            $message = "Error uploading student Excel file";
        }
    }
}

// --- FRONTEND DATA: FETCH USERS FOR DROPDOWNS ---
// Fetch all teachers for faculty advisor dropdown
$faculty_members = $conn->query("SELECT teacher_id, name, department FROM teachers WHERE role = 'faculty' ORDER BY name");

// Fetch all teachers for HOD dropdown
$hods = $conn->query("SELECT teacher_id, name, department FROM teachers WHERE role = 'hod' ORDER BY name");

// Define a list of departments (you can also fetch this from your database)
$departments = ['CSE', 'ECE', 'MECH', 'CIVIL', 'EEE']; 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - System Mapping</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background-color: #f4f7f9; color: #333; line-height: 1.6; }
        .container { max-width: 800px; margin: 40px auto; padding: 20px; background: #fff; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        h1, h2 { color: #2c3e50; border-bottom: 2px solid #e0e0e0; padding-bottom: 10px; margin-bottom: 20px; }
        .form-section { margin-bottom: 40px; }
        .upload-section { margin-bottom: 30px; padding: 20px; border: 1px solid #e0e0e0; border-radius: 8px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; }
        input[type="text"], input[type="number"], select, input[type="file"] { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { background-color: #3498db; color: white; padding: 12px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; transition: background-color 0.3s; }
        button:hover { background-color: #2980b9; }
        .message { padding: 15px; margin-bottom: 20px; border-radius: 4px; color: #fff; }
        .message.success { background-color: #27ae60; }
        .message.error { background-color: #c0392b; }
        .file-format { background-color: #f8f9fa; padding: 10px; border-radius: 4px; margin-top: 10px; font-size: 0.9em; }
        .instructions { margin-bottom: 15px; }
        .sample-link { display: inline-block; margin-top: 10px; color: #3498db; text-decoration: none; }
        .sample-link:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="container">
    <h1>Admin System Mapping</h1>

    <?php if (!empty($message)): ?>
        <div class="message <?php echo strpos($message, 'Error') !== false ? 'error' : 'success'; ?>">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <!-- Section 1: Upload Faculty Data -->
    <div class="form-section">
        <h2>Upload Faculty Data</h2>
        <div class="upload-section">
            <div class="instructions">
                <p>Upload Excel file with faculty details. Required columns:</p>
                <div class="file-format">
                    Name, Email, Department, [Role]<br>
                    <small>Note: Role is optional (default: faculty)</small>
                </div>
                <a href="#" class="sample-link">Download Sample Template</a>
            </div>
            <form action="admin_mapping.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload_faculty_excel">
                
                <div class="form-group">
                    <label for="faculty_excel">Select Excel File (.xls, .xlsx):</label>
                    <input type="file" id="faculty_excel" name="faculty_excel" accept=".xls,.xlsx" required>
                </div>
                
                <button type="submit">Upload Faculty Data</button>
            </form>
        </div>
    </div>

    <!-- Section 2: Upload Student Data -->
    <div class="form-section">
        <h2>Upload Student Data</h2>
        <div class="upload-section">
            <div class="instructions">
                <p>Upload Excel file with student details. Required columns:</p>
                <div class="file-format">
                    Name, Email, Department, Batch Year, Section, Roll Number
                </div>
                <a href="#" class="sample-link">Download Sample Template</a>
            </div>
            <form action="admin_mapping.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload_student_excel">
                
                <div class="form-group">
                    <label for="student_excel">Select Excel File (.xls, .xlsx):</label>
                    <input type="file" id="student_excel" name="student_excel" accept=".xls,.xlsx" required>
                </div>
                
                <button type="submit">Upload Student Data</button>
            </form>
        </div>
    </div>

    <!-- Section 3: Assign Faculty Advisor -->
    <div class="form-section">
        <h2>Assign Faculty Advisor</h2>
        <form action="admin_mapping.php" method="POST">
            <input type="hidden" name="action" value="map_advisor">
            
            <div class="form-group">
                <label for="advisor_department">Select Department:</label>
                <select id="advisor_department" name="department" required>
                    <option value="">-- Choose Department --</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo htmlspecialchars($dept); ?>"><?php echo htmlspecialchars($dept); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="batch_year">Enter Batch Year (e.g., 2025):</label>
                <input type="number" id="batch_year" name="batch_year" placeholder="YYYY" min="2000" max="2100" required>
            </div>

            <div class="form-group">
                <label for="section">Enter Section (e.g., A):</label>
                <input type="text" id="section" name="section" placeholder="A" maxlength="10" required>
            </div>

            <div class="form-group">
                <label for="advisor_id">Select Faculty Advisor:</label>
                <select id="advisor_id" name="advisor_id" required>
                    <option value="">-- Choose Faculty --</option>
                    <?php while($row = $faculty_members->fetch_assoc()): ?>
                        <option value="<?php echo $row['teacher_id']; ?>">
                            <?php echo htmlspecialchars($row['name']); ?> (<?php echo htmlspecialchars($row['department']); ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <button type="submit">Map Advisor to Students</button>
        </form>
    </div>

    <!-- Section 4: Assign HOD -->
    <div class="form-section">
        <h2>Assign Head of Department (HOD)</h2>
        <form action="admin_mapping.php" method="POST">
            <input type="hidden" name="action" value="map_hod">

            <div class="form-group">
                <label for="hod_department">Select Department:</label>
                <select id="hod_department" name="department" required>
                     <option value="">-- Choose Department --</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo htmlspecialchars($dept); ?>"><?php echo htmlspecialchars($dept); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="hod_id">Select HOD:</label>
                <select id="hod_id" name="hod_id" required>
                    <option value="">-- Choose HOD --</option>
                     <?php while($row = $hods->fetch_assoc()): ?>
                        <option value="<?php echo $row['teacher_id']; ?>">
                            <?php echo htmlspecialchars($row['name']); ?> (<?php echo htmlspecialchars($row['department']); ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <button type="submit">Map HOD to Department</button>
        </form>
    </div>

</div>

</body>
</html>
<?php
// Close the database connection
$conn->close();
?>