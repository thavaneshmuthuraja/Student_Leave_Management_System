<?php
require_once 'config.php'; // Ensures session is started and for DB access

// Security Check: Ensure the user is a logged-in teacher
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "teacher") {
    header("location: login.php?type=teacher");
    exit;
}

// Get user details from session for sidebar and content
$teacher_id = $_SESSION["id"];
$is_hod = $_SESSION['is_hod'] ?? 0;
$department = $_SESSION['department'] ?? 'N/A';
$teacher_name = $_SESSION["full_name"] ?? "Teacher";
$user_role = $is_hod ? "Head of Department" : "Faculty Advisor";

$report_title = "";
$assigned_students = [];

// Define the constant if it's not set in config.php
if (!defined('TOTAL_WORKING_DAYS')) {
    define('TOTAL_WORKING_DAYS', 90); // Default value, adjust as needed
}

// --- SQL Query Building based on Role ---
$sql_base = "SELECT id, full_name, roll_number, section FROM students";
$where_clause = "";
$params = [];
$param_types = "";

if ($is_hod) {
    $report_title = "Department Attendance Report (" . htmlspecialchars($department) . ")";
    $where_clause = " WHERE department = ? ORDER BY roll_number ASC";
    $params[] = $department;
    $param_types .= "s";
} else {
    $report_title = "Advisee Attendance Report";
    $where_clause = " WHERE faculty_advisor_id = ? ORDER BY roll_number ASC";
    $params[] = $teacher_id;
    $param_types .= "i";
}

$sql_final = $sql_base . $where_clause;

if ($stmt = mysqli_prepare($conn, $sql_final)) {
    if(!empty($params)){
        mysqli_stmt_bind_param($stmt, $param_types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $assigned_students[] = $row;
    }
    mysqli_stmt_close($stmt);
}

/**
 * Re-usable function to calculate past approved leave days for a student.
 */
function get_past_leave_days($conn, $student_id) {
    $total_leave_days = 0;
    // Assuming leave applications store number of days. If not, this logic needs adjustment.
    $sql = "SELECT SUM(DATEDIFF(end_date, start_date) + 1) as total_days FROM leave_applications WHERE student_id = ? AND status = 'Approved'";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $student_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $total_leave_days);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);
    }
    return $total_leave_days ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Attendance Report</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- JS Libraries for Exporting -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

    <!-- STYLE BLOCK 1: FOR DASHBOARD & SIDEBAR LAYOUT -->
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');

        :root {
            --primary-brand: #4A55A2; --light-brand: #A9B4E3; --danger: #DC2626; --sidebar-bg: #111827; --sidebar-text: #9ca3af; --sidebar-text-hover: #ffffff; --content-bg-end: #f8fafc;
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
        .sidebar-nav-container::-webkit-scrollbar-thumb:hover { background-color: #6b7280; }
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
    </style>

    <!-- STYLE BLOCK 2: FOR ATTENDANCE REPORT CONTENT -->
    <style>
        :root {
            --att-high: #16a34a; --att-medium: #f59e0b; --att-low: #dc2626;
            --text-primary: #1f2937; --text-secondary: #6b7280; --border-color: #e5e7eb;
        }
        .report-container { background: #fff; padding: 2.5rem; border-radius: 16px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06); }
        .report-header { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); }
        .report-header h1 { font-size: 2rem; font-weight: 700; color: var(--text-primary); margin: 0; }
        .report-header p { color: var(--text-secondary); margin-top: 0.5rem; font-size: 1rem; }
        .export-options { display: flex; gap: 1rem; margin-top: 0.5rem;}
        .export-btn { padding: 0.6rem 1.2rem; border-radius: 50px; font-weight: 600; font-size: 14px; cursor: pointer; transition: all 0.3s ease; display: flex; align-items: center; gap: 8px; border: none; }
        .export-btn:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); }
        .excel-btn { background: linear-gradient(135deg, #21d370 0%, #10b45b 100%); color: white; }
        .pdf-btn { background: linear-gradient(135deg, #ff6b6b 0%, #f03e3e 100%); color: white; }

        .attendance-table { width: 100%; border-collapse: collapse; }
        .attendance-table th, .attendance-table td { padding: 1rem 1.5rem; text-align: left; vertical-align: middle; }
        .attendance-table thead th {
            background-color: #f9fafb; font-weight: 600; font-size: 0.8rem; text-transform: uppercase;
            letter-spacing: 0.5px; color: var(--text-secondary); border-bottom: 2px solid var(--border-color);
        }
        .attendance-table tbody tr { border-bottom: 1px solid var(--border-color); }
        .attendance-table tbody tr:last-child { border-bottom: none; }
        .attendance-table tbody tr:hover { background-color: #f9fafb; }

        .student-info .name { font-weight: 600; color: var(--text-primary); }
        .student-info .roll { font-size: 0.875rem; color: var(--text-secondary); }

        .attendance-cell { font-weight: 600; text-align: center; font-size: 1rem; }
        .att-high { color: var(--att-high); }
        .att-medium { color: var(--att-medium); }
        .att-low { color: var(--att-low); }

        .empty-state { text-align: center; padding: 4rem; color: var(--text-secondary); }
        .empty-state i { font-size: 3rem; color: var(--primary-brand); margin-bottom: 1rem; }
    </style>
</head>
<body>

<div class="dashboard-wrapper">
    <aside class="dashboard-sidebar">
        <!-- Sidebar content... -->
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
                <li><a href="teacher_leave_history.php"><i class="fas fa-history"></i> Leave History</a></li>
                <?php if (!$is_hod): ?>
                    <li><a href="teacher_view_pre_ods.php"><i class="fas fa-calendar-check"></i> Manage Pre-ODs</a></li>
                <?php endif; ?>
                <li><a href="teacher_view_post_ods.php"><i class="fas fa-award"></i> Manage Post-ODs</a></li>
                <li><a href="view_student_attendance.php" class="active"><i class="fas fa-chart-bar"></i> Student Attendance</a></li>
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
        <div class="report-container">
            <div class="report-header">
                <div>
                    <h1><?php echo htmlspecialchars($report_title); ?></h1>
                    <p>The following report is based on a total of <strong><?php echo TOTAL_WORKING_DAYS; ?></strong> working days.</p>
                </div>
                <!-- ADDED EXPORT BUTTONS -->
                <div class="export-options">
                    <button class="export-btn excel-btn" onclick="exportToExcel()"><i class="fas fa-file-excel"></i> Excel</button>
                    <button class="export-btn pdf-btn" onclick="generatePDF()"><i class="fas fa-file-pdf"></i> PDF</button>
                </div>
            </div>

            <?php if (!empty($assigned_students)): ?>
                <table class="attendance-table" id="attendance-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Section</th>
                            <th style="text-align: center;">Total Working Days</th>
                            <th style="text-align: center;">Approved Leave Days</th>
                            <th style="text-align: center;">Days Present</th>
                            <th style="text-align: center;">Attendance %</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($assigned_students as $student): ?>
                            <?php
                                // Calculate attendance for each student
                                $leave_days = get_past_leave_days($conn, $student['id']);
                                $days_present = TOTAL_WORKING_DAYS - $leave_days;
                                $percentage = (TOTAL_WORKING_DAYS > 0) ? ($days_present / TOTAL_WORKING_DAYS) * 100 : 0;

                                // Determine color-coding class
                                $att_class = 'att-high';
                                if ($percentage < 75) $att_class = 'att-low';
                                elseif ($percentage < 85) $att_class = 'att-medium';
                            ?>
                            <tr>
                                <td>
                                    <div class="student-info">
                                        <div class="name"><?php echo htmlspecialchars($student['full_name']); ?></div>
                                        <div class="roll"><?php echo htmlspecialchars($student['roll_number']); ?></div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($student['section']); ?></td>
                                <td style="text-align: center;"><?php echo TOTAL_WORKING_DAYS; ?></td>
                                <td style="text-align: center;"><?php echo htmlspecialchars($leave_days); ?></td>
                                <td style="text-align: center; font-weight: 600;"><?php echo htmlspecialchars($days_present); ?></td>
                                <td class="attendance-cell <?php echo $att_class; ?>">
                                    <?php echo number_format($percentage, 1); ?>%
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-users-slash"></i>
                    <h3>No Students Found</h3>
                    <p>
                        <?php echo $is_hod ? 'There are no students listed in your department.' : 'There are no students currently assigned to you as a Faculty Advisor.'; ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- JAVASCRIPT FOR EXPORTING -->
<script>
    /**
     * Generates a well-formatted Excel file from the attendance table.
     */
    function exportToExcel() {
        const table = document.getElementById('attendance-table');
        if (!table) return alert('Attendance table not found!');

        const data = [];
        // Use a standard for-loop to easily access the header and rows
        for (let i = 0; i < table.rows.length; i++) {
            const row = table.rows[i];
            const rowData = {};
            if (i === 0) { // Header row
                rowData['Student'] = row.cells[0].innerText;
                rowData['Section'] = row.cells[1].innerText;
                rowData['Working Days'] = row.cells[2].innerText;
                rowData['Leave Days'] = row.cells[3].innerText;
                rowData['Days Present'] = row.cells[4].innerText;
                rowData['Attendance %'] = row.cells[5].innerText;
            } else { // Body rows
                // Combine student name and roll number for a clean single entry
                const name = row.querySelector('.student-info .name').innerText;
                const roll = row.querySelector('.student-info .roll').innerText;
                rowData['Student'] = `${name} (${roll})`;
                
                rowData['Section'] = row.cells[1].innerText;
                rowData['Working Days'] = row.cells[2].innerText;
                rowData['Leave Days'] = row.cells[3].innerText;
                rowData['Days Present'] = row.cells[4].innerText;
                rowData['Attendance %'] = row.cells[5].innerText;
            }
            data.push(rowData);
        }

        const ws = XLSX.utils.json_to_sheet(data, { skipHeader: true });
        
        // Set column widths for better alignment
        ws['!cols'] = [
            { wch: 30 }, // Student (Name + Roll)
            { wch: 10 }, // Section
            { wch: 18 }, // Working Days
            { wch: 18 }, // Leave Days
            { wch: 15 }, // Days Present
            { wch: 15 }  // Attendance %
        ];

        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, 'Attendance Report');
        XLSX.writeFile(wb, 'Student_Attendance_Report.xlsx');
    }

    /**
     * Generates a professional PDF document from the attendance table.
     */
    function generatePDF() {
        const { jsPDF } = window.jspdf;
        if (typeof jsPDF.API.autoTable !== 'function') {
            return alert('jspdf-autotable library not found, cannot generate PDF.');
        }
        const doc = new jsPDF();
        
        const reportTitle = document.querySelector('.report-header h1').innerText;
        const subTitle = document.querySelector('.report-header p').innerText;
        const totalStudents = document.querySelectorAll('#attendance-table tbody tr').length;
        const generationDate = new Date().toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });

        // Extract table headers
        const head = [];
        document.querySelectorAll('#attendance-table thead th').forEach(th => head.push(th.innerText));

        // Extract table body, formatting the student cell
        const body = [];
        document.querySelectorAll('#attendance-table tbody tr').forEach(tr => {
            const rowData = [];
            const name = tr.querySelector('.student-info .name').innerText;
            const roll = tr.querySelector('.student-info .roll').innerText;
            rowData.push(`${name}\n${roll}`); // Use newline for PDF formatting
            
            // Add remaining cells
            for (let i = 1; i < tr.cells.length; i++) {
                rowData.push(tr.cells[i].innerText);
            }
            body.push(rowData);
        });

        doc.autoTable({
            head: [head],
            body: body,
            startY: 38,
            theme: 'grid',
            headStyles: {
                fillColor: [74, 85, 162], // --primary-brand color
                textColor: 255,
                fontStyle: 'bold'
            },
            styles: {
                cellPadding: 2.5,
                fontSize: 9
            },
            columnStyles: {
                0: { cellWidth: 'auto' },
                2: { halign: 'center' },
                3: { halign: 'center' },
                4: { halign: 'center' },
                5: { halign: 'center' }
            },
            didDrawPage: function(data) {
                // Report Header
                doc.setFont('helvetica', 'bold');
                doc.setFontSize(20);
                doc.setTextColor(40);
                doc.text(reportTitle, 14, 20);

                doc.setFont('helvetica', 'normal');
                doc.setFontSize(10);
                doc.text(subTitle, 14, 28);
                
                // Report Footer
                doc.setFontSize(9);
                const footerText = `Generated on: ${generationDate} | Total Students: ${totalStudents}`;
                doc.text(footerText, 14, doc.internal.pageSize.getHeight() - 10);
            }
        });

        doc.save('Student_Attendance_Report.pdf');
    }
</script>

</body>
</html>