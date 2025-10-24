<?php
// --- DATABASE CONNECTION ---
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "admin"; // Your database name

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize messages for each tab
$map_advisor_message = '';
$set_hod_message = '';
$import_message = '';

// Get departments for dropdowns
$departments_result = $conn->query("SELECT DISTINCT department FROM students WHERE department IS NOT NULL AND department != '' ORDER BY department");
$departments = $departments_result->fetch_all(MYSQLI_ASSOC);

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Map Advisor Form
    if (isset($_POST['form_type']) && $_POST['form_type'] == 'map_advisor') {
        $department = $_POST['department'];
        $batch_year = trim($_POST['batch_year']);
        $section = trim($_POST['section']);
        $typed_advisor_name = trim($_POST['advisor_name']);
        $validated_advisor_id = null;

        if (!empty($department) && !empty($batch_year) && !empty($section) && !empty($typed_advisor_name)) {
            // Check if teacher exists
            $stmt_check_teacher = $conn->prepare("SELECT id FROM teachers WHERE full_name = ?");
            $stmt_check_teacher->bind_param("s", $typed_advisor_name);
            $stmt_check_teacher->execute();
            $result = $stmt_check_teacher->get_result();

            if ($result->num_rows > 0) {
                $teacher_row = $result->fetch_assoc();
                $validated_advisor_id = $teacher_row['id'];
            } else {
                $map_advisor_message = "Error: Teacher with name '<strong>" . htmlspecialchars($typed_advisor_name) . "</strong>' not found. Please check the spelling.";
            }
            $stmt_check_teacher->close();

            if ($validated_advisor_id) {
                $conn->begin_transaction();
                try {
                    // Update master rule
                    $stmt_map = $conn->prepare(
                        "INSERT INTO faculty_advisor_mapping (department, batch_year, section, advisor_id) VALUES (?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE advisor_id = VALUES(advisor_id)"
                    );
                    $stmt_map->bind_param("sisi", $department, $batch_year, $section, $validated_advisor_id);
                    $stmt_map->execute();
                    
                    // Update students
                    $stmt_student = $conn->prepare(
                        "UPDATE students SET faculty_advisor_id = ? WHERE department = ? AND batch_year = ? AND section = ?"
                    );
                    $stmt_student->bind_param("isss", $validated_advisor_id, $department, $batch_year, $section);
                    $stmt_student->execute();
                    $affected_rows = $stmt_student->affected_rows;

                    $conn->commit();
                    $map_advisor_message = "Successfully mapped Advisor '<strong>" . htmlspecialchars($typed_advisor_name) . "</strong>'. Updated {$affected_rows} student record(s).";

                } catch (mysqli_sql_exception $exception) {
                    $conn->rollback();
                    $map_advisor_message = "Error: Database failure during mapping. Transaction was rolled back. Details: " . $exception->getMessage();
                }
            }
        } else {
            $map_advisor_message = "Error: All fields are required.";
        }
    }
    // Set HOD Form
    elseif (isset($_POST['form_type']) && $_POST['form_type'] == 'set_hod') {
        $department = $_POST['department'];
        $typed_hod_name = trim($_POST['hod_name']);
        $validated_hod_id = null;

        if (!empty($department) && !empty($typed_hod_name)) {
            // Check if teacher exists
            $stmt_check_teacher = $conn->prepare("SELECT id FROM teachers WHERE full_name = ?");
            $stmt_check_teacher->bind_param("s", $typed_hod_name);
            $stmt_check_teacher->execute();
            $result = $stmt_check_teacher->get_result();

            if ($result->num_rows > 0) {
                $teacher_row = $result->fetch_assoc();
                $validated_hod_id = $teacher_row['id'];
            } else {
                $set_hod_message = "Error: Teacher with name '<strong>" . htmlspecialchars($typed_hod_name) . "</strong>' not found. Please check the spelling.";
            }
            $stmt_check_teacher->close();

            if ($validated_hod_id) {
                $conn->begin_transaction();
                try {
                    // Update department_heads table
                    $stmt_map = $conn->prepare(
                        "INSERT INTO department_heads (department, hod_id) VALUES (?, ?) 
                         ON DUPLICATE KEY UPDATE hod_id = VALUES(hod_id)"
                    );
                    $stmt_map->bind_param("si", $department, $validated_hod_id);
                    $stmt_map->execute();

                    // Update students
                    $stmt_student = $conn->prepare("UPDATE students SET hod_id = ? WHERE department = ?");
                    $stmt_student->bind_param("is", $validated_hod_id, $department);
                    $stmt_student->execute();
                    $affected_rows = $stmt_student->affected_rows;

                    $conn->commit();
                    $set_hod_message = "Success! '<strong>" . htmlspecialchars($typed_hod_name) . "</strong>' is now the HOD for {$department}. Updated {$affected_rows} student records.";

                } catch (mysqli_sql_exception $exception) {
                    $conn->rollback();
                    $set_hod_message = "Error: A database error occurred during the update. Transaction was rolled back. Details: " . $exception->getMessage();
                }
            }
        } else {
            $set_hod_message = "Error: Both HOD Name and Department are required.";
        }
    }
    // Import Data Form
    elseif (isset($_POST['form_type']) && $_POST['form_type'] == 'import_data') {
        $table = $_POST['import_table'];
        $has_headers = isset($_POST['has_headers']) ? true : false;
        
        if (isset($_FILES['import_file']) && $_FILES['import_file']['error'] == UPLOAD_ERR_OK) {
            $file = $_FILES['import_file']['tmp_name'];
            
            if (($handle = fopen($file, "r")) !== FALSE) {
                $conn->begin_transaction();
                $imported_rows = 0;
                $line_number = 0;
                
                try {
                    // Skip headers if needed
                    if ($has_headers) {
                        fgetcsv($handle);
                        $line_number++;
                    }
                    
                    while (($data = fgetcsv($handle)) ){
                        $line_number++;
                        
                        try {
                            if ($table == 'students') {
                                // Expected columns: roll_number, full_name, department, batch_year, section
                                if (count($data) < 5) {
                                    throw new Exception("Line $line_number: Insufficient data for student record");
                                }
                                
                                $roll_number = $conn->real_escape_string($data[0]);
                                $full_name = $conn->real_escape_string($data[1]);
                                $department = $conn->real_escape_string($data[2]);
                                $batch_year = $conn->real_escape_string($data[3]);
                                $section = $conn->real_escape_string($data[4]);
                                
                                $sql = "INSERT INTO students (roll_number, full_name, department, batch_year, section) 
                                        VALUES ('$roll_number', '$full_name', '$department', '$batch_year', '$section')
                                        ON DUPLICATE KEY UPDATE 
                                            full_name = VALUES(full_name),
                                            department = VALUES(department),
                                            batch_year = VALUES(batch_year),
                                            section = VALUES(section)";
                                
                                if (!$conn->query($sql)) {
                                    throw new Exception("Line $line_number: " . $conn->error);
                                }
                                
                            } elseif ($table == 'teachers') {
                                // Expected columns: full_name, email
                                if (count($data) < 2) {
                                    throw new Exception("Line $line_number: Insufficient data for teacher record");
                                }
                                
                                $full_name = $conn->real_escape_string($data[0]);
                                $email = $conn->real_escape_string($data[1]);
                                $default_password = password_hash('password123', PASSWORD_DEFAULT);
                                
                                $sql = "INSERT INTO teachers (full_name, email, password_hash) 
                                        VALUES ('$full_name', '$email', '$default_password')
                                        ON DUPLICATE KEY UPDATE 
                                            email = VALUES(email)";
                                
                                if (!$conn->query($sql)) {
                                    throw new Exception("Line $line_number: " . $conn->error);
                                }
                            }
                            
                            $imported_rows++;
                            
                        } catch (Exception $e) {
                            $import_message .= $e->getMessage() . "<br>";
                        }
                    }
                    
                    $conn->commit();
                    $success_msg = "Successfully imported $imported_rows records to the $table table.";
                    $import_message = empty($import_message) ? $success_msg : $success_msg . "<br>Errors:<br>" . $import_message;
                    
                } catch (Exception $e) {
                    $conn->rollback();
                    $import_message = "Import failed: " . $e->getMessage();
                }
                
                fclose($handle);
            } else {
                $import_message = "Error: Could not open the uploaded file.";
            }
        } else {
            $import_message = "Error: Please select a valid CSV file to upload.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --warning: #f72585;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --light-gray: #e9ecef;
            --border: #dee2e6;
            --card-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            color: var(--dark);
            line-height: 1.6;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        header {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: var(--card-shadow);
        }

        h1 {
            color: var(--secondary);
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .subtitle {
            color: var(--gray);
            font-size: 1.1rem;
        }

        .admin-card {
            background: white;
            border-radius: 10px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .tabs {
            display: flex;
            background: var(--light);
            border-bottom: 1px solid var(--border);
        }

        .tab-btn {
            flex: 1;
            padding: 15px;
            text-align: center;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            color: var(--gray);
            transition: all 0.3s ease;
            position: relative;
        }

        .tab-btn:hover {
            background: var(--light-gray);
            color: var(--primary);
        }

        .tab-btn.active {
            color: var(--primary);
            background: white;
        }

        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            width: 100%;
            height: 3px;
            background: var(--primary);
        }

        .tab-content {
            padding: 30px;
            display: none;
        }

        .tab-content.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-container {
            max-width: 700px;
            margin: 0 auto;
        }

        .form-group {
            margin-bottom: 25px;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--dark);
        }

        input, select, .file-input {
            width: 100%;
            padding: 14px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        input:focus, select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 15px;
        }

        .checkbox-group input {
            width: auto;
        }

        .btn {
            background-color: var(--primary);
            color: white;
            padding: 14px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn:hover {
            background-color: var(--secondary);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .btn i {
            font-size: 1.1rem;
        }

        .message {
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 8px;
            font-weight: 500;
        }

        .message.success {
            background-color: rgba(76, 201, 240, 0.2);
            border-left: 4px solid var(--success);
            color: #0a6c8c;
        }

        .message.error {
            background-color: rgba(247, 37, 133, 0.15);
            border-left: 4px solid var(--warning);
            color: #a4134b;
        }

        .instructions {
            background-color: var(--light);
            border-left: 4px solid var(--primary);
            padding: 15px;
            border-radius: 0 8px 8px 0;
            margin-bottom: 25px;
        }

        .instructions h3 {
            margin-bottom: 10px;
            color: var(--primary);
        }

        .instructions ul {
            padding-left: 20px;
        }

        .instructions li {
            margin-bottom: 8px;
        }

        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
        }

        .file-input-wrapper input[type="file"] {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .file-input-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px;
            background-color: var(--light);
            border: 1px solid var(--border);
            border-radius: 8px;
            cursor: pointer;
        }

        .file-input-label span {
            color: var(--gray);
        }

        .file-input-label:hover {
            background-color: var(--light-gray);
        }

        .sample-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .sample-table th, .sample-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }

        .sample-table th {
            background-color: var(--light);
            font-weight: 600;
        }

        .sample-table tr:last-child td {
            border-bottom: none;
        }

        .flex-container {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .flex-container > div {
            flex: 1;
            min-width: 300px;
        }

        @media (max-width: 768px) {
            .tabs {
                flex-direction: column;
            }
            
            .flex-container {
                flex-direction: column;
            }
            
            .tab-btn {
                text-align: left;
                padding: 15px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1><i class="fas fa-user-cog"></i> Admin Management System</h1>
            <p class="subtitle">Manage faculty assignments and import data</p>
        </header>

        <div class="admin-card">
            <div class="tabs">
                <button class="tab-btn active" data-tab="map-advisor"><i class="fas fa-chalkboard-teacher"></i> Assign Faculty Advisor</button>
                <button class="tab-btn" data-tab="set-hod"><i class="fas fa-user-tie"></i> Set Department HOD</button>
                <button class="tab-btn" data-tab="import-data"><i class="fas fa-file-import"></i> Import Data</button>
            </div>

            <!-- Map Advisor Tab -->
            <div id="map-advisor" class="tab-content active">
                <div class="form-container">
                    <div class="instructions">
                        <h3><i class="fas fa-info-circle"></i> Instructions</h3>
                        <ul>
                            <li>Assign faculty advisors to specific student groups</li>
                            <li>Updates will be applied to all matching students</li>
                            <li>Faculty must exist in the Teachers table</li>
                        </ul>
                    </div>
                    
                    <?php if (!empty($map_advisor_message)): ?>
                        <div class="message <?php echo strpos($map_advisor_message, 'Error') !== false ? 'error' : 'success'; ?>">
                            <?php echo $map_advisor_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form action="" method="POST" class="form">
                        <input type="hidden" name="form_type" value="map_advisor">
                        <div class="flex-container">
                            <div class="form-group">
                                <label for="advisor_department">Department</label>
                                <select id="advisor_department" name="department" required>
                                    <option value="">-- Select Department --</option>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?php echo htmlspecialchars($dept['department']); ?>"><?php echo htmlspecialchars($dept['department']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="batch_year">Batch Year</label>
                                <input type="text" id="batch_year" name="batch_year" placeholder="e.g., 2025" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="section">Section</label>
                                <input type="text" id="section" name="section" placeholder="e.g., A" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="advisor_name">Faculty Advisor's Full Name</label>
                            <input type="text" id="advisor_name" name="advisor_name" placeholder="Type the exact full name of the teacher" required>
                        </div>
                        
                        <button type="submit" class="btn"><i class="fas fa-link"></i> Map Advisor</button>
                    </form>
                </div>
            </div>

            <!-- Set HOD Tab -->
            <div id="set-hod" class="tab-content">
                <div class="form-container">
                    <div class="instructions">
                        <h3><i class="fas fa-info-circle"></i> Instructions</h3>
                        <ul>
                            <li>Assign Head of Department (HOD) for each department</li>
                            <li>Updates will be applied to all students in the department</li>
                            <li>HOD must exist in the Teachers table</li>
                        </ul>
                    </div>
                    
                    <?php if (!empty($set_hod_message)): ?>
                        <div class="message <?php echo strpos($set_hod_message, 'Error') !== false ? 'error' : 'success'; ?>">
                            <?php echo $set_hod_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form action="" method="POST" class="form">
                        <input type="hidden" name="form_type" value="set_hod">
                        <div class="flex-container">
                            <div class="form-group">
                                <label for="hod_name">HOD's Full Name</label>
                                <input type="text" id="hod_name" name="hod_name" placeholder="Type the exact full name of the teacher" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="department">Assign to Department</label>
                                <select id="department" name="department" required>
                                    <option value="">-- Select Department --</option>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?php echo htmlspecialchars($dept['department']); ?>"><?php echo htmlspecialchars($dept['department']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn"><i class="fas fa-user-tie"></i> Set HOD and Update Students</button>
                    </form>
                </div>
            </div>

            <!-- Import Data Tab -->
            <div id="import-data" class="tab-content">
                <div class="form-container">
                    <div class="instructions">
                        <h3><i class="fas fa-info-circle"></i> Instructions</h3>
                        <ul>
                            <li>Import student or teacher data from CSV files</li>
                            <li>Files must use comma-separated values</li>
                            <li>Check the box if your CSV has a header row</li>
                            <li>Existing records will be updated based on unique keys</li>
                        </ul>
                    </div>
                    
                    <?php if (!empty($import_message)): ?>
                        <div class="message <?php echo strpos($import_message, 'Error') !== false ? 'error' : 'success'; ?>">
                            <?php echo $import_message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form action="" method="POST" enctype="multipart/form-data" class="form">
                        <input type="hidden" name="form_type" value="import_data">
                        
                        <div class="form-group">
                            <label for="import_table">Import To</label>
                            <select id="import_table" name="import_table" required>
                                <option value="">-- Select Table --</option>
                                <option value="students">Students Table</option>
                                <option value="teachers">Teachers Table</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Upload CSV File</label>
                            <div class="file-input-wrapper">
                                <div class="file-input-label">
                                    <span id="file-name">Choose a CSV file...</span>
                                    <i class="fas fa-cloud-upload-alt"></i>
                                </div>
                                <input type="file" name="import_file" id="import_file" accept=".csv" required>
                            </div>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" id="has_headers" name="has_headers" checked>
                            <label for="has_headers">First row contains headers</label>
                        </div>
                        
                        <div class="form-group">
                            <h3>CSV Format Requirements</h3>
                            <div class="flex-container">
                                <div>
                                    <h4>Students Table</h4>
                                    <table class="sample-table">
                                        <thead>
                                            <tr>
                                                <th>Roll Number</th>
                                                <th>Full Name</th>
                                                <th>Department</th>
                                                <th>Batch Year</th>
                                                <th>Section</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>S001</td>
                                                <td>John Doe</td>
                                                <td>Computer Science</td>
                                                <td>2023</td>
                                                <td>A</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div>
                                    <h4>Teachers Table</h4>
                                    <table class="sample-table">
                                        <thead>
                                            <tr>
                                                <th>Full Name</th>
                                                <th>Email</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>Dr. Jane Smith</td>
                                                <td>jane.smith@university.edu</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn"><i class="fas fa-file-import"></i> Import Data</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Tab functionality
        document.addEventListener('DOMContentLoaded', function() {
            const tabBtns = document.querySelectorAll('.tab-btn');
            const tabContents = document.querySelectorAll('.tab-content');
            
            tabBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    // Remove active class from all buttons and contents
                    tabBtns.forEach(b => b.classList.remove('active'));
                    tabContents.forEach(c => c.classList.remove('active'));
                    
                    // Add active class to clicked button
                    btn.classList.add('active');
                    
                    // Show corresponding content
                    const tabId = btn.getAttribute('data-tab');
                    document.getElementById(tabId).classList.add('active');
                });
            });
            
            // File input name display
            const fileInput = document.getElementById('import_file');
            const fileNameDisplay = document.getElementById('file-name');
            
            fileInput.addEventListener('change', function() {
                if (this.files.length > 0) {
                    fileNameDisplay.textContent = this.files[0].name;
                } else {
                    fileNameDisplay.textContent = 'Choose a CSV file...';
                }
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>