<?php
// --- DATABASE CONNECTION SETUP ---
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "leave_system_db";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");
if ($conn->connect_error) {
    // A more user-friendly death screen
    die("<h3>Database Connection Failed</h3><p>Could not connect to the database. Please check the connection settings or contact a system administrator.</p><p>Error: " . $conn->connect_error . "</p>");
}

$message = '';
$message_type = 'danger'; // Default message type

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Sanitize all inputs from the form
    $advisor_name = trim($_POST['advisor_name'] ?? '');
    $new_department = trim($_POST['new_department'] ?? '');
    $new_batch_year = trim($_POST['new_batch_year'] ?? '');
    $new_section = trim($_POST['new_section'] ?? '');
    
    $advisor_id = null;
    $old_class_info = [];

    // --- Primary Validation: Ensure all fields are filled ---
    if (empty($advisor_name) || empty($new_department) || empty($new_batch_year) || empty($new_section)) {
        $message = "All fields are required to re-assign an advisor.";
    } else {
        // --- Step 1: Find the Teacher and their CURRENT assignment ---
        // FIX #1 & #2: The mapping table uses `batch`. We select and use it correctly.
        $stmt_find_advisor = $conn->prepare("SELECT t.id, fam.department, fam.batch, fam.section FROM teachers t LEFT JOIN faculty_advisor_mapping fam ON t.id = fam.advisor_id WHERE t.full_name = ?");
        $stmt_find_advisor->bind_param("s", $advisor_name);
        $stmt_find_advisor->execute();
        $result_advisor = $stmt_find_advisor->get_result();

        if ($result_advisor->num_rows == 0) {
            $message = "Teacher with name '<strong>" . htmlspecialchars($advisor_name) . "</strong>' was not found.";
        } else {
            $advisor_data = $result_advisor->fetch_assoc();
            // Check if the teacher is actually an advisor
            if (is_null($advisor_data['department'])) {
                $message = "'<strong>" . htmlspecialchars($advisor_name) . "</strong>' is a valid teacher but is not currently assigned as an advisor. Please use the 'Assign Advisor' page to give them their first assignment.";
            } else {
                $advisor_id = $advisor_data['id'];
                $old_class_info = [
                    'department' => $advisor_data['department'],
                    'batch'      => $advisor_data['batch'], // Using the correct key 'batch'
                    'section'    => $advisor_data['section']
                ];

                // --- Step 2: Validate the NEW class assignment ---
                $can_proceed = true;

                // FIX #3: Compare with the correct old info key `batch`.
                if ($old_class_info['department'] == $new_department && $old_class_info['batch'] == $new_batch_year && $old_class_info['section'] == $new_section) {
                    $message = "This teacher is already the advisor for this exact class. No changes were made.";
                    $can_proceed = false;
                }

                if ($can_proceed) {
                    // FIX #4: Check the target class in the mapping table using `batch`.
                    $stmt_check_target = $conn->prepare("SELECT t.full_name FROM faculty_advisor_mapping fam JOIN teachers t ON fam.advisor_id = t.id WHERE fam.department = ? AND fam.batch = ? AND fam.section = ?");
                    $stmt_check_target->bind_param("sis", $new_department, $new_batch_year, $new_section);
                    $stmt_check_target->execute();
                    $result_target = $stmt_check_target->get_result();
                    if ($result_target->num_rows > 0) {
                        $target_advisor = $result_target->fetch_assoc();
                        $message = "The target class is already assigned to '<strong>" . htmlspecialchars($target_advisor['full_name']) . "</strong>'. You must un-assign them first.";
                        $can_proceed = false;
                    }
                    $stmt_check_target->close();
                }
                
                if ($can_proceed) {
                    // NOTE: This assumes `students` table correctly uses `batch_year`. If not, this needs to be changed to `batch`.
                    $stmt_check_students = $conn->prepare("SELECT COUNT(id) FROM students WHERE department = ? AND batch_year = ? AND section = ?");
                    $stmt_check_students->bind_param("sis", $new_department, $new_batch_year, $new_section);
                    $stmt_check_students->execute();
                    $stmt_check_students->bind_result($student_count);
                    $stmt_check_students->fetch();
                    $stmt_check_students->close();
                    if ($student_count == 0) {
                        $message = "The target class (<strong>" . htmlspecialchars("$new_department $new_batch_year - $new_section") . "</strong>) does not exist or has no students. Assignment cannot be made.";
                        $can_proceed = false;
                    }
                }
                
                // --- Step 3: Perform the Re-assignment Transaction ---
                if ($can_proceed) {
                    $conn->begin_transaction();
                    try {
                        // Un-assign from all students (regardless of class, to be safe)
                        $stmt_unassign = $conn->prepare("UPDATE students SET faculty_advisor_id = NULL WHERE faculty_advisor_id = ?");
                        $stmt_unassign->bind_param("i", $advisor_id);
                        $stmt_unassign->execute();

                        // Delete old mapping record
                        $stmt_delete_map = $conn->prepare("DELETE FROM faculty_advisor_mapping WHERE advisor_id = ?");
                        $stmt_delete_map->bind_param("i", $advisor_id);
                        $stmt_delete_map->execute();

                        // FIX #5: Insert into the correct column `batch`.
                        $stmt_new_map = $conn->prepare("INSERT INTO faculty_advisor_mapping (department, batch, section, advisor_id) VALUES (?, ?, ?, ?)");
                        $stmt_new_map->bind_param("sisi", $new_department, $new_batch_year, $new_section, $advisor_id);
                        $stmt_new_map->execute();
                        
                        // Assign to new students. Assumes students table uses `batch_year`.
                        $stmt_new_students = $conn->prepare("UPDATE students SET faculty_advisor_id = ? WHERE department = ? AND batch_year = ? AND section = ?");
                        $stmt_new_students->bind_param("isis", $advisor_id, $new_department, $new_batch_year, $new_section);
                        $stmt_new_students->execute();
                        $affected_rows = $stmt_new_students->affected_rows;
                        
                        $conn->commit();

                        $old_class_str = htmlspecialchars($old_class_info['department'] . ' ' . $old_class_info['batch'] . ' - ' . $old_class_info['section']);
                        $new_class_str = htmlspecialchars($new_department . ' ' . $new_batch_year . ' - ' . $new_section);
                        
                        $message = "Success! Re-assigned '<strong>" . htmlspecialchars($advisor_name) . "</strong>' from <strong>" . $old_class_str . "</strong> to <strong>" . $new_class_str . "</strong>. Updated {$affected_rows} student record(s).";
                        $message_type = 'success';

                    } catch (mysqli_sql_exception $exception) {
                        $conn->rollback();
                        $message = "Database Error: The reassignment failed and all changes have been rolled back. Details: " . $exception->getMessage();
                    }
                }
            }
        }
        $stmt_find_advisor->close();
    }
}

// --- Data for Form Dropdowns ---
// NOTE: Assumes `students` table correctly uses `department`.
$departments_result = $conn->query("SELECT DISTINCT department FROM students WHERE department IS NOT NULL AND department != '' ORDER BY department");

// FIX #6: The query to populate the dropdown must select from `fam.batch`.
$teachers_query = "
    SELECT t.full_name, fam.department, fam.batch, fam.section 
    FROM teachers t 
    LEFT JOIN faculty_advisor_mapping fam ON t.id = fam.advisor_id 
    ORDER BY t.full_name
";
$teachers_result = $conn->query($teachers_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Re-assign Faculty Advisor</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.css" rel="stylesheet">
    <style>
        :root {
            --bs-primary: #6366f1;
            --bs-primary-rgb: 99, 102, 241;
            --bs-primary-light: #e0e7ff;
            --bs-primary-dark: #4f46e5;
            --bs-secondary: #64748b;
            --bs-light: #f8fafc;
            --bs-dark: #0f172a;
            --bs-border-color: #e2e8f0;
            --bs-border-color-translucent: rgba(0, 0, 0, 0.1);
            --bs-border-radius: 0.5rem;
            --bs-border-radius-lg: 0.75rem;
            --bs-shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --bs-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
            --bs-shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f1f5f9;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23e2e8f0' fill-opacity='0.4'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .page-container {
            animation: fadeIn 0.6s ease-out forwards;
        }

        .page-header h1 {
            color: var(--bs-dark);
        }

        .reassign-container {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
            align-items: flex-start;
        }

        @media (min-width: 992px) {
            .reassign-container {
                grid-template-columns: 1fr auto 1fr;
                gap: 2rem;
            }
        }

        .reassign-card {
            background: rgba(255, 255, 255, 0.7);
            -webkit-backdrop-filter: blur(10px);
            backdrop-filter: blur(10px);
            border-radius: var(--bs-border-radius-lg);
            box-shadow: var(--bs-shadow-lg);
            padding: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.4);
            transition: all 0.3s ease;
        }

        .reassign-arrow {
            display: none;
            align-self: center;
            font-size: 3rem;
            color: #94a3b8;
            text-shadow: var(--bs-shadow-sm);
        }

        @media (min-width: 992px) {
            .reassign-arrow { display: block; }
        }

        .card-title {
            font-weight: 600;
            color: var(--bs-primary);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            border-bottom: 1px solid var(--bs-border-color);
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
        }
        .card-title .bi {
             font-size: 1.2em;
        }

        .info-block {
            background-color: rgba(255, 255, 255, 0.5);
            padding: 1.5rem;
            border-radius: var(--bs-border-radius);
            border: 1px solid var(--bs-border-color);
            min-height: 140px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.95rem;
            padding: 0.5rem 0;
        }
        .info-item + .info-item {
            border-top: 1px dashed var(--bs-border-color);
        }
        .info-label { color: var(--bs-secondary); }
        .info-value { font-weight: 600; color: var(--bs-dark); }

        .info-placeholder {
            text-align: center;
            color: var(--bs-secondary);
            padding: 1rem;
        }
        .info-placeholder .bi { font-size: 2.5rem; opacity: 0.6; }

        .disabled-fieldset {
            opacity: 0.5;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }

        .form-label {
            font-weight: 500;
            color: #334155;
        }
        
        .btn-primary {
            --bs-btn-bg: var(--bs-primary);
            --bs-btn-border-color: var(--bs-primary);
            --bs-btn-hover-bg: var(--bs-primary-dark);
            --bs-btn-hover-border-color: var(--bs-primary-dark);
            --bs-btn-active-bg: var(--bs-primary-dark);
            --bs-btn-active-border-color: var(--bs-primary-dark);
            --bs-btn-focus-shadow-rgb: var(--bs-primary-rgb);
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            letter-spacing: 0.025em;
        }
        
        .alert {
             border-radius: var(--bs-border-radius);
             border-width: 1px;
             border-left-width: 5px;
        }
        .alert-success { border-left-color: var(--bs-success); }
        .alert-danger { border-left-color: var(--bs-danger); }
        .alert .bi { font-size: 1.5rem; }
    </style>
</head>
<body>
<div class="container py-5 page-container">

    <div class="page-header text-center mb-5">
        <h1 class="fw-bold display-5">Advisor Re-assignment</h1>
        <p class="lead text-secondary col-lg-8 mx-auto">Move an existing faculty advisor from their current class to a new one.</p>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert alert-<?php echo $message_type; ?> d-flex align-items-center shadow-sm mb-4" role="alert">
            <i class="bi <?php echo $message_type == 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'; ?> me-3"></i>
            <div><?php echo $message; ?></div>
        </div>
    <?php endif; ?>

    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" id="reassignForm">
        <div class="reassign-container">
            <!-- Source Panel -->
            <div class="reassign-card">
                <h4 class="card-title"><i class="bi bi-box-arrow-up"></i> From: Current Assignment</h4>
                <div class="mb-3">
                    <label for="advisor_name" class="form-label">Step 1: Select Advisor</label>
                    <select id="advisor_name" name="advisor_name" required>
                        <option value="">Search for an advisor...</option>
                        <?php while($teacher = $teachers_result->fetch_assoc()): ?>
                            <!-- FIX #7: The data attribute must use the correct fetched key `batch` -->
                            <option value="<?php echo htmlspecialchars($teacher['full_name']); ?>"
                                    data-dept="<?php echo htmlspecialchars($teacher['department'] ?? ''); ?>"
                                    data-batch="<?php echo htmlspecialchars($teacher['batch'] ?? ''); ?>"
                                    data-section="<?php echo htmlspecialchars($teacher['section'] ?? ''); ?>"
                                    <?php if(isset($_POST['advisor_name']) && $_POST['advisor_name'] == $teacher['full_name']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($teacher['full_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <label class="form-label mt-3">Current Class Details</label>
                <div id="current-assignment-details" class="info-block">
                    <!-- Dynamic content will be injected here by JS -->
                </div>
            </div>

            <div class="reassign-arrow"><i class="bi bi-arrow-right-circle-fill"></i></div>

            <!-- Destination Panel -->
            <div class="reassign-card">
                <fieldset id="new-assignment-fieldset">
                    <h4 class="card-title"><i class="bi bi-box-arrow-in-down"></i> To: New Assignment</h4>
                    <div class="mb-3">
                        <label for="new_department" class="form-label">Step 2: Choose New Class</label>
                        <select id="new_department" name="new_department" required>
                            <option value="">Select Department...</option>
                            <?php if ($departments_result->num_rows > 0) : ?>
                                <?php $departments_result->data_seek(0); // Reset pointer ?>
                                <?php while($dept = $departments_result->fetch_assoc()): ?>
                                    <option value="<?php echo htmlspecialchars($dept['department']); ?>" <?php if(isset($_POST['new_department']) && $_POST['new_department'] == $dept['department']) echo 'selected'; ?>><?php echo htmlspecialchars($dept['department']); ?></option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label for="new_batch_year" class="form-label">Batch Year</label>
                            <input type="number" class="form-control" id="new_batch_year" name="new_batch_year" placeholder="e.g., 2025" required min="2000" max="2100" value="<?php echo htmlspecialchars($_POST['new_batch_year'] ?? ''); ?>">
                        </div>
                        <div class="col-sm-6">
                            <label for="new_section" class="form-label">Section</label>
                            <input type="text" class="form-control" id="new_section" name="new_section" placeholder="e.g., A" required maxlength="5" value="<?php echo htmlspecialchars($_POST['new_section'] ?? ''); ?>">
                        </div>
                    </div>
                </fieldset>
            </div>
        </div>

        <div class="text-center mt-4 pt-3">
            <button class="btn btn-primary btn-lg shadow-lg" type="submit" id="submitBtn"><i class="bi bi-arrow-repeat me-2"></i>Confirm Re-assignment</button>
        </div>
    </form>
    
    <div class="text-center mt-5">
        <a href="admin_dashboard.php" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    const advisorSelectEl = document.getElementById('advisor_name');
    const detailsContainer = document.getElementById('current-assignment-details');
    const newAssignmentFieldset = document.getElementById('new-assignment-fieldset');
    const submitBtn = document.getElementById('submitBtn');

    // Initialize Tom Select
    const tomSelectSettings = { create: false, placeholder: 'Search...' };
    const advisorSelect = new TomSelect(advisorSelectEl, tomSelectSettings);
    new TomSelect('#new_department', tomSelectSettings);

    const updateUI = (value) => {
        detailsContainer.style.animation = 'none'; // Reset animation
        
        if (!value) {
            detailsContainer.innerHTML = `<div class="info-placeholder"><i class="bi bi-person-rolodex"></i><p class="mb-0 mt-2 small">Select an advisor to see their current assignment.</p></div>`;
            newAssignmentFieldset.classList.add('disabled-fieldset');
            submitBtn.disabled = true;
            return;
        }
        
        const selectedOption = advisorSelectEl.querySelector(`option[value="${value}"]`);

        // JS was already correct, looking for `dataset.batch`. It now receives correct data from PHP.
        const dept = selectedOption.dataset.dept;
        const batch = selectedOption.dataset.batch;
        const section = selectedOption.dataset.section;

        let content = '';
        if (dept && batch && section) {
            content = `
                <div class="info-item">
                    <span class="info-label">Department</span>
                    <span class="info-value">${dept}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Batch Year</span>
                    <span class="info-value">${batch}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Section</span>
                    <span class="info-value">${section}</span>
                </div>
            `;
            newAssignmentFieldset.classList.remove('disabled-fieldset');
            submitBtn.disabled = false;
        } else {
            content = `<div class="info-placeholder text-warning"><i class="bi bi-exclamation-circle"></i><p class="mb-0 mt-2 small">This teacher is not an advisor. Use 'Assign Advisor' page.</p></div>`;
            newAssignmentFieldset.classList.add('disabled-fieldset');
            submitBtn.disabled = true;
        }
        
        detailsContainer.innerHTML = content;
        // Trigger reflow to restart animation
        void detailsContainer.offsetWidth;
        detailsContainer.style.animation = 'fadeIn 0.5s ease-out forwards';
    };

    // Add event listener and trigger initial check
    advisorSelect.on('change', updateUI);
    updateUI(advisorSelect.getValue());
});
</script>

</body>
</html>
<?php $conn->close(); ?>