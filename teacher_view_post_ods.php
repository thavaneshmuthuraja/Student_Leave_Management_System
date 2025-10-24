<?php
require_once 'config.php';

// Security Check: User must be a logged-in teacher
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "teacher") {
    header("location: login.php?type=teacher");
    exit;
}
$teacher_id = $_SESSION["id"];
$is_hod = $_SESSION['is_hod'] ?? 0;
$teacher_name = $_SESSION['full_name'] ?? 'Teacher';

// --- Filtering Logic ---
// Default view is 'Pending Advisor' for advisors, or 'Pending HOD' for HODs
$default_status = $is_hod ? 'Pending HOD' : 'Pending Advisor';
$filter_status = $_GET['status'] ?? $default_status;

// --- DYNAMIC SQL Query Construction ---
// This query now handles both management views and history views
$applications = [];
$sql = "SELECT 
            post.id, post.status, post.student_remarks, post.advisor_remarks, post.hod_remarks, post.document_path AS post_od_document,
            post.claimed_event_name,
            pre.pre_od_date, pre.reason AS pre_od_reason,
            s.full_name AS student_name, s.roll_number
        FROM post_od_applications post
        JOIN pre_od_applications pre ON post.pre_od_id = pre.id
        JOIN students s ON post.student_id = s.id
        WHERE ";

$params = [];
$types = "";

// The WHERE clause is built based on the teacher's role (HOD or Advisor)
if ($is_hod) {
    $sql .= "post.hod_id = ?";
    $params[] = $teacher_id;
    $types .= "i";
} else {
    $sql .= "post.faculty_advisor_id = ?";
    $params[] = $teacher_id;
    $types .= "i";
}

// If a specific status is chosen (not 'All'), add it to the query
if ($filter_status !== 'All') {
    $sql .= " AND post.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

$sql .= " ORDER BY pre.pre_od_date DESC, post.id DESC";

if ($stmt = mysqli_prepare($conn, $sql)) {
    // Dynamically bind parameters based on what was added to the query
    if (!empty($types)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $applications[] = $row;
    }
    mysqli_stmt_close($stmt);
} else {
    // Handle SQL error
    die("Error preparing the SQL statement: " . mysqli_error($conn));
}

// Helper function to create status pills
function getStatusPill($status) {
    $class = 'status-default'; // Default style
    switch ($status) {
        case 'Pending Advisor': $class = 'status-pending'; break;
        case 'Pending HOD': $class = 'status-pending-hod'; break;
        case 'Approved': $class = 'status-success'; break;
        case 'Rejected': $class = 'status-danger'; break;
    }
    return "<span class='status-pill $class'>" . htmlspecialchars($status) . "</span>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage & View Post-OD Claims</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
     <style>
        /* === ROOT VARIABLES === */
        :root {
            /* Primary Brand Colors */
            --primary-brand: #2563eb;
            --primary-light: #dbeafe;
            --primary-dark: #1d4ed8;
            --primary-hover: #3b82f6;
            
            /* Success Colors */
            --success: #059669;
            --success-bg: #d1fae5;
            --success-light: #ecfdf5;
            --success-dark: #047857;
            
            /* Danger Colors */
            --danger: #dc2626;
            --danger-bg: #fecaca;
            --danger-light: #fef2f2;
            --danger-dark: #b91c1c;
            
            /* Warning Colors */
            --warning: #d97706;
            --warning-bg: #fed7aa;
            --warning-light: #fef3e2;
            --warning-dark: #b45309;
            
            /* Pending Colors */
            --pending: #7c2d12;
            --pending-bg: #fed7aa;
            --pending-light: #fef7ed;
            
            /* Info Colors */
            --info: #2563eb;
            --info-bg: #dbeafe;
            --info-light: #eff6ff;
            
            /* Neutral Colors */
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --gray-900: #111827;
            
            /* Background Colors */
            --bg-main: #f8fafc;
            --bg-card: #ffffff;
            --bg-secondary: #f1f5f9;
            --bg-hover: #f8fafc;
            
            /* Text Colors */
            --text-primary: #0f172a;
            --text-secondary: #64748b;
            --text-muted: #94a3b8;
            
            /* Border Colors */
            --border-light: #e2e8f0;
            --border-medium: #cbd5e1;
            --border-dark: #94a3b8;
            
            /* Shadow */
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-base: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
            
            /* Transitions */
            --transition-fast: 0.15s ease-in-out;
            --transition-base: 0.2s ease-in-out;
            --transition-slow: 0.3s ease-in-out;
            
            /* Border Radius */
            --radius-sm: 0.375rem;
            --radius-base: 0.5rem;
            --radius-md: 0.75rem;
            --radius-lg: 1rem;
            --radius-xl: 1.5rem;
            --radius-full: 9999px;
        }

        /* === RESET & BASE STYLES === */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, var(--bg-main) 0%, #e2e8f0 100%);
            color: var(--text-primary);
            line-height: 1.6;
            min-height: 100vh;
            font-size: 0.875rem;
        }

        /* === LAYOUT === */
        .page-wrapper {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem 1rem;
            min-height: 100vh;
        }

        .page-header {
            margin-bottom: 2rem;
            background: linear-gradient(135deg, var(--primary-brand) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 2.5rem;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="80" cy="20" r="30" fill="rgba(255,255,255,0.1)"/><circle cx="40" cy="70" r="20" fill="rgba(255,255,255,0.05)"/></svg>') no-repeat;
            background-size: cover;
            opacity: 0.6;
        }

        .page-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
        }

        .page-header p {
            font-size: 1.125rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
            margin: 0;
        }

        /* === FILTER BAR === */
        .filter-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            background: var(--bg-card);
            padding: 1rem;
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-light);
            margin-bottom: 2rem;
            box-shadow: var(--shadow-sm);
        }

        .filter-link {
            padding: 0.75rem 1.25rem;
            text-decoration: none;
            color: var(--text-secondary);
            font-weight: 500;
            border-radius: var(--radius-base);
            transition: all var(--transition-base);
            position: relative;
            border: 1px solid transparent;
            font-size: 0.875rem;
        }

        .filter-link:hover {
            background-color: var(--bg-hover);
            color: var(--primary-brand);
            transform: translateY(-1px);
            box-shadow: var(--shadow-sm);
        }

        .filter-link.active {
            background: linear-gradient(135deg, var(--primary-brand) 0%, var(--primary-hover) 100%);
            color: white;
            border-color: var(--primary-dark);
            box-shadow: var(--shadow-md);
            font-weight: 600;
        }

        .filter-link.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 50%;
            transform: translateX(-50%);
            width: 6px;
            height: 6px;
            background: white;
            border-radius: var(--radius-full);
        }

        /* === CONTENT CARD === */
        .content-card {
            background: var(--bg-card);
            border: 1px solid var(--border-light);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-base);
            overflow: hidden;
            backdrop-filter: blur(10px);
            position: relative;
        }

        .content-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-brand) 0%, var(--primary-hover) 50%, var(--info) 100%);
        }

        /* === BULK ACTION BAR === */
        .bulk-action-bar {
            padding: 1.5rem;
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--bg-card) 100%);
            border-bottom: 1px solid var(--border-light);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        /* === DATA TABLE === */
        .data-table-wrapper {
            overflow-x: auto;
            scrollbar-width: thin;
            scrollbar-color: var(--gray-300) var(--gray-100);
        }

        .data-table-wrapper::-webkit-scrollbar {
            height: 8px;
        }

        .data-table-wrapper::-webkit-scrollbar-track {
            background: var(--gray-100);
            border-radius: var(--radius-base);
        }

        .data-table-wrapper::-webkit-scrollbar-thumb {
            background: var(--gray-300);
            border-radius: var(--radius-base);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
        }

        .data-table th {
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--bg-secondary) 100%);
            padding: 1.25rem 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-secondary);
            border-bottom: 2px solid var(--border-light);
            white-space: nowrap;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .data-table td {
            padding: 1.25rem 1rem;
            border-bottom: 1px solid var(--border-light);
            vertical-align: top;
            transition: background-color var(--transition-fast);
        }

        .data-table tbody tr:hover {
            background-color: var(--bg-hover);
        }

        .data-table tr:last-child td {
            border-bottom: none;
        }

        /* === TABLE CONTENT STYLES === */
        .student-name {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        .student-roll {
            font-size: 0.8rem;
            color: var(--text-muted);
            font-weight: 400;
        }

        .event-date {
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
        }

        .claimed-event {
            font-weight: 500;
            color: var(--primary-brand);
            font-size: 0.8rem;
            padding: 0.25rem 0.5rem;
            background: var(--primary-light);
            border-radius: var(--radius-sm);
            display: inline-block;
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .remarks-text {
            font-style: italic;
            color: var(--text-secondary);
            font-size: 0.8rem;
            margin-top: 0.5rem;
            max-width: 250px;
            line-height: 1.4;
            padding: 0.5rem;
            background: var(--gray-50);
            border-radius: var(--radius-sm);
            border-left: 3px solid var(--info);
        }

        .remarks-text strong {
            color: var(--text-primary);
            font-style: normal;
            display: block;
            margin-bottom: 0.25rem;
        }

        /* === STATUS PILLS === */
        .status-pill {
            display: inline-flex;
            align-items: center;
            padding: 0.375rem 0.875rem;
            border-radius: var(--radius-full);
            font-weight: 600;
            font-size: 0.75rem;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 0.025em;
            border: 1px solid transparent;
            position: relative;
            min-width: 80px;
            justify-content: center;
        }

        .status-pill::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: var(--radius-full);
            margin-right: 0.5rem;
        }

        .status-success {
            background: linear-gradient(135deg, var(--success-bg) 0%, var(--success-light) 100%);
            color: var(--success-dark);
            border-color: var(--success);
        }

        .status-success::before {
            background: var(--success);
        }

        .status-danger {
            background: linear-gradient(135deg, var(--danger-bg) 0%, var(--danger-light) 100%);
            color: var(--danger-dark);
            border-color: var(--danger);
        }

        .status-danger::before {
            background: var(--danger);
        }

        .status-pending {
            background: linear-gradient(135deg, var(--warning-bg) 0%, var(--warning-light) 100%);
            color: var(--warning-dark);
            border-color: var(--warning);
        }

        .status-pending::before {
            background: var(--warning);
        }

        .status-pending-hod {
            background: linear-gradient(135deg, var(--info-bg) 0%, var(--info-light) 100%);
            color: var(--info);
            border-color: var(--info);
        }

        .status-pending-hod::before {
            background: var(--info);
        }

        .status-default {
            background: linear-gradient(135deg, var(--gray-100) 0%, var(--gray-50) 100%);
            color: var(--gray-600);
            border-color: var(--gray-300);
        }

        .status-default::before {
            background: var(--gray-400);
        }

        /* === BUTTONS === */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.25rem;
            border: 1px solid transparent;
            border-radius: var(--radius-base);
            cursor: pointer;
            font-weight: 600;
            font-size: 0.875rem;
            text-decoration: none;
            transition: all var(--transition-base);
            position: relative;
            overflow: hidden;
            background: none;
            font-family: inherit;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left var(--transition-slow);
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn:active:not(:disabled) {
            transform: translateY(0);
        }

        .btn-sm {
            padding: 0.5rem 0.875rem;
            font-size: 0.8rem;
        }

        .btn-icon-only {
            padding: 0.5rem;
            width: 2.5rem;
            height: 2.5rem;
            border-radius: var(--radius-base);
        }

        /* Button Variants */
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-brand) 0%, var(--primary-hover) 100%);
            color: white;
            border-color: var(--primary-dark);
            box-shadow: var(--shadow-sm);
        }

        .btn-primary:hover:not(:disabled) {
            background: linear-gradient(135deg, var(--primary-hover) 0%, var(--primary-dark) 100%);
            box-shadow: var(--shadow-md);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success) 0%, var(--success-dark) 100%);
            color: white;
            border-color: var(--success-dark);
            box-shadow: var(--shadow-sm);
        }

        .btn-success:hover:not(:disabled) {
            background: linear-gradient(135deg, var(--success-dark) 0%, #065f46 100%);
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--danger) 0%, var(--danger-dark) 100%);
            color: white;
            border-color: var(--danger-dark);
            box-shadow: var(--shadow-sm);
        }

        .btn-danger:hover:not(:disabled) {
            background: linear-gradient(135deg, var(--danger-dark) 0%, #991b1b 100%);
        }

        .btn-default {
            background: linear-gradient(135deg, var(--gray-100) 0%, var(--gray-200) 100%);
            color: var(--gray-700);
            border-color: var(--gray-300);
        }

        .btn-default:hover:not(:disabled) {
            background: linear-gradient(135deg, var(--gray-200) 0%, var(--gray-300) 100%);
            color: var(--gray-800);
        }

        /* === ACTION CELL === */
        .action-cell {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        /* === CHECKBOXES === */
        input[type="checkbox"] {
            width: 1.125rem;
            height: 1.125rem;
            border: 2px solid var(--gray-300);
            border-radius: var(--radius-sm);
            cursor: pointer;
            position: relative;
            transition: all var(--transition-base);
            background: white;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
        }

        input[type="checkbox"]:checked {
            background: linear-gradient(135deg, var(--primary-brand) 0%, var(--primary-hover) 100%);
            border-color: var(--primary-brand);
        }

        input[type="checkbox"]:checked::after {
            content: '✓';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-size: 0.75rem;
            font-weight: bold;
        }

        input[type="checkbox"]:hover {
            border-color: var(--primary-brand);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        /* === MODAL === */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(8px);
            animation: fadeIn 0.3s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            background: var(--bg-card);
            margin: 5% auto;
            padding: 0;
            border-radius: var(--radius-xl);
            max-width: 500px;
            box-shadow: var(--shadow-xl);
            animation: slideIn 0.3s ease-out;
            border: 1px solid var(--border-light);
            overflow: hidden;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-50px) scale(0.9);
                opacity: 0;
            }
            to {
                transform: translateY(0) scale(1);
                opacity: 1;
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem 2rem;
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--bg-card) 100%);
            border-bottom: 1px solid var(--border-light);
        }

        .modal-header h2 {
            font-size: 1.5rem;
            color: var(--text-primary);
            font-weight: 700;
            margin: 0;
        }

        .close-btn {
            font-size: 1.5rem;
            background: none;
            border: none;
            cursor: pointer;
            color: var(--text-secondary);
            transition: color var(--transition-base);
            padding: 0.5rem;
            border-radius: var(--radius-base);
        }

        .close-btn:hover {
            color: var(--danger);
            background: var(--danger-light);
        }

        .modal form {
            padding: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.875rem;
        }

        #remarks {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid var(--border-light);
            border-radius: var(--radius-base);
            font-size: 0.875rem;
            font-family: inherit;
            transition: border-color var(--transition-base);
            resize: vertical;
            min-height: 100px;
            background: var(--bg-card);
        }

        #remarks:focus {
            outline: none;
            border-color: var(--primary-brand);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        #modalSubmitBtn {
            width: 100%;
            padding: 0.875rem;
            font-size: 1rem;
            margin-top: 1rem;
            font-weight: 700;
        }

        /* === TOAST === */
        #toast {
            position: fixed;
            top: -100px;
            left: 50%;
            transform: translateX(-50%);
            padding: 1rem 2rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xl);
            font-size: 0.875rem;
            font-weight: 600;
            color: white;
            z-index: 9999;
            transition: top var(--transition-slow);
            text-align: center;
            min-width: 300px;
            backdrop-filter: blur(10px);
            border: 1px solid transparent;
        }

        #toast.show {
            top: 2rem;
        }

        #toast.success {
            background: linear-gradient(135deg, var(--success) 0%, var(--success-dark) 100%);
            border-color: var(--success-dark);
        }

        #toast.error {
            background: linear-gradient(135deg, var(--danger) 0%, var(--danger-dark) 100%);
            border-color: var(--danger-dark);
        }

        /* === EMPTY STATE === */
        .empty-state {
            padding: 4rem 2rem;
            text-align: center;
            color: var(--text-secondary);
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--gray-300);
            margin-bottom: 1rem;
            display: block;
        }

        .empty-state h3 {
            font-size: 1.25rem;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            font-size: 0.875rem;
            max-width: 400px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* === RESPONSIVE DESIGN === */
        @media (max-width: 768px) {
            .page-wrapper {
                padding: 1rem 0.5rem;
            }

            .page-header {
                padding: 1.5rem;
                margin-bottom: 1.5rem;
            }

            .page-header h1 {
                font-size: 1.875rem;
            }

            .page-header p {
                font-size: 1rem;
            }

            .filter-bar {
                padding: 0.75rem;
                gap: 0.25rem;
            }

            .filter-link {
                padding: 0.5rem 0.75rem;
                font-size: 0.8rem;
            }

            .bulk-action-bar {
                padding: 1rem;
                flex-direction: column;
                align-items: stretch;
                gap: 0.75rem;
            }

            .data-table th,
            .data-table td {
                padding: 0.75rem 0.5rem;
                font-size: 0.8rem;
            }

            .action-cell {
                flex-direction: column;
                align-items: stretch;
                gap: 0.25rem;
            }

            .btn-sm {
                padding: 0.375rem 0.5rem;
                font-size: 0.75rem;
            }

            .btn-icon-only {
                width: 2rem;
                height: 2rem;
            }

            .modal-content {
                margin: 2rem;
                max-width: none;
            }

            .claimed-event {
                max-width: 150px;
            }

            .remarks-text {
                max-width: 200px;
            }
        }

        @media (max-width: 480px) {
            .page-header h1 {
                font-size: 1.5rem;
            }

            .page-header p {
                font-size: 0.875rem;
            }

            .data-table-wrapper {
                font-size: 0.75rem;
            }

            .filter-bar {
                flex-direction: column;
            }

            .filter-link {
                text-align: center;
            }

            #toast {
                left: 1rem;
                right: 1rem;
                transform: none;
                min-width: auto;
            }
        }

        /* === ANIMATIONS === */
        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.5;
            }
        }

        .loading {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        .fa-spin {
            animation: spin 1s linear infinite;
        }

        /* === FOCUS STATES === */
        .btn:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .filter-link:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        /* === HIGH CONTRAST MODE === */
        @media (prefers-contrast: high) {
            :root {
                --border-light: #000;
                --border-medium: #000;
                --text-secondary: #000;
                --text-muted: #333;
            }
            
            .status-pill {
                border-width: 2px;
            }
        }

        /* === REDUCED MOTION === */
        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
            
            .btn:hover:not(:disabled) {
                transform: none;
            }
        }

        /* === PRINT STYLES === */
        @media print {
            .page-wrapper {
                padding: 0;
                max-width: none;
            }
            
            .page-header {
                background: none !important;
                color: black !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body>

<div id="toast" class="toast">Toast Message</div>

<div class="page-wrapper">
    <div class="page-header">
        <h1>Manage & View Post-OD Claims</h1>
        <p>Take action on pending applications or review the complete history of all submissions.</p>
    </div>

    <!-- Unified Filter Navigation -->
    <nav class="filter-bar">
        <a href="?status=All" class="filter-link <?php if ($filter_status == 'All') echo 'active'; ?>">All History</a>
        <a href="?status=Pending Advisor" class="filter-link <?php if ($filter_status == 'Pending Advisor') echo 'active'; ?>">Pending Advisor Action</a>
        <?php if ($is_hod): ?>
        <a href="?status=Pending HOD" class="filter-link <?php if ($filter_status == 'Pending HOD') echo 'active'; ?>">Pending HOD Action</a>
        <?php endif; ?>
        <a href="?status=Approved" class="filter-link <?php if ($filter_status == 'Approved') echo 'active'; ?>">Approved</a>
        <a href="?status=Rejected" class="filter-link <?php if ($filter_status == 'Rejected') echo 'active'; ?>">Rejected</a>
    </nav>

    <div class="content-card">
        <!-- The Auto-Verify button bar will ONLY be shown when viewing pending applications -->
        <?php if (($filter_status === 'Pending Advisor' && !$is_hod) || ($filter_status === 'Pending HOD' && $is_hod)): ?>
        <div class="bulk-action-bar">
            <button id="bulkVerifyBtn" class="btn btn-primary" disabled>
                <i class="fas fa-magic"></i> Auto-Verify Selected (0)
            </button>
        </div>
        <?php endif; ?>

        <div class="data-table-wrapper">
            <?php if (empty($applications)): ?>
                <p style="padding: 3rem; text-align: center; color: var(--text-secondary);">No applications found for the selected filter.</p>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <!-- Checkbox column only shown for pending applications -->
                            <?php if (($filter_status === 'Pending Advisor' && !$is_hod) || ($filter_status === 'Pending HOD' && $is_hod)): ?>
                            <th style="width: 1%;"><input type="checkbox" id="selectAllCheckbox"></th>
                            <?php endif; ?>
                            <th>Student</th>
                            <th>Event Details</th>
                            <th>Status</th>
                            <th>Remarks</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $app): ?>
                            <tr>
                                <!-- Checkbox cell only shown for pending applications -->
                                <?php if (($filter_status === 'Pending Advisor' && !$is_hod) || ($filter_status === 'Pending HOD' && $is_hod)): ?>
                                <td><input type="checkbox" class="row-checkbox" value="<?php echo $app['id']; ?>"></td>
                                <?php endif; ?>
                                <td>
                                    <div class="student-name"><?php echo htmlspecialchars($app['student_name']); ?></div>
                                    <div class="student-roll"><?php echo htmlspecialchars($app['roll_number']); ?></div>
                                </td>
                                <td>
                                    <div class="event-date"><?php echo date("d M, Y", strtotime($app['pre_od_date'])); ?></div>
                                    <div class="claimed-event"><?php echo htmlspecialchars($app['claimed_event_name'] ?? 'N/A'); ?></div>
                                </td>
                                <td><?php echo getStatusPill($app['status']); ?></td>
                                <td>
                                    <?php if(!empty($app['advisor_remarks'])): ?>
                                        <div class="remarks-text"><strong>Advisor:</strong> <?php echo htmlspecialchars($app['advisor_remarks']); ?></div>
                                    <?php endif; ?>
                                    <?php if(!empty($app['hod_remarks'])): ?>
                                        <div class="remarks-text"><strong>HOD:</strong> <?php echo htmlspecialchars($app['hod_remarks']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="action-cell">
                                    <a href="<?php echo htmlspecialchars($app['post_od_document']); ?>" target="_blank" class="btn btn-sm btn-default"><i class="fas fa-file-alt"></i> Proof</a>
                                    <!-- Manual Action buttons only shown for pending applications -->
                                    <?php if (($filter_status === 'Pending Advisor' && !$is_hod) || ($filter_status === 'Pending HOD' && $is_hod)): ?>
                                        <button type="button" class="btn btn-sm btn-icon-only btn-primary single-auto-verify-btn" title="Auto-Verify This Claim" data-id="<?php echo $app['id']; ?>">
                                            <i class="fas fa-magic-wand-sparkles"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-icon-only btn-success action-btn" title="Approve Manually" data-id="<?php echo $app['id']; ?>" data-action="<?php echo $is_hod ? 'hod_approve' : 'advisor_approve'; ?>"><i class="fas fa-check"></i></button>
                                        <button type="button" class="btn btn-sm btn-icon-only btn-danger action-btn" title="Reject" data-id="<?php echo $app['id']; ?>" data-action="<?php echo $is_hod ? 'hod_reject' : 'advisor_reject'; ?>"><i class="fas fa-times"></i></button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Reusable Action Modal for Manual Approve/Reject -->
<div id="actionModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTitle">Take Action</h2>
            <button type="button" class="close-btn">&times;</button>
        </div>
        <form id="actionForm" novalidate>
            <div class="form-group" style="margin-top: 1rem;">
                <label for="remarks" style="font-weight: 500;">Remarks (optional for approve, required for reject):</label>
                <textarea id="remarks" name="remarks" rows="4"></textarea>
            </div>
            <input type="hidden" id="postOdId" name="post_od_id">
            <input type="hidden" id="actionType" name="action">
            <button type="submit" class="btn" id="modalSubmitBtn">Submit</button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // --- Toast Notification Function ---
    let toastTimeout;
    function showToast(message, type = 'success') {
        const toast = document.getElementById('toast');
        if (!toast) return;

        if(toastTimeout) clearTimeout(toastTimeout);
        toast.innerHTML = message; // Use innerHTML to render line breaks
        toast.className = 'toast';
        toast.classList.add(type);
        toast.classList.add('show');

        toastTimeout = setTimeout(() => {
            toast.classList.remove('show');
        }, 4000);
    }
    
    // --- MANUAL ACTION LOGIC ---
    const actionButtons = document.querySelectorAll('.action-btn');
    if (actionButtons.length > 0) {
        const modal = document.getElementById('actionModal');
        const modalTitle = document.getElementById('modalTitle');
        const modalSubmitBtn = document.getElementById('modalSubmitBtn');
        const actionForm = document.getElementById('actionForm');
        const remarksInput = document.getElementById('remarks');
        const postOdIdInput = document.getElementById('postOdId');
        const actionTypeInput = document.getElementById('actionType');
        
        actionButtons.forEach(button => {
            button.addEventListener('click', function() {
                const postOdId = this.dataset.id;
                const action = this.dataset.action;
                const isReject = action.includes('reject');

                postOdIdInput.value = postOdId;
                actionTypeInput.value = action;
                
                modalTitle.textContent = isReject ? 'Reject Application' : 'Approve Application';
                modalSubmitBtn.textContent = isReject ? 'Confirm Rejection' : 'Confirm Approval';
                remarksInput.required = isReject;

                remarksInput.value = '';
                modalSubmitBtn.className = 'btn';
                modalSubmitBtn.classList.add(isReject ? 'btn-danger' : 'btn-success');
                modalSubmitBtn.style.color = '#fff';
                
                modal.style.display = 'block';
            });
        });

        modal.querySelector('.close-btn').addEventListener('click', () => modal.style.display = 'none');
        window.addEventListener('click', (event) => { if (event.target == modal) { modal.style.display = 'none'; } });

        actionForm.addEventListener('submit', function(event) {
            event.preventDefault();
            if(remarksInput.required && remarksInput.value.trim() === '') {
                showToast('Remarks are required to reject an application.', 'error');
                return;
            }
            modalSubmitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            modalSubmitBtn.disabled = true;

            const data = Object.fromEntries(new FormData(this).entries());

            fetch('api/process_manual_claim.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(result => {
                showToast(result.message, result.success ? 'success' : 'error');
                if (result.success) { 
                    setTimeout(() => location.reload(), 1500);
                } else {
                     modalSubmitBtn.disabled = false;
                     modalSubmitBtn.innerHTML = "Submit";
                }
            })
            .catch(error => { 
                showToast('A network error occurred. Please try again.', 'error');
                modalSubmitBtn.disabled = false;
                modalSubmitBtn.innerHTML = "Submit";
            });
        });
    }

    // --- AUTO-VERIFICATION LOGIC (Bulk and Single) ---
    const bulkBtn = document.getElementById('bulkVerifyBtn');
    if (bulkBtn) {
        const selectAllCheckbox = document.getElementById('selectAllCheckbox');
        const rowCheckboxes = document.querySelectorAll('.row-checkbox');

        function updateBulkButtonState() {
            const selectedCount = document.querySelectorAll('.row-checkbox:checked').length;
            bulkBtn.innerHTML = `<i class="fas fa-magic"></i> Auto-Verify Selected (${selectedCount})`;
            bulkBtn.disabled = selectedCount === 0;
        }

        selectAllCheckbox.addEventListener('change', () => {
            rowCheckboxes.forEach(checkbox => checkbox.checked = selectAllCheckbox.checked);
            updateBulkButtonState();
        });

        rowCheckboxes.forEach(checkbox => checkbox.addEventListener('change', updateBulkButtonState));

        bulkBtn.addEventListener('click', () => {
            const selectedIds = Array.from(document.querySelectorAll('.row-checkbox:checked')).map(cb => cb.value);
            if (selectedIds.length === 0) return;
            bulkBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            bulkBtn.disabled = true;

            fetch('api/auto_verify_claim.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ post_od_ids: selectedIds })
            })
            .then(response => response.json())
            .then(data => {
                showToast(data.message.replace(/\n/g, '<br>'), data.success ? 'success' : 'error');
                if (data.success && data.message.includes("Successfully verified: 0") === false) { // only reload if something changed
                    setTimeout(() => location.reload(), 2500);
                } else {
                    updateBulkButtonState();
                }
            })
            .catch(() => {
                showToast('A network error occurred. Please try again.', 'error');
                updateBulkButtonState();
            });
        });
        updateBulkButtonState();
    }
    
    document.querySelectorAll('.single-auto-verify-btn').forEach(button => {
        button.addEventListener('click', function() {
            const postOdId = this.dataset.id;
            const originalIconHTML = this.innerHTML;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            this.disabled = true;

            fetch('api/auto_verify_claim.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ post_od_ids: [postOdId] })
            })
            .then(response => response.json())
            .then(data => {
                showToast(data.message.replace(/\n/g, '<br>'), data.success ? 'success' : 'error');
                if (data.success && data.message.includes("Successfully verified: 1")) {
                    setTimeout(() => location.reload(), 2500);
                }
            })
            .catch(() => showToast('A network error occurred. Please try again.', 'error'))
            .finally(() => {
                this.innerHTML = originalIconHTML;
                this.disabled = false;
            });
        });
    });
});
</script>

</body>
</html>