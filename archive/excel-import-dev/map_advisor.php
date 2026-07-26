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

$message = ''; 
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $department = $_POST['department'];
    $batch_year = trim($_POST['batch']);
    $section = trim($_POST['section']);
    $typed_advisor_name = trim($_POST['advisor_name']);
    $validated_advisor_id = null;

    if (!empty($department) && !empty($batch_year) && !empty($section) && !empty($typed_advisor_name)) {
        
        // --- VALIDATION STEP: Check if the teacher exists ---
        $stmt_check_teacher = $conn->prepare("SELECT id FROM teachers WHERE full_name = ?");
        $stmt_check_teacher->bind_param("s", $typed_advisor_name);
        $stmt_check_teacher->execute();
        $result = $stmt_check_teacher->get_result();

        if ($result->num_rows > 0) {
            $teacher_row = $result->fetch_assoc();
            $validated_advisor_id = $teacher_row['id'];
        } else {
            $message = "Error: Teacher with name '<strong>" . htmlspecialchars($typed_advisor_name) . "</strong>' not found. Please check the spelling.";
        }
        $stmt_check_teacher->close();

        if ($validated_advisor_id) {
            $conn->begin_transaction();
            try {
                $stmt_map = $conn->prepare(
                    "INSERT INTO faculty_advisor_mapping (department, batch, section, advisor_id) VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE advisor_id = VALUES(advisor_id)"
                );
                $stmt_map->bind_param("sisi", $department, $batch_year, $section, $validated_advisor_id);
                $stmt_map->execute();
                
                $stmt_student = $conn->prepare(
                    "UPDATE students SET faculty_advisor_id = ? WHERE department = ? AND batch = ? AND section = ?"
                );
                $stmt_student->bind_param("isss", $validated_advisor_id, $department, $batch_year, $section);
                $stmt_student->execute();
                $affected_rows = $stmt_student->affected_rows;

                $conn->commit();
                $message = "Successfully mapped Advisor '<strong>" . htmlspecialchars($typed_advisor_name) . "</strong>'. Updated {$affected_rows} student record(s).";

            } catch (mysqli_sql_exception $exception) {
                $conn->rollback();
                $message = "Error: Database failure during mapping. Transaction was rolled back. Details: " . $exception->getMessage();
            }
        }
    } else {
        $message = "Error: All fields are required.";
    }
}

// --- DATA FOR DROPDOWNS ---
$departments_result = $conn->query("SELECT DISTINCT department FROM students WHERE department IS NOT NULL AND department != '' ORDER BY department");
$departments = $departments_result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Assign Faculty Advisor</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
    <style>
        :root {
            --primary: #6366f1; --primary-light: #e0e7ff; --primary-dark: #4f46e5; --secondary: #8b5cf6; --accent: #ec4899; --success: #10b981; --error: #ef4444; --warning: #f59e0b; --light: #ffffff; --dark: #0f172a; --dark-2: #1e293b; --gray-100: #f8fafc; --gray-200: #f1f5f9; --gray-300: #e2e8f0; --gray-400: #cbd5e1; --gray-500: #94a3b8; --gray-600: #64748b; --gray-700: #475569; --border: rgba(203, 213, 225, 0.3); --shadow-sm: 0 1px 3px 0 rgba(15, 23, 42, 0.08); --shadow: 0 4px 6px -1px rgba(15, 23, 42, 0.1), 0 2px 4px -1px rgba(15, 23, 42, 0.06); --shadow-md: 0 10px 15px -3px rgba(15, 23, 42, 0.1), 0 4px 6px -2px rgba(15, 23, 42, 0.05); --shadow-lg: 0 20px 25px -5px rgba(15, 23, 42, 0.1), 0 10px 10px -5px rgba(15, 23, 42, 0.04); --shadow-xl: 0 25px 50px -12px rgba(15, 23, 42, 0.25); --radius-sm: 8px; --radius: 12px; --radius-lg: 16px; --radius-xl: 24px; --transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif; background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); color: var(--dark); line-height: 1.6; -webkit-font-smoothing: antialiased; min-height: 100vh; display: flex; flex-direction: column; }
        .main-container { flex: 1; padding: 2.5rem; max-width: 1400px; width: 100%; margin: 0 auto; }
        .page-title { font-size: 2rem; font-weight: 700; color: var(--dark); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 1.25rem; letter-spacing: -0.5px; }
        .page-title-icon { width: 56px; height: 56px; background: var(--primary-light); border-radius: var(--radius-lg); display: flex; align-items: center; justify-content: center; color: var(--primary); box-shadow: var(--shadow-sm); }
        
        /* --- NEW STYLE FOR BACK BUTTON --- */
        .back-to-dashboard-btn { display: inline-flex; align-items: center; gap: 0.5rem; margin-bottom: 2rem; padding: 0.5rem 1rem; border-radius: var(--radius); text-decoration: none; font-weight: 600; font-size: 0.9375rem; color: var(--gray-600); background-color: var(--light); border: 1px solid var(--border); box-shadow: var(--shadow-sm); transition: var(--transition); }
        .back-to-dashboard-btn .material-icons-round { font-size: 1.25rem; }
        .back-to-dashboard-btn:hover { color: var(--primary); background-color: var(--primary-light); border-color: var(--primary); transform: translateY(-2px); box-shadow: var(--shadow); }
        /* --- END NEW STYLE --- */

        .ultra-card { background: var(--light); border-radius: var(--radius-xl); box-shadow: var(--shadow-lg); padding: 3rem; border: 1px solid var(--border); transition: var(--transition); margin-bottom: 2.5rem; position: relative; overflow: hidden; }
        .ultra-card::before { content: ''; position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: linear-gradient(to bottom, var(--primary), var(--secondary)); }
        .ultra-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-xl); }
        .card-header { margin-bottom: 2.5rem; }
        .card-title { font-size: 1.75rem; font-weight: 700; color: var(--dark); margin-bottom: 0.75rem; letter-spacing: -0.5px; }
        .card-description { color: var(--gray-600); font-size: 1rem; max-width: 80%; line-height: 1.7; }
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 2rem; margin-bottom: 2rem; }
        .form-group { margin-bottom: 1.5rem; position: relative; }
        .form-label { display: block; font-weight: 600; margin-bottom: 0.75rem; color: var(--gray-700); font-size: 0.9375rem; }
        .form-control { width: 100%; padding: 1rem 1.5rem; border: 1px solid var(--border); border-radius: var(--radius); font-size: 0.9375rem; transition: var(--transition); background-color: white; color: var(--dark); box-shadow: var(--shadow-sm); }
        .form-control:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2); }
        select.form-control { appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='20' height='20' fill='%2364748b' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 1.25rem center; background-size: 16px 12px; padding-right: 3rem; }
        .ultra-btn { display: inline-flex; align-items: center; justify-content: center; gap: 1rem; padding: 1.25rem 2.5rem; border-radius: var(--radius-lg); font-weight: 600; font-size: 1rem; cursor: pointer; transition: var(--transition); border: none; background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); color: white; box-shadow: var(--shadow-md); width: 100%; margin-top: 1.5rem; position: relative; overflow: hidden; }
        .ultra-btn:hover { background: linear-gradient(135deg, var(--primary-dark) 0%, #7c3aed 100%); transform: translateY(-2px); box-shadow: var(--shadow-lg); }
        .ultra-alert { padding: 1.5rem; border-radius: var(--radius-lg); margin-bottom: 2.5rem; display: flex; align-items: flex-start; gap: 1.25rem; background: white; box-shadow: var(--shadow); border-left: 4px solid transparent; position: relative; }
        .ultra-alert.success { border-left-color: var(--success); color: var(--success); }
        .ultra-alert.error { border-left-color: var(--error); color: var(--error); }
        .alert-icon { font-size: 1.75rem; flex-shrink: 0; }
        .alert-content { font-size: 1rem; }
        .alert-title { font-weight: 700; margin-bottom: 0.5rem; font-size: 1.125rem; }
        @media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } .page-title { flex-direction: column; align-items: flex-start; } }
    </style>
</head>
<body>

    <main class="main-container">
        
        <!-- NEW BACK TO DASHBOARD BUTTON -->
        <a href="admin_dashboard.php" class="back-to-dashboard-btn">
            <span class="material-icons-round">arrow_back_ios</span>
            <span>Back to Dashboard</span>
        </a>
        <!-- END NEW BUTTON -->

        <h1 class="page-title">
            <span class="page-title-icon material-icons-round">assignment_ind</span>
            <span>Faculty Advisor Assignment</span>
        </h1>

        <?php if (!empty($message)): ?>
            <div class="ultra-alert <?php echo strpos($message, 'Error') !== false ? 'error' : 'success'; ?>">
                <span class="material-icons-round alert-icon"><?php echo strpos($message, 'Error') !== false ? 'error' : 'check_circle'; ?></span>
                <div class="alert-content">
                    <div class="alert-title"><?php echo strpos($message, 'Error') !== false ? 'Operation Failed' : 'Operation Successful'; ?></div>
                    <?php echo $message; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="ultra-card">
            <div class="card-header">
                <h2 class="card-title">Assign New Faculty Advisor</h2>
                <p class="card-description">Map faculty members to student batches and sections to provide academic guidance and mentorship throughout their educational journey.</p>
            </div>

            <form action="map_advisor.php" method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="advisor_department" class="form-label">Department</label>
                        <select id="advisor_department" name="department" class="form-control" required>
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo htmlspecialchars($dept['department']); ?>"><?php echo htmlspecialchars($dept['department']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="batch_year" class="form-label">Batch Year</label>
                        <input type="text" id="batch_year" name="batch" class="form-control" placeholder="e.g. 2025" required>
                    </div>

                    <div class="form-group">
                        <label for="section" class="form-label">Section</label>
                        <input type="text" id="section" name="section" class="form-control" placeholder="e.g. A" required>
                    </div>

                    <div class="form-group">
                        <label for="advisor_name" class="form-label">Faculty Advisor</label>
                        <input type="text" id="advisor_name" name="advisor_name" class="form-control" placeholder="Type the faculty member's full name" required>
                    </div>
                </div>

                <button type="submit" class="ultra-btn">
                    <span class="material-icons-round">person_add</span>
                    Assign Faculty Advisor
                </button>
            </form>
        </div>
    </main>
</body>
</html>
<?php $conn->close(); ?>