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
    $batch_year = trim($_POST['batch']);
    $section = trim($_POST['section']);
    $typed_advisor_name = trim($_POST['advisor_name']);
    $validated_advisor_id = null;

    if (!empty($department) && !empty($batch_year) && !empty($section) && !empty($typed_advisor_name)) {
        
        $stmt_check_teacher = $conn->prepare("SELECT id FROM teachers WHERE full_name = ?");
        $stmt_check_teacher->bind_param("s", $typed_advisor_name);
        $stmt_check_teacher->execute();
        $result = $stmt_check_teacher->get_result();

        if ($result->num_rows > 0) {
            $teacher_row = $result->fetch_assoc();
            $validated_advisor_id = $teacher_row['id'];
        } else {
            $message = "Error: Teacher with name '<strong>" . htmlspecialchars($typed_advisor_name) . "</strong>' not found. Please check the spelling or select from the list.";
        }
        $stmt_check_teacher->close();

        if ($validated_advisor_id) {
            $conn->begin_transaction();
            try {
                $stmt_map = $conn->prepare(
                    "INSERT INTO faculty_advisor_mapping (department, batch_year, section, advisor_id) VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE advisor_id = VALUES(advisor_id)"
                );
                $stmt_map->bind_param("sisi", $department, $batch_year, $section, $validated_advisor_id);
                $stmt_map->execute();
                
                $stmt_student = $conn->prepare(
                    "UPDATE students SET faculty_advisor_id = ? WHERE department = ? AND batch_year = ? AND section = ?"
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

// NEW: Fetch teachers for the searchable dropdown
$teachers_result = $conn->query("SELECT full_name FROM teachers ORDER BY full_name");
$teachers = $teachers_result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Assign Faculty Advisor</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
    <!-- Tom Select for advanced dropdowns -->
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.css" rel="stylesheet">
    <style>
        :root {
            --primary: #6366f1; --primary-light: #eef2ff; --primary-dark: #4338ca; --secondary: #8b5cf6; --accent: #ec4899; --success: #10b981; --error: #ef4444; --warning: #f59e0b; --light: #ffffff; --dark: #0f172a; --dark-2: #1e293b; --gray-100: #f8fafc; --gray-200: #f1f5f9; --gray-300: #e2e8f0; --gray-400: #cbd5e1; --gray-500: #94a3b8; --gray-600: #475569; --gray-700: #334155; --border: #e2e8f0; --shadow-sm: 0 1px 3px 0 rgba(15, 23, 42, 0.05); --shadow: 0 4px 6px -1px rgba(15, 23, 42, 0.07), 0 2px 4px -1px rgba(15, 23, 42, 0.05); --shadow-md: 0 10px 15px -3px rgba(15, 23, 42, 0.08), 0 4px 6px -2px rgba(15, 23, 42, 0.04); --shadow-lg: 0 20px 25px -5px rgba(15, 23, 42, 0.1), 0 10px 10px -5px rgba(15, 23, 42, 0.04); --radius: 12px; --radius-lg: 16px; --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        
        @keyframes gradient-animation { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }
        @keyframes fade-in-up { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

        body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; background: linear-gradient(-45deg, #f1f5f9, #eef2f7, #f8fafc, #f1f5f9); background-size: 400% 400%; animation: gradient-animation 15s ease infinite; color: var(--dark-2); line-height: 1.6; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 2rem; }
        .content-wrapper { display: grid; grid-template-columns: 1fr; max-width: 1200px; width: 100%; gap: 3rem; align-items: center; }
        @media (min-width: 992px) { .content-wrapper { grid-template-columns: 400px 1fr; } }
        
        .page-info { text-align: left; animation: fade-in-up 0.8s ease forwards; }
        .page-info-illustration { max-width: 300px; margin-bottom: 2rem; }
        .page-info-illustration svg { width: 100%; height: auto; }
        .page-title { font-size: 2.5rem; font-weight: 700; color: var(--dark); margin-bottom: 1rem; line-height: 1.2; letter-spacing: -1px; }
        .page-description { font-size: 1.1rem; color: var(--gray-600); margin-bottom: 2rem; }
        .back-to-dashboard-btn { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1.5rem; border-radius: var(--radius); text-decoration: none; font-weight: 600; font-size: 0.95rem; color: var(--gray-700); background-color: var(--light); border: 1px solid var(--border); box-shadow: var(--shadow); transition: var(--transition); }
        .back-to-dashboard-btn .material-icons-round { font-size: 1.25rem; }
        .back-to-dashboard-btn:hover { color: var(--primary); background-color: var(--primary-light); border-color: var(--primary); transform: translateY(-3px); box-shadow: var(--shadow-md); }

        .ultra-card { background: var(--light); border-radius: var(--radius-lg); box-shadow: var(--shadow-lg); padding: 2.5rem 3rem; border: 1px solid rgba(0,0,0,0.05); transition: var(--transition); animation: fade-in-up 0.8s ease 0.2s forwards; opacity: 0; }
        .ultra-card:hover { transform: translateY(-5px); box-shadow: 0 25px 40px -10px rgba(15, 23, 42, 0.15); }
        
        .form-section-header { font-size: 1.25rem; font-weight: 600; color: var(--dark); margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 0.75rem; }
        .form-section-header .material-icons-round { color: var(--primary); }
        .grid-col-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; }
        .form-group { position: relative; margin-bottom: 1rem; }
        .form-label { display: block; font-weight: 500; margin-bottom: 0.5rem; color: var(--gray-700); font-size: 0.9rem; }
        .form-control { width: 100%; padding: 0.9rem 1rem; border: 1px solid var(--border); border-radius: var(--radius); font-size: 1rem; transition: var(--transition); background-color: var(--gray-100); color: var(--dark-2); }
        .form-control:focus { outline: none; border-color: var(--primary); background-color: white; box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2); }
        
        /* --- TOM SELECT FIX & ENHANCEMENT --- */
        .ts-control {
            background-color: var(--gray-100); border-radius: var(--radius); border: 1px solid var(--border); padding: 0.9rem 1rem; font-size: 1rem;
        }
        .ts-control:focus, .ts-control.focus {
             box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2) !important; border-color: var(--primary) !important;
        }
        .ts-dropdown {
            background-color: var(--light); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow-lg); margin-top: 0.5rem;
        }
        .ts-option {
            padding: 0.8rem 1rem; font-size: 0.95rem; transition: background-color 0.2s ease, color 0.2s ease;
        }
        .ts-option.active, .ts-option:hover {
            background-color: var(--primary-light); color: var(--primary-dark);
        }
        /* --- END TOM SELECT FIX --- */

        .ultra-btn { display: flex; align-items: center; justify-content: center; gap: 0.75rem; padding: 1rem 2rem; border-radius: var(--radius); font-weight: 600; font-size: 1rem; cursor: pointer; transition: var(--transition); border: none; background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); color: white; box-shadow: var(--shadow-md); width: 100%; margin-top: 1.5rem; }
        .ultra-btn:hover { transform: translateY(-3px); box-shadow: var(--shadow-lg); }

        .ultra-alert { padding: 1.25rem 1.5rem; border-radius: var(--radius); margin-top: 2rem; display: flex; align-items: flex-start; gap: 1rem; border: 1px solid transparent; }
        .ultra-alert.success { background-color: #f0fdf4; border-color: #bbf7d0; color: #15803d; }
        .ultra-alert.error { background-color: #fef2f2; border-color: #fecaca; color: #b91c1c; }
    </style>
</head>
<body>
    <div class="content-wrapper">
        <aside class="page-info">
             <div class="page-info-illustration">
                <svg viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg"><path fill="#eef2ff" d="M47.3,-60.2C60.3,-52.3,69.1,-37.8,73.4,-22C77.7,-6.2,77.5,10.9,70.5,24.9C63.5,38.9,49.7,49.8,35.6,58.7C21.4,67.6,6.9,74.5,-8.1,75.6C-23.1,76.8,-38.6,72.2,-51.7,63.2C-64.8,54.2,-75.4,40.8,-79.3,25.9C-83.2,11,-80.4,-5.4,-73.4,-19.9C-66.4,-34.4,-55.2,-47,-42.6,-55.1C-30,-63.3,-15,-67,1.1,-68.1C17.1,-69.1,34.3,-68.1,47.3,-60.2Z" transform="translate(100 100)" /><path fill="#6366f1" d="M18.6,-21.2C27.2,-15.2,39.3,-14.2,42.4,-9.4C45.5,-4.6,39.6,3.9,34.4,11.2C29.2,18.5,24.7,24.6,18.8,32.2C12.9,39.8,5.6,48.9,-3.1,51.3C-11.7,53.6,-21.7,49.2,-29.6,42.7C-37.4,36.1,-43.2,27.4,-47.5,17.2C-51.8,7,-54.6,-4.6,-51.7,-14.7C-48.7,-24.8,-40,-33.4,-30.2,-39.7C-20.4,-46,-9.5,-49.9,-1.2,-46.8C7.1,-43.7,10,-34.1,18.6,-21.2Z" transform="translate(95 95) scale(1.5)" /></svg>
            </div>
            <h1 class="page-title">Advisor Assignment</h1>
            <p class="page-description">Designate faculty members to guide student batches, ensuring academic and personal mentorship.</p>
            <a href="admin_dashboard.php" class="back-to-dashboard-btn">
                <span class="material-icons-round">arrow_back_ios_new</span>
                <span>Back to Dashboard</span>
            </a>
            <?php if (!empty($message)): ?>
                <div class="ultra-alert <?php echo strpos($message, 'Error') !== false ? 'error' : 'success'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
        </aside>

        <main class="main-content">
            <div class="ultra-card">
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" class="needs-validation" novalidate>
                    <div class="form-section" style="margin-bottom: 2.5rem;">
                        <h3 class="form-section-header">
                            <span class="material-icons-round">school</span>
                            Class Details
                        </h3>
                        <div class="form-group">
                            <label for="advisor_department" class="form-label">Department</label>
                            <select id="advisor_department" name="department" required>
                                <option value="" disabled selected>Select a Department</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo htmlspecialchars($dept['department']); ?>"><?php echo htmlspecialchars($dept['department']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="grid-col-2">
                            <div class="form-group">
                                <label for="batch_year" class="form-label">Batch Year</label>
                                <input type="number" id="batch_year" name="batch" class="form-control" placeholder="e.g., 2025" required min="2000" max="2100">
                            </div>
                            <div class="form-group">
                                <label for="section" class="form-label">Section</label>
                                <input type="text" id="section" name="section" class="form-control" placeholder="e.g., A, B" required maxlength="5">
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3 class="form-section-header">
                            <span class="material-icons-round">person_search</span>
                            Advisor Details
                        </h3>
                        <div class="form-group">
                            <label for="advisor_name" class="form-label">Faculty Advisor</label>
                            <select id="advisor_name" name="advisor_name" required>
                                <option value="" disabled selected>Search for a faculty member...</option>
                                <?php foreach ($teachers as $teacher): ?>
                                    <option value="<?php echo htmlspecialchars($teacher['full_name']); ?>"><?php echo htmlspecialchars($teacher['full_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="ultra-btn">
                        <span class="material-icons-round">assignment_ind</span>
                        Assign Faculty Advisor
                    </button>
                </form>
            </div>
        </main>
    </div>

    <!-- JS Libraries -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Initialize Tom Select for searchable, user-friendly dropdowns
            new TomSelect('#advisor_department', { create: false });
            new TomSelect('#advisor_name', { create: false });

            // Standard Bootstrap form validation (Optional but good practice)
            const forms = document.querySelectorAll('.needs-validation');
            Array.from(forms).forEach(form => {
                form.addEventListener('submit', event => {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                }, false);
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>