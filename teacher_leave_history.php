<?php
require_once 'config.php'; // Ensures session is started, DB connection, and Pusher constants are loaded

// Security Check
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true ||
    !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "teacher") {
    header("location: login.php?type=teacher");
    exit;
}

// Get user details from session for sidebar and content
$teacher_id = $_SESSION["id"];
$is_hod = $_SESSION['is_hod'] ?? 0;
$department = $_SESSION['department'] ?? 'N/A';
$teacher_name = $_SESSION['full_name'] ?? 'Teacher';
$user_role = $is_hod ? "Head of Department" : "Faculty Advisor";

$history_title = "";
$all_applications_history = [];

// --- SQL Query Building based on Role ---
$sql_base = "
    SELECT
        la.id, la.application_date, la.start_date, la.end_date, la.status,
        la.advisor_remarks, la.hod_remarks, la.supporting_document_path,
        s.full_name AS student_name,
        s.roll_number,
        s.department,
        s.section
    FROM leave_applications la
    JOIN students s ON la.student_id = s.id
";
$where_clause = "";
$params = [];
$param_types = "";

if ($is_hod) {
    $history_title = "Department Leave History (" . htmlspecialchars($department) . ")";
    $where_clause = " WHERE s.department = ?";
    $params[] = $department;
    $param_types .= "s";
} else {
    $history_title = "Advisee Leave History";
    $where_clause = " WHERE la.faculty_advisor_id = ?";
    $params[] = $teacher_id;
    $param_types .= "i";
}

// --- Status Filtering ---
$current_filter = $_GET['status_filter'] ?? 'all';
$main_where_clause = $where_clause;

switch ($current_filter) {
    case 'pending':
        $main_where_clause .= " AND la.status IN ('Pending Advisor', 'Pending HOD')";
        break;
    case 'approved':
        $main_where_clause .= " AND la.status = 'Approved'";
        break;
    case 'rejected':
        $main_where_clause .= " AND la.status IN ('Rejected by Advisor', 'Rejected by HOD')";
        break;
}

$sql_final = $sql_base . $main_where_clause . " ORDER BY la.last_updated_date DESC";

// Prepare and execute the main history query
if ($stmt_history = mysqli_prepare($conn, $sql_final)) {
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt_history, $param_types, ...$params);
    }
    mysqli_stmt_execute($stmt_history);
    $result_history = mysqli_stmt_get_result($stmt_history);
    if ($result_history) {
        while ($row = mysqli_fetch_assoc($result_history)) {
            $all_applications_history[] = $row;
        }
        mysqli_free_result($result_history);
    } else {
        error_log("Teacher Leave History DB Error: " . mysqli_error($conn));
    }
    mysqli_stmt_close($stmt_history);
} else {
    error_log("Teacher Leave History DB Prepare Error: " . mysqli_error($conn));
}

// --- Fetch Stats ---
$stats = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
$sql_stats = "SELECT status, COUNT(la.id) as count FROM leave_applications la JOIN students s ON la.student_id = s.id " . $where_clause . " GROUP BY status";
if ($stmt_stats = mysqli_prepare($conn, $sql_stats)) {
    if(!empty($params)){
         mysqli_stmt_bind_param($stmt_stats, $param_types, ...$params);
    }
    mysqli_stmt_execute($stmt_stats);
    $result_stats = mysqli_stmt_get_result($stmt_stats);
    while($row = mysqli_fetch_assoc($result_stats)){
        $stats['total'] += $row['count'];
        if(in_array($row['status'], ['Pending Advisor', 'Pending HOD'])) $stats['pending'] += $row['count'];
        elseif($row['status'] == 'Approved') $stats['approved'] += $row['count'];
        elseif(in_array($row['status'], ['Rejected by Advisor', 'Rejected by HOD'])) $stats['rejected'] += $row['count'];
    }
    mysqli_stmt_close($stmt_stats);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Application History</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- JS Libraries for Export -->
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <!-- The standard plugin for creating tables in jsPDF -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

    <style>
        :root {
            --primary-brand: #4A55A2; --light-brand: #A9B4E3; --danger: #DC2626; --sidebar-bg: #111827; --sidebar-text: #9ca3af; --sidebar-text-hover: #ffffff; --content-bg-end: #f4f7ff;
            --primary: #4A55A2; --primary-hover: #3e4a8f; --secondary: #6c757d; --success: #28a745; --danger-content: #dc3545; --warning: #ffc107;
            --card-shadow: 0 4px 20px rgba(0, 0, 0, 0.08); --card-radius: 16px; --transition: all 0.3s ease;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Poppins', sans-serif; background-color: var(--content-bg-end); }
        .dashboard-wrapper { display: grid; grid-template-columns: 260px 1fr; min-height: 100vh; }
        .dashboard-main { grid-column: 2 / -1; background-color: var(--content-bg-end); padding: 2.5rem; }
        .dashboard-sidebar {
            background-color: var(--sidebar-bg); color: var(--sidebar-text); display: flex; flex-direction: column; padding: 1.5rem; position: fixed; height: 100%; width: 260px; z-index: 10; border-right: 1px solid rgba(255, 255, 255, 0.1);
        }
        .sidebar-nav-container { flex-grow: 1; overflow-y: auto; margin-top: 1rem; padding-right: 10px; }
        .sidebar-nav-container::-webkit-scrollbar { width: 6px; }
        .sidebar-nav-container::-webkit-scrollbar-track { background: transparent; }
        .sidebar-nav-container::-webkit-scrollbar-thumb { background-color: #4b5563; border-radius: 6px; }
        .sidebar-header { display: flex; align-items: center; gap: 1rem; padding-bottom: 1.5rem; margin-bottom: 1.5rem; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        .sidebar-header .logo-icon { font-size: 1.8rem; color: var(--primary-brand); }
        .sidebar-header h2 { font-size: 1.25rem; font-weight: 600; color: #fff; margin: 0; }
        .user-profile { text-align: center; }
        .user-profile .avatar { width: 80px; height: 80px; border-radius: 50%; background-color: var(--light-brand); color: var(--primary-brand); display: inline-flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: 600; margin-bottom: 1rem; border: 3px solid var(--primary-brand); }
        .user-profile h3 { color: #fff; font-size: 1.1rem; font-weight: 500; margin: 0; }
        .user-profile p { font-size: 0.85rem; color: var(--light-brand); }
        .sidebar-nav { list-style: none; padding:0; }
        .sidebar-nav li a { display: flex; align-items: center; gap: 0.8rem; padding: 0.8rem 1rem; text-decoration: none; color: var(--sidebar-text); border-radius: 8px; transition: all 0.2s ease-in-out; font-weight: 500; }
        .sidebar-nav li a:hover, .sidebar-nav li a.active { background-color: var(--primary-brand); color: var(--sidebar-text-hover); }
        .sidebar-nav li a i { width: 20px; text-align: center; }
        .sidebar-footer { padding-top: 1.5rem; border-top: 1px solid rgba(255, 255, 255, 0.1); }
        .sidebar-footer .sidebar-nav li a:hover { background-color: var(--danger); }
        .history-container { max-width: 100%; margin: 0; padding: 30px; background: white; border-radius: var(--card-radius); box-shadow: var(--card-shadow); font-family: 'Inter', sans-serif; color: #2d3748; line-height: 1.6; }
        .header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px; padding-bottom: 25px; margin-bottom: 30px; border-bottom: 1px solid #e2e8f0; }
        .header h1 { font-size: 28px; font-weight: 700; color: var(--primary); display: flex; align-items: center; gap: 12px; }
        .controls { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 20px; margin-bottom: 30px; }
        .filters { display: flex; flex-wrap: wrap; gap: 10px; }
        .filter-btn { padding: 10px 20px; border-radius: 50px; font-weight: 500; font-size: 14px; cursor: pointer; transition: var(--transition); border: 1px solid #e2e8f0; background: white; display: flex; align-items: center; gap: 8px; }
        .filter-btn:hover { background: #f8f9ff; transform: translateY(-2px); }
        .filter-btn.active { background: var(--primary); color: white; border-color: var(--primary); box-shadow: 0 4px 12px rgba(67, 97, 238, 0.2); }
        .export-options { display: flex; gap: 12px; }
        .export-btn { padding: 10px 20px; border-radius: 50px; font-weight: 600; font-size: 14px; cursor: pointer; transition: var(--transition); display: flex; align-items: center; gap: 8px; border: none; }
        .export-btn:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); }
        .excel-btn { background: linear-gradient(135deg, #21d370 0%, #10b45b 100%); color: white; }
        .pdf-btn { background: linear-gradient(135deg, #ff6b6b 0%, #f03e3e 100%); color: white; }
        .stats-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05); display: flex; flex-direction: column; border-top: 4px solid; transition: var(--transition); }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08); }
        .stat-card.total { border-color: var(--primary); } .stat-card.pending { border-color: var(--warning); } .stat-card.approved { border-color: var(--success); } .stat-card.rejected { border-color: var(--danger-content); }
        .stat-value { font-size: 32px; font-weight: 700; margin: 10px 0; }
        .stat-label { font-size: 14px; color: var(--secondary); display: flex; align-items: center; gap: 8px; }
        .table-container { overflow-x: auto; border-radius: 12px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05); margin-bottom: 30px; background: white; }
        table { width: 100%; border-collapse: collapse; font-size: 15px; }
        thead { background: #f1f5ff; }
        th { padding: 16px 20px; text-align: left; font-weight: 600; color: var(--primary); text-transform: uppercase; font-size: 13px; letter-spacing: 0.5px; }
        tbody tr { border-top: 1px solid #e2e8f0; transition: var(--transition); }
        tbody tr:hover { background: #f8faff; }
        td { padding: 16px 20px; color: #4a5568; vertical-align: middle; }
        .status { display: inline-block; padding: 6px 14px; border-radius: 50px; font-size: 13px; font-weight: 600; }
        .status-pending { background: rgba(255, 193, 7, 0.15); color: #b37c00; }
        .status-approved { background: rgba(40, 167, 69, 0.15); color: #1e7e34; }
        .status-rejected { background: rgba(220, 53, 69, 0.15); color: #bd2130; }
        .action-btn-group { display: flex; align-items: center; gap: 8px; }
        .action-btn { padding: 8px 16px; border-radius: 8px; font-weight: 500; font-size: 14px; cursor: pointer; transition: var(--transition); border: 1px solid #e2e8f0; background: white; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; color: var(--primary); }
        .action-btn:hover { background: var(--primary); color: white; border-color: var(--primary); }
        .chat-btn { background-color: #0891b2; color: white; border-color: #0891b2; }
        .chat-btn:hover { background-color: #0e7490; }
        .unread-indicator { display: none; width: 10px; height: 10px; background-color: #ef4444; border-radius: 50%; margin-left: 8px; animation: pulse 1.5s infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }
        .empty-state { text-align: center; padding: 50px 20px; border: 2px dashed #e2e8f0; border-radius: 12px; margin: 30px 0; background: #f8faff; }
        .empty-state i { font-size: 48px; color: #cbd5e0; margin-bottom: 20px; }
        .empty-state h3 { font-size: 20px; color: #4a5568; margin-bottom: 10px; }
        .empty-state p { color: #718096; max-width: 500px; margin: 0 auto; }
    </style>
</head>
<body>

<div class="dashboard-wrapper">
    <aside class="dashboard-sidebar">
        <div>
            <div class="sidebar-header">
                <i class="fas fa-university logo-icon"></i>
                <h2>Dashboard</h2>
            </div>
            <div class="user-profile">
                <div class="avatar"><?php echo strtoupper(substr($teacher_name, 0, 1)); ?></div>
                <h3><?php echo htmlspecialchars($teacher_name); ?></h3>
                <p><?php echo htmlspecialchars($user_role); ?></p>
            </div>
        </div>
        <nav class="sidebar-nav-container">
            <ul class="sidebar-nav">
                <li><a href="teacher_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="teacher_profile.php"><i class="fas fa-user-circle"></i> Profile</a></li>
                <li><a href="teacher_leave_history.php" class="active"><i class="fas fa-history"></i> Leave History</a></li>
                <?php if (!$is_hod): ?>
                    <li><a href="teacher_view_pre_ods.php"><i class="fas fa-calendar-check"></i> Manage Pre-ODs</a></li>
                <?php endif; ?>
                <li><a href="teacher_view_post_ods.php"><i class="fas fa-award"></i> Manage Post-ODs</a></li>
                <li><a href="view_student_attendance.php"><i class="fas fa-chart-bar"></i> Student Attendance</a></li>
                <li><a href="teacher_filter_leaves.php"><i class="fas fa-search"></i> Advanced Search</a></li>
            </ul>
        </nav>
        <div class="sidebar-footer">
            <ul class="sidebar-nav">
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>
    </aside>

    <main class="dashboard-main">
        <div class="history-container">
            <div class="header">
                <h1><i class="fas fa-history"></i><?php echo htmlspecialchars($history_title); ?></h1>
            </div>

            <div class="controls">
                <div class="filters">
                    <button class="filter-btn <?php echo $current_filter === 'all' ? 'active' : ''; ?>" onclick="setFilter('all')"><i class="fas fa-list"></i> All</button>
                    <button class="filter-btn <?php echo $current_filter === 'pending' ? 'active' : ''; ?>" onclick="setFilter('pending')"><i class="fas fa-clock"></i> Pending</button>
                    <button class="filter-btn <?php echo $current_filter === 'approved' ? 'active' : ''; ?>" onclick="setFilter('approved')"><i class="fas fa-check-circle"></i> Approved</button>
                    <button class="filter-btn <?php echo $current_filter === 'rejected' ? 'active' : ''; ?>" onclick="setFilter('rejected')"><i class="fas fa-times-circle"></i> Rejected</button>
                </div>
                <div class="export-options">
                    <button class="export-btn excel-btn" onclick="exportToExcel()"><i class="fas fa-file-excel"></i> Excel</button>
                    <button class="export-btn pdf-btn" onclick="generatePDF()"><i class="fas fa-file-pdf"></i> PDF</button>
                </div>
            </div>

            <div class="stats-container">
                <div class="stat-card total"><div class="stat-label"><i class="fas fa-file-alt"></i> Total</div><div class="stat-value"><?php echo $stats['total']; ?></div></div>
                <div class="stat-card pending"><div class="stat-label"><i class="fas fa-clock"></i> Pending</div><div class="stat-value"><?php echo $stats['pending']; ?></div></div>
                <div class="stat-card approved"><div class="stat-label"><i class="fas fa-check-circle"></i> Approved</div><div class="stat-value"><?php echo $stats['approved']; ?></div></div>
                <div class="stat-card rejected"><div class="stat-label"><i class="fas fa-times-circle"></i> Rejected</div><div class="stat-value"><?php echo $stats['rejected']; ?></div></div>
            </div>

            <?php if (!empty($all_applications_history)): ?>
                <div class="table-container">
                    <table id="history-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Roll No.</th>
                                <th>Department</th> <!-- FIXED: Added Department column -->
                                <th>Leave Dates</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($all_applications_history as $app): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($app['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($app['roll_number']); ?></td>
                                <td><?php echo htmlspecialchars($app['department']); ?></td> <!-- FIXED: Added Department data -->
                                <td><?php echo date("d M, Y", strtotime($app['start_date'])) . " - " . date("d M, Y", strtotime($app['end_date'])); ?></td>
                                <td>
                                    <?php
                                        $status_class = '';
                                        if (in_array($app['status'], ['Pending Advisor', 'Pending HOD'])) $status_class = 'status-pending';
                                        elseif ($app['status'] === 'Approved') $status_class = 'status-approved';
                                        else $status_class = 'status-rejected';
                                    ?>
                                    <span class="status <?php echo $status_class; ?>"><?php echo htmlspecialchars($app['status']); ?></span>
                                </td>
                                <td>
                                    <div class="action-btn-group">
                                        <a href="view_leave_detail.php?id=<?php echo $app['id']; ?>" class="action-btn">
                                            <i class="fas fa-eye"></i> Details
                                        </a>
                                        <?php if (in_array($app['status'], ['Pending Advisor', 'Pending HOD'])): ?>
                                            <button class="action-btn chat-btn open-chat-btn" data-leave-id="<?php echo $app['id']; ?>">
                                                <i class="fas fa-comments"></i> Chat
                                                <span class="unread-indicator"></span>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-file-alt"></i>
                    <h3>No Leave Applications Found</h3>
                    <p>There are no leave applications matching the "<?php echo htmlspecialchars($current_filter); ?>" filter.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php
    if (file_exists(__DIR__ . '/partials/chat_modal.php')) {
        include __DIR__ . '/partials/chat_modal.php';
    } else {
        echo '<!-- Chat modal partial not found. Please create partials/chat_modal.php -->';
    }
?>

<script>
    function setFilter(filter) {
        window.location.href = `teacher_leave_history.php?status_filter=${filter}`;
    }

    /**
     * ---- REVISED: EXCEL EXPORT FUNCTION ----
     * Exports a well-formatted Excel file by setting column widths.
     */
    function exportToExcel() {
        const table = document.getElementById('history-table');
        if (!table) {
            alert('Could not find the history table to export.');
            return;
        }

        // 1. Extract headers (skipping 'Actions')
        const headers = [];
        table.querySelectorAll('thead th').forEach(th => {
            if (th.textContent.trim().toLowerCase() !== 'actions') {
                headers.push(th.textContent.trim());
            }
        });

        // 2. Extract data into an array of objects
        const data = [];
        table.querySelectorAll('tbody tr').forEach(row => {
            const rowData = {};
            const cells = row.querySelectorAll('td');
            for (let i = 0; i < headers.length; i++) {
                rowData[headers[i]] = cells[i].innerText.trim();
            }
            data.push(rowData);
        });

        // 3. Create a worksheet and set column widths for proper alignment
        const ws = XLSX.utils.json_to_sheet(data);
        const colWidths = [
            { wch: 25 }, // Student
            { wch: 15 }, // Roll No.
            { wch: 12 }, // Department
            { wch: 30 }, // Leave Dates
            { wch: 20 }  // Status
        ];
        ws['!cols'] = colWidths;

        // 4. Create a workbook and trigger the download
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, "Leave History");
        XLSX.writeFile(wb, "Leave_Application_History.xlsx");
    }

    /**
     * ---- REVISED: PDF GENERATION FUNCTION ----
     * Generates a professional PDF report that matches the user's image.
     */
    function generatePDF() {
        const { jsPDF } = window.jspdf;
        // Check if autoTable is available, if not, alert the user.
        if (typeof jsPDF.API.autoTable !== 'function') {
            alert("Error: The jspdf-autotable library is not loaded. Cannot generate PDF.");
            return;
        }
        const doc = new jsPDF();

        // --- Get dynamic info from PHP for the report header/footer ---
        const pdfInfo = {
            teacherName: '<?php echo addslashes($teacher_name); ?>',
            filter: '<?php echo ucfirst(htmlspecialchars($current_filter)); ?>',
            totalRecords: <?php echo $stats['total']; ?>
        };

        // --- Helper to format date and time ---
        function getFormattedDateTime() {
            const now = new Date();
            const date = now.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
            const time = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });
            return { date, time, full: `${date} ${time}` };
        }
        const genDateTime = getFormattedDateTime();

        // --- Extract table data from HTML ---
        const table = document.getElementById('history-table');
        const head = [];
        table.querySelectorAll('thead th').forEach(th => {
            if (th.innerText.trim().toLowerCase() !== 'actions') {
                head.push(th.innerText.trim());
            }
        });

        const body = [];
        table.querySelectorAll('tbody tr').forEach(row => {
            const rowData = [];
            const cells = row.querySelectorAll('td');
            for (let i = 0; i < cells.length - 1; i++) { // Loop until the 'Actions' cell
                rowData.push(cells[i].innerText.trim());
            }
            body.push(rowData);
        });

        // --- Generate the PDF using autoTable ---
        doc.autoTable({
            head: [head],
            body: body,
            startY: 45, // Y position to start table, leaving space for header
            theme: 'grid',
            headStyles: {
                fillColor: [74, 85, 162], // --primary color #4A55A2
                textColor: [255, 255, 255],
                fontStyle: 'bold'
            },
            // This function adds the header and footer to every page
            didDrawPage: function (data) {
                // Header
                doc.setFont('helvetica', 'bold');
                doc.setFontSize(22);
                doc.setTextColor(74, 85, 162);
                doc.text('Advisee Leave History', doc.internal.pageSize.getWidth() / 2, 20, { align: 'center' });

                doc.setFont('helvetica', 'normal');
                doc.setFontSize(10);
                doc.setTextColor(100, 116, 139); // Grayish text
                doc.text(`Generated on ${genDateTime.full} by ${pdfInfo.teacherName}`, doc.internal.pageSize.getWidth() / 2, 28, { align: 'center' });
                doc.text(`Filter: ${pdfInfo.filter}`, doc.internal.pageSize.getWidth() / 2, 33, { align: 'center' });

                // Footer
                doc.setFontSize(9);
                const footerText = `${genDateTime.date}, ${genDateTime.time} | Total Records: ${pdfInfo.totalRecords}`;
                doc.text(footerText, doc.internal.pageSize.getWidth() / 2, doc.internal.pageSize.getHeight() - 15, { align: 'center' });
            }
        });

        // --- Save the generated PDF ---
        doc.save("Leave_Application_History.pdf");
    }

    document.addEventListener('DOMContentLoaded', function() {
        const chatModal = document.getElementById('chat-modal');
        if (!chatModal) {
            console.error("Chat system disabled: #chat-modal element not found.");
            return; // Stop if the modal isn't on the page
        }

        const chatContainer = document.getElementById('chat-messages-container');
        const chatForm = document.getElementById('chat-send-form');
        const chatLeaveIdInput = document.getElementById('chat-leave-id-input');
        const closeChatBtn = document.getElementById('chat-close-btn');
        const messageInput = document.getElementById('chat-message-input');

        // --- Pusher Setup ---
        const PUSHER_APP_KEY = '<?php echo defined("PUSHER_APP_KEY") ? PUSHER_APP_KEY : ""; ?>';
        const PUSHER_APP_CLUSTER = '<?php echo defined("PUSHER_APP_CLUSTER") ? PUSHER_APP_CLUSTER : ""; ?>';
        const SESSION_USER_ID = <?php echo json_encode($_SESSION['id']); ?>;
        const SESSION_USER_TYPE = <?php echo json_encode($_SESSION['user_type']); ?>;

        if (!PUSHER_APP_KEY || !PUSHER_APP_CLUSTER) {
            console.error("Pusher constants are not defined in config.php. Chat will not be real-time.");
            return;
        }

        let pusher = new Pusher(PUSHER_APP_KEY, {
            cluster: PUSHER_APP_CLUSTER,
            encrypted: true
        });
        let currentChannel = null;

        // --- Chat Event Listeners ---
        document.querySelectorAll('.open-chat-btn').forEach(button => {
            button.addEventListener('click', function() {
                const leaveId = this.dataset.leaveId;
                chatLeaveIdInput.value = leaveId;
                chatContainer.innerHTML = '<div class="chat-loading" style="text-align: center; padding: 20px;">Loading messages...</div>';
                chatModal.style.display = 'flex';

                const indicator = this.querySelector('.unread-indicator');
                if (indicator) indicator.style.display = 'none';

                fetch(`chat/fetch_messages.php?leave_id=${leaveId}`)
                    .then(response => response.text())
                    .then(html => {
                        chatContainer.innerHTML = html;
                        chatContainer.scrollTop = chatContainer.scrollHeight;
                    }).catch(err => {
                        chatContainer.innerHTML = '<div class="chat-error" style="text-align: center; padding: 20px; color: red;">Could not load messages.</div>';
                    });

                if (currentChannel) {
                    pusher.unsubscribe(currentChannel);
                }
                currentChannel = `leave-chat-${leaveId}`;
                const channel = pusher.subscribe(currentChannel);
                channel.bind('new-message', function(data) {
                    if (data.sender_id != SESSION_USER_ID || data.sender_type !== SESSION_USER_TYPE) {
                        chatContainer.innerHTML += data.html;
                        chatContainer.scrollTop = chatContainer.scrollHeight;
                    }
                });
            });
        });

        closeChatBtn.addEventListener('click', () => {
            chatModal.style.display = 'none';
            if (currentChannel) {
                pusher.unsubscribe(currentChannel);
                currentChannel = null;
            }
        });

        chatForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const sendButton = this.querySelector('button[type="submit"]');

            if (!messageInput.value.trim()) return;

            sendButton.disabled = true;
            sendButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            fetch('chat/send_message.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    chatContainer.innerHTML += data.sent_message_html;
                    chatContainer.scrollTop = chatContainer.scrollHeight;
                    messageInput.value = '';
                } else {
                    alert('Error: ' + (data.error || 'Could not send message.'));
                }
            })
            .catch(() => alert('Network error. Please try again.'))
            .finally(() => {
                sendButton.disabled = false;
                sendButton.innerHTML = '<i class="fas fa-paper-plane"></i>';
                messageInput.focus();
            });
        });

        function checkUnreadMessages() {
            fetch('chat/check_unread.php')
                .then(response => response.json())
                .then(data => {
                    document.querySelectorAll('.unread-indicator').forEach(ind => ind.style.display = 'none');
                    if (data && data.length > 0) {
                        data.forEach(unread => {
                            const button = document.querySelector(`.open-chat-btn[data-leave-id='${unread.leave_application_id}']`);
                            if (button) {
                                const indicator = button.querySelector('.unread-indicator');
                                if(indicator) indicator.style.display = 'inline-block';
                            }
                        });
                    }
                })
                .catch(error => console.error("Error checking unread messages:", error));
        }

        checkUnreadMessages();
        setInterval(checkUnreadMessages, 30000);
    });
</script>

</body>
</html>