<?php
require_once 'config.php';

// Security Check: User must be a logged-in student
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "student") {
    header("location: login.php?type=student");
    exit;
}

$student_id = $_SESSION["id"];

// --- DATA FOR TIMELINE: PRE-OD & POST-OD APPLICATIONS ---
$applications = [];
$sql_all_data = "SELECT 
                    pre.id, pre.pre_od_date, pre.reason, pre.document_path, pre.status, pre.teacher_remarks, pre.application_date,
                    post.id as post_od_id, post.status as post_od_status, post.student_remarks, post.advisor_remarks, post.hod_remarks
               FROM pre_od_applications pre
               LEFT JOIN post_od_applications post ON pre.id = post.pre_od_id
               WHERE pre.student_id = ? 
               ORDER BY pre.pre_od_date DESC";

if ($stmt = mysqli_prepare($conn, $sql_all_data)) {
    mysqli_stmt_bind_param($stmt, "i", $student_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $applications[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Display flash message
$page_message = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My OD Application History</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --c-primary: #4f46e5;
            --c-primary-light: #eef2ff;
            --c-primary-dark: #4338ca;
            --c-success: #16a34a;
            --c-success-light: #dcfce7;
            --c-warning: #f59e0b;
            --c-warning-light: #fefce8;
            --c-danger: #dc2626;
            --c-danger-light: #fee2e2;
            --c-info: #3b82f6;
            --c-info-light: #dbeafe;
            --c-gray-50: #f9fafb;
            --c-gray-100: #f3f4f6;
            --c-gray-200: #e5e7eb;
            --c-gray-400: #9ca3af;
            --c-gray-500: #6b7280;
            --c-gray-800: #1f2937;
            --c-white: #ffffff;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        @keyframes fadeInAnimate { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--c-gray-50);
            color: var(--c-gray-800);
        }
        .container { max-width: 1100px; margin: 2rem auto; padding: 0 1rem; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2.5rem; }
        .page-header h1 { font-size: 2.5rem; font-weight: 700; color: var(--c-gray-800); }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.75rem 1.5rem; border-radius: 0.5rem; text-decoration: none; font-weight: 600; transition: var(--transition); border: 1px solid transparent; }
        .btn-outline { background-color: var(--c-white); color: var(--c-gray-500); border-color: var(--c-gray-200); box-shadow: var(--shadow-sm); }
        .btn-outline:hover { background-color: var(--c-gray-50); border-color: var(--c-gray-400); }
        .btn-primary { background-color: var(--c-primary); color: var(--c-white); box-shadow: var(--shadow-md); }
        .btn-primary:hover { background-color: var(--c-primary-dark); transform: translateY(-3px); box-shadow: var(--shadow-lg); }

        .application-wrapper {
            display: grid;
            grid-template-columns: 300px 1fr;
            background-color: var(--c-white);
            border-radius: 1rem;
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
            overflow: hidden;
            transition: var(--transition);
            animation: fadeInAnimate 0.6s ease-out forwards;
        }
        .application-wrapper:hover { transform: translateY(-5px); box-shadow: var(--shadow-lg); }

        .application-summary {
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            border-right: 1px solid var(--c-gray-200);
        }
        .summary-status { padding: 1rem; border-radius: 0.75rem; text-align: center; margin-bottom: 1.5rem; }
        .summary-status.completed { background-image: linear-gradient(to top right, var(--c-success-light), var(--c-white)); border: 1px solid var(--c-success-light); }
        .summary-status.ready-to-claim { background-image: linear-gradient(to top right, var(--c-info-light), var(--c-white)); border: 1px solid var(--c-info-light); }
        .summary-status.in-progress { background-image: linear-gradient(to top right, var(--c-warning-light), var(--c-white)); border: 1px solid var(--c-warning-light); }
        .summary-status.rejected { background-image: linear-gradient(to top right, var(--c-danger-light), var(--c-white)); border: 1px solid var(--c-danger-light); }

        .status-icon { font-size: 2rem; margin-bottom: 0.5rem; }
        .status-icon.completed { color: var(--c-success); }
        .status-icon.ready-to-claim { color: var(--c-info); }
        .status-icon.in-progress { color: var(--c-warning); }
        .status-icon.rejected { color: var(--c-danger); }

        .status-text { font-size: 1.1rem; font-weight: 700; }
        .status-text.completed { color: var(--c-success); }
        .status-text.ready-to-claim { color: var(--c-info); }
        .status-text.in-progress { color: var(--c-warning); }
        .status-text.rejected { color: var(--c-danger); }
        
        .summary-details h2 { font-size: 1.25rem; font-weight: 700; margin-bottom: 0.25rem; line-height: 1.3; }
        .summary-details p { color: var(--c-gray-400); font-weight: 500; }
        .summary-action { margin-top: auto; }

        .application-timeline { padding: 2rem 1.5rem; }
        .timeline-step { display: flex; gap: 1.5rem; position: relative; }
        .timeline-step:not(:last-child) { padding-bottom: 2rem; }
        .timeline-step:not(:last-child)::before { content: ''; position: absolute; left: 1rem; top: 2.5rem; width: 2px; height: 100%; background-color: var(--c-gray-200); }
        
        .step-icon { flex-shrink: 0; width: 2rem; height: 2rem; border-radius: 50%; display: flex; align-items: center; justify-content: center; z-index: 1; border: 2px solid; }
        .step-icon.approved { background-color: var(--c-success-light); color: var(--c-success); border-color: var(--c-success); }
        .step-icon.pending { background-color: var(--c-warning-light); color: var(--c-warning); border-color: var(--c-warning); }
        .step-icon.rejected { background-color: var(--c-danger-light); color: var(--c-danger); border-color: var(--c-danger); }
        .step-icon.future { background-color: var(--c-gray-100); color: var(--c-gray-400); border-color: var(--c-gray-200); }

        .step-content h3 { font-size: 1.1rem; font-weight: 600; margin-bottom: 0.75rem; }
        .step-remarks { background-color: var(--c-gray-50); border-radius: 0.5rem; padding: 0.75rem 1rem; font-size: 0.9rem; }
        .step-remarks .label { font-weight: 600; color: var(--c-gray-500); display: block; }
        .step-remarks .value { font-style: italic; color: var(--c-gray-800); }
        .text-muted { font-style: italic; color: var(--c-gray-400); }

        .empty-state { text-align: center; padding: 4rem; background-color: var(--c-white); border-radius: 1rem; border: 2px dashed var(--c-gray-200); }
        .empty-state svg { width: 80px; height: 80px; margin: 0 auto 1.5rem; color: var(--c-primary); }
        .empty-state h3 { font-size: 1.5rem; font-weight: 700; margin-bottom: 0.5rem; }
        .empty-state p { color: var(--c-gray-400); margin-bottom: 1.5rem; max-width: 400px; margin-left: auto; margin-right: auto; }

        @media (max-width: 900px) { .application-wrapper { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="container">
    <div class="page-header">
        <h1>My OD History</h1>
        <a href="student_dashboard.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Dashboard</a>
    </div>

    <?php if (empty($applications)): ?>
        <div class="empty-state">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" /></svg>
            <h3>No OD Applications Yet</h3>
            <p>Once you apply for a Pre-OD, its status and claim process will appear here.</p>
            <a href="apply_pre_od.php" class="btn btn-primary">Apply for First Pre-OD</a>
        </div>
    <?php else: foreach ($applications as $app): ?>
        <?php
            // --- Determine Overall Status for the Summary Panel ---
            $overall_status_class = '';
            $overall_status_icon = '';
            $overall_status_text = '';
            $action_button = '';
            $pre_od_date_obj = new DateTime($app['pre_od_date']);
            $today = new DateTime('today');

            if ($app['status'] == 'Rejected' || $app['post_od_status'] == 'Rejected') {
                $overall_status_class = 'rejected';
                $overall_status_icon = 'fa-times-circle';
                $overall_status_text = 'Rejected';
            } elseif (!is_null($app['post_od_id']) && $app['post_od_status'] == 'Approved') {
                $overall_status_class = 'completed';
                $overall_status_icon = 'fa-star';
                $overall_status_text = 'Completed';
            } elseif ($app['status'] == 'Approved' && is_null($app['post_od_id']) && $pre_od_date_obj <= $today) {
                $overall_status_class = 'ready-to-claim';
                $overall_status_icon = 'fa-file-signature';
                $overall_status_text = 'Ready to Claim';
                $action_button = '<a href="apply_post_od.php?pre_od_id=' . $app['id'] . '" class="btn btn-primary w-full">Claim OD Credit</a>';
            
            // ================== START: NEW LOGIC BLOCK FOR IMPROVED WORDING ==================
            } elseif ($app['status'] == 'Approved' && is_null($app['post_od_id']) && $pre_od_date_obj > $today) {
                $overall_status_class = 'in-progress';
                $overall_status_icon = 'fa-calendar-check';
                $overall_status_text = 'Approved & Waiting';
                $formatted_date = date("F d, Y", strtotime($app['pre_od_date']));
                $action_button = '<p class="text-center text-muted" style="font-size: 0.9rem; line-height: 1.4;">The claim option will be available after the event on <strong>' . $formatted_date . '</strong>.</p>';
            // =================== END: NEW LOGIC BLOCK FOR IMPROVED WORDING ===================

            } else { // This now only covers the "Pending Advisor Approval" state
                $overall_status_class = 'in-progress';
                $overall_status_icon = 'fa-spinner fa-spin';
                $overall_status_text = 'Pending Approval';
                $action_button = '<p class="text-center text-muted">Awaiting advisor approval.</p>';
            }
        ?>
        <div class="application-wrapper">
            <!-- ========== LEFT SUMMARY PANEL ========== -->
            <aside class="application-summary">
                <div class="summary-status <?php echo $overall_status_class; ?>">
                    <i class="fas <?php echo $overall_status_icon; ?> status-icon <?php echo $overall_status_class; ?>"></i>
                    <p class="status-text <?php echo $overall_status_class; ?>"><?php echo $overall_status_text; ?></p>
                </div>
                <div class="summary-details">
                    <h2><?php echo htmlspecialchars($app['reason']); ?></h2>
                    <p>Event Date: <?php echo date("d M, Y", strtotime($app['pre_od_date'])); ?></p>
                </div>
                <div class="summary-action">
                    <?php echo $action_button; ?>
                </div>
            </aside>
            <!-- ========== RIGHT TIMELINE PANEL ========== -->
            <main class="application-timeline">
                <!-- STEP 1: PRE-OD -->
                <div class="timeline-step">
                    <div class="step-icon <?php echo strtolower($app['status']); ?>">
                        <i class="fas <?php echo $app['status'] == 'Approved' ? 'fa-check' : 'fa-hourglass-half'; ?>"></i>
                    </div>
                    <div class="step-content">
                        <h3>1. Pre-OD Application</h3>
                        <div class="step-remarks">
                            <span class="label">Advisor Remarks:</span>
                            <span class="value"><?php echo htmlspecialchars($app['teacher_remarks'] ?? 'Awaiting review.'); ?></span>
                        </div>
                    </div>
                </div>
                <!-- STEP 2: POST-OD -->
                <div class="timeline-step">
                    <?php 
                        $post_od_icon_status = 'future';
                        if(!is_null($app['post_od_id'])) {
                             $post_od_icon_status = strtolower($app['post_od_status']);
                        }
                    ?>
                    <div class="step-icon <?php echo $post_od_icon_status; ?>">
                        <i class="fas <?php echo !is_null($app['post_od_id']) ? 'fa-check' : 'fa-ellipsis-h'; ?>"></i>
                    </div>
                    <div class="step-content">
                        <h3>2. Post-OD Claim</h3>
                        <?php if(!is_null($app['post_od_id'])): ?>
                            <div class="step-remarks">
                                <span class="label">Advisor Remarks:</span>
                                <span class="value"><?php echo htmlspecialchars($app['advisor_remarks'] ?? 'Awaiting review.'); ?></span>
                            </div>
                            <div class="step-remarks" style="margin-top: 0.5rem;">
                                <span class="label">HOD Remarks:</span>
                                <span class="value"><?php echo htmlspecialchars($app['hod_remarks'] ?? 'Awaiting review.'); ?></span>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">This step becomes active after the event date and Pre-OD approval.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    <?php endforeach; endif; ?>
</div>
</body>
</html>