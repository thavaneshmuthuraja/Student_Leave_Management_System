<?php
require_once 'config.php'; // Ensures session is started and for DB access

// Security Check: Ensure the user is a logged-in student
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "student") {
    header("location: login.php?type=student");
    exit;
}

$student_id = $_SESSION["id"];
$student_name = $_SESSION["name"] ?? "Student";

// --- Filtering Logic ---
$current_filter = $_GET['status_filter'] ?? 'all';

// --- SQL Query to Fetch History with Both Advisor and HOD Names ---
$student_applications_history = [];

// Base SQL from your first file, joining teachers table twice
$sql_history_base = "
    SELECT 
        la.id, 
        la.application_date, 
        la.start_date, 
        la.end_date, 
        la.status, 
        la.leave_type,
        fa.full_name AS advisor_name,
        h.full_name AS hod_name
    FROM leave_applications la
    LEFT JOIN teachers fa ON la.faculty_advisor_id = fa.id
    LEFT JOIN teachers h ON la.hod_id = h.id
    WHERE la.student_id = ?
";

$params = [$student_id];
$param_types = "i";

// Add filter condition to the SQL query
if ($current_filter === 'pending') {
    $sql_history_base .= " AND la.status LIKE 'Pending%'";
} elseif ($current_filter === 'approved') {
    $sql_history_base .= " AND la.status = 'Approved'";
} elseif ($current_filter === 'rejected') {
    $sql_history_base .= " AND la.status LIKE 'Rejected%'";
} // 'all' requires no extra condition

$sql_history_base .= " ORDER BY la.application_date DESC";

if ($stmt_history = mysqli_prepare($conn, $sql_history_base)) {
    // Bind parameters dynamically based on whether a filter is active
    if (count($params) > 1) {
        mysqli_stmt_bind_param($stmt_history, $param_types, ...$params);
    } else {
        mysqli_stmt_bind_param($stmt_history, $param_types, $params[0]);
    }
    
    mysqli_stmt_execute($stmt_history);
    $result_history = mysqli_stmt_get_result($stmt_history);
    if ($result_history) {
        while ($row = mysqli_fetch_assoc($result_history)) {
            $student_applications_history[] = $row;
        }
        mysqli_free_result($result_history);
    } else {
        error_log("Student Leave History DB Error: " . mysqli_error($conn));
    }
    mysqli_stmt_close($stmt_history);
} else {
    error_log("Student Leave History DB Prepare Error: " . mysqli_error($conn));
}

/**
 * Helper function to get the appropriate Tailwind CSS class for each status.
 * @param string $status
 * @return string
 */
function getStatusClass($status) {
    switch ($status) {
        case 'Approved':
            return 'bg-green-100 text-green-800 border-green-300';
        case 'Pending Advisor':
            return 'bg-yellow-100 text-yellow-800 border-yellow-300';
        case 'Pending HOD':
            return 'bg-amber-100 text-amber-800 border-amber-300'; // A different shade for HOD
        case 'Rejected by Advisor':
        case 'Rejected by HOD':
            return 'bg-red-100 text-red-800 border-red-300';
        default:
            return 'bg-gray-100 text-gray-800 border-gray-300';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Leave History</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Small style additions if needed, but Tailwind covers most things */
        .button-cancel {
            display: inline-flex;
            align-items: center;
            padding: 0.375rem 0.75rem; /* Equivalent to py-1.5 px-3 */
            background-color: #dc2626; /* red-600 */
            color: white;
            font-size: 0.875rem; /* text-sm */
            font-weight: 600; /* font-semibold */
            border-radius: 0.375rem; /* rounded-md */
            border: none;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .button-cancel:hover {
            background-color: #b91c1c; /* red-700 */
        }
    </style>
</head>
<body class="bg-gray-50">

<div class="min-h-screen container mx-auto px-4 py-8 md:py-12">
    <div class="max-w-7xl mx-auto bg-white rounded-xl shadow-lg border border-gray-200 p-6 md:p-10">

        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-800">My Leave History</h1>
                <p class="mt-1 text-md text-gray-500">A record of all your submitted leave applications.</p>
            </div>
            <div class="mt-4 sm:mt-0">
                 <a href="student_dashboard.php" class="inline-flex items-center gap-2 bg-indigo-600 text-white font-semibold py-2 px-4 rounded-lg shadow-sm hover:bg-indigo-700 transition-all">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z" /></svg>
                    Dashboard
                </a>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="flex flex-wrap gap-2 mb-6 items-center">
            <span class="mr-2 text-sm font-medium text-gray-600">Filter by Status:</span>
            <a href="?status_filter=all" class="px-4 py-1.5 text-sm rounded-full transition-all duration-200 <?php echo ($current_filter == 'all' ? 'bg-indigo-600 text-white font-semibold shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'); ?>">All</a>
            <a href="?status_filter=pending" class="px-4 py-1.5 text-sm rounded-full transition-all duration-200 <?php echo ($current_filter == 'pending' ? 'bg-yellow-500 text-white font-semibold shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'); ?>">Pending</a>
            <a href="?status_filter=approved" class="px-4 py-1.5 text-sm rounded-full transition-all duration-200 <?php echo ($current_filter == 'approved' ? 'bg-green-500 text-white font-semibold shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'); ?>">Approved</a>
            <a href="?status_filter=rejected" class="px-4 py-1.5 text-sm rounded-full transition-all duration-200 <?php echo ($current_filter == 'rejected' ? 'bg-red-500 text-white font-semibold shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'); ?>">Rejected</a>
        </div>

        <!-- Leave Applications Table -->
        <div class="overflow-x-auto border border-gray-200 rounded-lg">
            <?php if (!empty($student_applications_history)): ?>
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Applied On</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Leave Type</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Leave Dates</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Approval Path</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Current Status</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($student_applications_history as $app): ?>
                    <tr class="hover:bg-indigo-50/50 transition-colors duration-150">
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?php echo date("d M, Y", strtotime($app['application_date'])); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-800 font-medium"><?php echo htmlspecialchars($app['leave_type']); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?php echo date("d M, Y", strtotime($app['start_date'])) . " to " . date("d M, Y", strtotime($app['end_date'])); ?></td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <div class="flex flex-col gap-1">
                                <span>1. <strong>Advisor:</strong> <?php echo htmlspecialchars($app['advisor_name'] ?? 'N/A'); ?></span>
                                <span>2. <strong>HOD:</strong> <?php echo htmlspecialchars($app['hod_name'] ?? 'N/A'); ?></span>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full border <?php echo getStatusClass($app['status']); ?>">
                                <?php echo htmlspecialchars($app['status']); ?>
                            </span>
                        </td>
                    <!-- Inline CSS added here -->
<td class="px-6 py-4 whitespace-nowrap text-sm font-medium" style="min-width: 240px; vertical-align: middle;">
    <div class="flex items-center gap-2">
        <?php if ($app['status'] === 'Pending Advisor') : ?>
            <button class="open-chat-btn button-chat inline-flex items-center gap-1.5 py-1.5 px-3 text-sm font-semibold text-white bg-cyan-600 hover:bg-cyan-700 rounded-md" data-leave-id="<?php echo $app['id']; ?>">
                Chat with Advisor<span class="unread-indicator"></span>
            </button>
            <form action="cancel_leave.php" method="POST" onsubmit="return confirm('Are you sure?');">
                <input type="hidden" name="leave_id" value="<?php echo $app['id']; ?>">
                <button type="submit" class="button-cancel">Cancel</button>
            </form>
        <?php else: ?>
            <a href="view_leave_detail.php?id=<?php echo $app['id']; ?>" class="text-indigo-600 hover:text-indigo-900 font-semibold">View Remarks</a>
        <?php endif; ?>
    </div>
</td>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <!-- Empty State -->
            <div class="text-center py-16 px-6">
                <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto h-16 w-16 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <h3 class="mt-4 text-lg font-semibold text-gray-800">No Applications Found</h3>
                <p class="mt-1 text-sm text-gray-500">
                    You have not submitted any leave applications, or none match the selected filter.
                </p>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>

    <?php include 'partials/chat_modal.php'; ?>
</body>
