<?php
// --- DATABASE CONNECTION ---
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "leave_system_db"; // Your database name

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = ''; 
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $department = $_POST['department'];
    $typed_hod_name = trim($_POST['hod_name']);
    $validated_hod_id = null;

    if (!empty($department) && !empty($typed_hod_name)) {
        
        // --- Step 1: VALIDATION - Check if the teacher exists ---
        $stmt_check_teacher = $conn->prepare("SELECT id FROM teachers WHERE full_name = ?");
        $stmt_check_teacher->bind_param("s", $typed_hod_name);
        $stmt_check_teacher->execute();
        $result = $stmt_check_teacher->get_result();

        if ($result->num_rows > 0) {
            $teacher_row = $result->fetch_assoc();
            $validated_hod_id = $teacher_row['id'];
        } else {
            $message = "Error: Teacher with name '<strong>" . htmlspecialchars($typed_hod_name) . "</strong>' not found. Please check the spelling and try again.";
        }
        $stmt_check_teacher->close();

        // --- Step 2: MAPPING - Proceed only if the teacher was found ---
        if ($validated_hod_id) {
            $conn->begin_transaction();
            try {
                $stmt_map = $conn->prepare(
                    "INSERT INTO department_heads (department, hod_id) VALUES (?, ?) 
                     ON DUPLICATE KEY UPDATE hod_id = VALUES(hod_id)"
                );
                $stmt_map->bind_param("si", $department, $validated_hod_id);
                $stmt_map->execute();

                $stmt_student = $conn->prepare("UPDATE students SET hod_id = ? WHERE department = ?");
                $stmt_student->bind_param("is", $validated_hod_id, $department);
                $stmt_student->execute();
                $affected_rows = $stmt_student->affected_rows;

                $conn->commit();
                $message = "Success! '<strong>" . htmlspecialchars($typed_hod_name) . "</strong>' is now the HOD for {$department}. Updated {$affected_rows} student records.";

            } catch (mysqli_sql_exception $exception) {
                $conn->rollback();
                $message = "Error: A database error occurred during the update. Transaction was rolled back. Details: " . $exception->getMessage();
            }
        }
    } else {
        $message = "Error: Both HOD Name and Department are required.";
    }
}

// --- DATA FOR DROPDOWN ---
$departments_result = $conn->query("SELECT DISTINCT department FROM students WHERE department IS NOT NULL AND department != '' ORDER BY department");
$departments = $departments_result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Set Department HOD</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #5d9cec; --primary-light: #7ab3ef; --primary-lighter: #a0c7f1; --primary-dark: #4a89dc; --secondary: #6bb9f0; --success: #48cfad; --error: #ed5565; --warning: #ffaa00; --light: #f5f7fa; --light-gray: #e6e9ed; --medium-gray: #ccd1d9; --dark-gray: #656d78; --dark: #434a54; --border-radius: 14px; --border-radius-sm: 8px; --box-shadow: 0 15px 35px rgba(50, 50, 93, 0.1), 0 5px 15px rgba(0, 0, 0, 0.07); --transition: all 0.25s ease-in-out;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Poppins', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background-color: #f8fafc; color: var(--dark); line-height: 1.6; min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px; }
        
        /* --- NEW: Container to group the button and card --- */
        .page-container {
            width: 100%;
            max-width: 700px;
        }

        .card { width: 100%; background: white; border-radius: var(--border-radius); box-shadow: var(--box-shadow); overflow: hidden; position: relative; }
        .header { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; padding: 30px; position: relative; overflow: hidden; }
        .header::after { content: ''; position: absolute; top: -50px; right: -50px; width: 200px; height: 200px; background: rgba(255, 255, 255, 0.15); border-radius: 50%; }
        .header h1 { font-size: 2rem; font-weight: 600; margin-bottom: 10px; position: relative; z-index: 1; }
        .header p { opacity: 0.9; font-size: 1rem; font-weight: 300; position: relative; z-index: 1; max-width: 80%; }
        .form-section { padding: 30px; background: white; }
        .alert { display: flex; align-items: center; gap: 15px; padding: 16px 20px; margin-bottom: 25px; border-radius: var(--border-radius-sm); color: white; font-weight: 500; animation: fadeIn 0.4s ease-out; position: relative; overflow: hidden; }
        .alert::before { content: ''; position: absolute; top: 0; left: 0; width: 5px; height: 100%; background: rgba(255, 255, 255, 0.3); }
        .alert i { font-size: 1.3rem; flex-shrink: 0; }
        .alert-content { flex: 1; }
        .alert.success { background: linear-gradient(135deg, var(--success), #37bc9b); }
        .alert.error { background: linear-gradient(135deg, var(--error), #da4453); }
        .form-group { margin-bottom: 25px; position: relative; }
        .form-group label { display: block; font-weight: 500; margin-bottom: 10px; color: var(--dark); font-size: 0.95rem; }
        .form-control { width: 100%; padding: 14px 18px 14px 50px; border: 1px solid var(--light-gray); border-radius: var(--border-radius-sm); background: white; color: var(--dark); font-size: 1rem; transition: var(--transition); font-family: 'Poppins', sans-serif; }
        .form-control:focus { outline: none; border-color: var(--primary-light); box-shadow: 0 0 0 3px rgba(93, 156, 236, 0.2); }
        .input-icon { position: absolute; left: 18px; top: 45px; color: var(--medium-gray); font-size: 1.1rem; transition: var(--transition); }
        .form-control:focus + .input-icon { color: var(--primary); }
        select.form-control { appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%23ccd1d9' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 18px center; background-size: 14px; padding-right: 45px; }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; width: 100%; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; padding: 16px 24px; border: none; border-radius: var(--border-radius-sm); cursor: pointer; font-size: 1rem; font-weight: 500; transition: var(--transition); font-family: 'Poppins', sans-serif; position: relative; overflow: hidden; }
        .btn:hover { background: linear-gradient(135deg, var(--primary-light), var(--primary)); transform: translateY(-2px); box-shadow: 0 7px 14px rgba(93, 156, 236, 0.2); }
        .info-card { margin-top: 30px; padding: 20px; background: var(--light); border-radius: var(--border-radius-sm); border-left: 4px solid var(--primary); }
        .info-card h3 { font-size: 1.1rem; margin-bottom: 12px; color: var(--dark); display: flex; align-items: center; gap: 10px; }
        .info-card p { font-size: 0.9rem; color: var(--dark-gray); line-height: 1.6; }
        .info-card i { color: var(--primary); font-size: 1.2rem; }
        
        /* --- NEW: Back to Dashboard Button --- */
        .back-to-dashboard-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 1.5rem;
            padding: 10px 15px;
            text-decoration: none;
            color: var(--dark-gray);
            background-color: white;
            border: 1px solid var(--light-gray);
            border-radius: var(--border-radius-sm);
            font-weight: 500;
            box-shadow: 0 4px 6px rgba(0,0,0,0.04);
            transition: var(--transition);
        }
        .back-to-dashboard-btn:hover {
            transform: translateY(-2px);
            color: var(--primary-dark);
            border-color: var(--primary-lighter);
            box-shadow: 0 6px 12px rgba(0,0,0,0.08);
        }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 768px) { .header { padding: 25px; } .header h1 { font-size: 1.7rem; } .header p { max-width: 100%; } .form-section { padding: 25px; } }
    </style>
</head>
<body>

<div class="page-container">
    
    <!-- === Back to Dashboard Button Added Here === -->
    <a href="admin_dashboard.php" class="back-to-dashboard-btn">
        <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>

    <div class="card">
        <div class="header">
            <h1>Department Leadership Assignment</h1>
            <p>Designate a Head of Department to oversee academic activities and student management</p>
        </div>

        <div class="form-section">
            <?php if (!empty($message)): ?>
                <div class="alert <?php echo strpos($message, 'Error') !== false ? 'error' : 'success'; ?>">
                    <i class="fas <?php echo strpos($message, 'Error') !== false ? 'fa-exclamation-triangle' : 'fa-check-circle'; ?>"></i>
                    <div class="alert-content">
                        <?php echo $message; ?>
                    </div>
                </div>
            <?php endif; ?>

            <form action="map_hod_to_students.php" method="POST">
                <div class="form-group">
                    <label for="hod_name">Select Head of Department</label>
                    <i class="fas fa-user-tie input-icon"></i>
                    <input type="text" id="hod_name" name="hod_name" class="form-control" placeholder="Enter faculty member's full name" required>
                </div>
                
                <div class="form-group">
                    <label for="department">Department Assignment</label>
                    <i class="fas fa-university input-icon"></i>
                    <select id="department" name="department" class="form-control" required>
                        <option value="">-- Select Department --</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo htmlspecialchars($dept['department']); ?>"><?php echo htmlspecialchars($dept['department']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn">
                    <i class="fas fa-user-shield"></i>
                    Assign Department Head
                </button>
            </form>

            <div class="info-card">
                <h3><i class="fas fa-info-circle"></i> About Department Heads</h3>
                <p>The Head of Department (HOD) serves as the academic and administrative leader for their department. This assignment grants them oversight of curriculum development, faculty coordination, and student academic progress within their department.</p>
            </div>
        </div>
    </div>
</div>

</body>
</html>