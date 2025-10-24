<?php
require_once 'config.php';
require_once 'vendor/autoload.php';

// ADDED: Set the default timezone for the application to prevent time discrepancies.
date_default_timezone_set('Asia/Kolkata');

use Twilio\Rest\Client;
use Twilio\Exceptions\TwilioException;

// Authentication check
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || 
    !isset($_SESSION["user_type"]) || $_SESSION["user_type"] !== "student") {
    header("location: login.php?type=student");
    exit;
}

$student_id = $_SESSION["id"];
$student_name = "Student";
$parent_phone = null;

// Get student info (name and parent phone)
$student_info_sql = "SELECT full_name, parent_phone_number FROM students WHERE id = ?";
if ($stmt_student = mysqli_prepare($conn, $student_info_sql)) {
    mysqli_stmt_bind_param($stmt_student, "i", $student_id);
    if (mysqli_stmt_execute($stmt_student)) {
        mysqli_stmt_bind_result($stmt_student, $full_name, $parent_phone);
        if (mysqli_stmt_fetch($stmt_student)) {
            $student_name = $full_name;
        }
    }
    mysqli_stmt_close($stmt_student);
}

// Low attendance notification logic
if (!empty($parent_phone)) {
    $total_working_days = TOTAL_WORKING_DAYS;
    $total_approved_leave_days = 0;
    
    $leave_sql = "SELECT SUM(number_of_days) as total_leave FROM leave_applications 
                  WHERE student_id = ? AND status = 'Approved'";
    if ($stmt_leave = mysqli_prepare($conn, $leave_sql)) {
        mysqli_stmt_bind_param($stmt_leave, "i", $student_id);
        mysqli_stmt_execute($stmt_leave);
        mysqli_stmt_bind_result($stmt_leave, $total_leave);
        mysqli_stmt_fetch($stmt_leave);
        $total_approved_leave_days = $total_leave ?? 0;
        mysqli_stmt_close($stmt_leave);
    }
    
    $attendance_percentage = 100;
    if ($total_working_days > 0) {
        $present_days = $total_working_days - $total_approved_leave_days;
        $present_days = max(0, $present_days);
        $attendance_percentage = ($present_days / $total_working_days) * 100;
    }

    if ($attendance_percentage < 85) {
        $call_needed = true;
        $last_call_sql = "SELECT call_date FROM call_logs 
                          WHERE student_id = ? 
                          ORDER BY call_date DESC LIMIT 1";
        if ($stmt_last_call = mysqli_prepare($conn, $last_call_sql)) {
            mysqli_stmt_bind_param($stmt_last_call, "i", $student_id);
            mysqli_stmt_execute($stmt_last_call);
            mysqli_stmt_store_result($stmt_last_call);
            if (mysqli_stmt_num_rows($stmt_last_call) > 0) {
                mysqli_stmt_bind_result($stmt_last_call, $last_call_date_str);
                mysqli_stmt_fetch($stmt_last_call);
                if ((new DateTime($last_call_date_str))->diff(new DateTime())->days < 7) {
                    $call_needed = false;
                }
            }
            mysqli_stmt_close($stmt_last_call);
        }

        if ($call_needed) {
            try {
                $sid = TWILIO_SID;
                $token = TWILIO_TOKEN;
                $twilio_number = TWILIO_NUMBER;
                
                $client = new Client($sid, $token);

                $english_message = "This is a notification from the college. Your child, " . 
                                   htmlspecialchars($student_name) . "'s, attendance is " . 
                                   round($attendance_percentage) . " percent, which is below the required 80 percent.";
                
                $tamil_audio_url = 'https://media.vocaroo.com/mp3/1hJSuLA5Opss'; 
                $hindi_message = "यह स्कूल से एक सूचना है। आपके बच्चे, " . 
                                  htmlspecialchars($student_name) . " की उपस्थिति " . 
                                  round($attendance_percentage) . " प्रतिशत है, जो 80 प्रतिशत से कम है।";
                
                $twiml = "<Response>
                    <Say voice='alice' language='en-IN'>$english_message</Say>
                    <Pause length='1'/>
                    <Play>$tamil_audio_url</Play>
                    <Pause length='1'/>
                    <Say voice='Polly.Aditi' language='hi-IN'>$hindi_message</Say>
                </Response>";

                $formatted_phone = '+91' . preg_replace('/[^0-9]/', '', $parent_phone);
                
                $client->calls->create(
                    $formatted_phone, 
                    $twilio_number, 
                    ['twiml' => $twiml]
                );

                $log_sql = "INSERT INTO call_logs (student_id, call_date, attendance_percentage_at_call) 
                            VALUES (?, NOW(), ?)";
                if ($stmt_log = mysqli_prepare($conn, $log_sql)) {
                    mysqli_stmt_bind_param($stmt_log, "id", $student_id, $attendance_percentage);
                    mysqli_stmt_execute($stmt_log);
                    mysqli_stmt_close($stmt_log);
                }

                $_SESSION['flash_message'] = "Your attendance is " . round($attendance_percentage) . 
                                            "%. A notification has been sent to your parent/guardian.";
                $_SESSION['flash_message_type'] = 'success';

            } catch (TwilioException $e) {
                error_log("Twilio Call Failed for student ID {$student_id}: " . $e->getMessage()); 
                $_SESSION['flash_message'] = "Your attendance is low, but we failed to notify your parent. Please inform them directly.";
                $_SESSION['flash_message_type'] = 'error';
            }
        }
    }
}
$pending_count = 0;
$approved_this_month_count = 0;
$approved_pre_od_count = 0;

$sql_pending_leave = "SELECT COUNT(*) FROM leave_applications WHERE student_id = ? AND status NOT IN ('Approved', 'Rejected')";
if ($stmt_pending_leave = mysqli_prepare($conn, $sql_pending_leave)) {
    mysqli_stmt_bind_param($stmt_pending_leave, "i", $student_id);
    mysqli_stmt_execute($stmt_pending_leave);
    mysqli_stmt_bind_result($stmt_pending_leave, $pending_leave_count);
    mysqli_stmt_fetch($stmt_pending_leave);
    $pending_count += $pending_leave_count ?? 0;
    mysqli_stmt_close($stmt_pending_leave);
}
$sql_pending_pre_od = "SELECT COUNT(*) FROM pre_od_applications WHERE student_id = ? AND status NOT IN ('Approved', 'Rejected')";
if ($stmt_pending_pre_od = mysqli_prepare($conn, $sql_pending_pre_od)) {
    mysqli_stmt_bind_param($stmt_pending_pre_od, "i", $student_id);
    mysqli_stmt_execute($stmt_pending_pre_od);
    mysqli_stmt_bind_result($stmt_pending_pre_od, $pending_pre_od_count);
    mysqli_stmt_fetch($stmt_pending_pre_od);
    $pending_count += $pending_pre_od_count ?? 0;
    mysqli_stmt_close($stmt_pending_pre_od);
}

$sql_approved = "SELECT COUNT(*) AS count FROM leave_applications WHERE student_id = ? AND status = 'Approved' AND MONTH(application_date) = MONTH(CURDATE()) AND YEAR(application_date) = YEAR(CURDATE())";
if ($stmt_approved = mysqli_prepare($conn, $sql_approved)) {
    mysqli_stmt_bind_param($stmt_approved, "i", $student_id);
    mysqli_stmt_execute($stmt_approved);
    mysqli_stmt_bind_result($stmt_approved, $approved_this_month_count);
    mysqli_stmt_fetch($stmt_approved);
    mysqli_stmt_close($stmt_approved);
}

$sql_pre_od = "SELECT COUNT(*) AS count FROM pre_od_applications WHERE student_id = ? AND status = 'Approved'";
if ($stmt_pre_od = mysqli_prepare($conn, $sql_pre_od)) {
    mysqli_stmt_bind_param($stmt_pre_od, "i", $student_id);
    mysqli_stmt_execute($stmt_pre_od);
    mysqli_stmt_bind_result($stmt_pre_od, $approved_pre_od_count);
    mysqli_stmt_fetch($stmt_pre_od);
    mysqli_stmt_close($stmt_pre_od);
}

$activity_feed = [];
$sql_activity = "SELECT leave_type, status, application_date FROM leave_applications WHERE student_id = ? ORDER BY application_date DESC LIMIT 3";
if ($stmt_activity = mysqli_prepare($conn, $sql_activity)) {
    mysqli_stmt_bind_param($stmt_activity, "i", $student_id);
    mysqli_stmt_execute($stmt_activity);
    $result_activity = mysqli_stmt_get_result($stmt_activity);
    while ($row = mysqli_fetch_assoc($result_activity)) {
        $activity_feed[] = $row;
    }
    mysqli_stmt_close($stmt_activity);
}

function time_elapsed_string($datetime, $full = false) {
    $timezone = new DateTimeZone('Asia/Kolkata');
    $now = new DateTime('now', $timezone);
    $ago = new DateTime($datetime, $timezone);
    $diff = $now->diff($ago);
    $days = $diff->days;
    if ($days >= 7) return 'on ' . $ago->format('d F Y');
    if ($days > 0) return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    if ($diff->s > 0) return $diff->s . ' second' . ($diff->s > 1 ? 's' : '') . ' ago';
    return 'just now';
}

include 'partials/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fade-in { animation: fadeIn 0.5s ease-out forwards; opacity: 0; }
        @keyframes blob { 0% { transform: translate(0px, 0px) scale(1); } 33% { transform: translate(30px, -50px) scale(1.1); } 66% { transform: translate(-20px, 20px) scale(0.9); } 100% { transform: translate(0px, 0px) scale(1); } }
        .animate-blob { animation: blob 8s infinite; }
        .animation-delay-2s { animation-delay: 2s; }
        .animation-delay-4s { animation-delay: 4s; }
        .stagger-1 { animation-delay: 0.1s; } .stagger-2 { animation-delay: 0.2s; } .stagger-3 { animation-delay: 0.3s; }
        .stagger-4 { animation-delay: 0.4s; } .stagger-5 { animation-delay: 0.5s; } .stagger-6 { animation-delay: 0.6s; }
        .stagger-7 { animation-delay: 0.7s; } /* Added for new card */
    </style>
</head>
<body class="bg-slate-50 min-h-screen relative overflow-x-hidden">

    <!-- Background elements -->
    <div aria-hidden="true" class="absolute inset-0 z-0 pointer-events-none">
        <div class="absolute top-0 left-0 w-96 h-96 bg-blue-200 rounded-full mix-blend-multiply filter blur-2xl opacity-20 animate-blob"></div>
        <div class="absolute top-0 right-0 w-96 h-96 bg-purple-200 rounded-full mix-blend-multiply filter blur-2xl opacity-20 animate-blob animation-delay-2s"></div>
        <div class="absolute bottom-0 left-1/4 w-96 h-96 bg-pink-200 rounded-full mix-blend-multiply filter blur-2xl opacity-20 animate-blob animation-delay-4s"></div>
    </div>
    
    <div class="relative z-10 flex items-center justify-center min-h-screen p-4 sm:p-6 lg:p-8">
        <div class="max-w-6xl w-full mx-auto bg-white/70 rounded-3xl shadow-2xl p-6 sm:p-8 lg:p-10 border border-gray-200/50 backdrop-blur-2xl">
            
            <!-- Dashboard Header -->
            <header class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 mb-8 sm:mb-10">
                 <!-- ... (header content is unchanged) ... -->
                 <div class="flex items-center gap-4 animate-fade-in stagger-1">
                    <a href="student_profile.php">
                        <div class="w-16 h-16 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-full flex items-center justify-center text-white text-3xl font-bold shadow-lg ring-4 ring-white/50">
                            <?php echo strtoupper(substr($student_name, 0, 1)); ?>
                        </div>
                        
                    </a>
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-black text-gray-800">Welcome, <?php echo htmlspecialchars($student_name); ?>!</h1>
                        <p class="text-gray-500 text-sm sm:text-base">Let's manage your day.</p>
                    </div>
                </div>
                <div class="relative w-full md:w-auto animate-fade-in stagger-2">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <input type="search" placeholder="Search dashboard..." class="w-full md:w-64 pl-10 pr-4 py-2.5 bg-white/80 border border-gray-200 rounded-full focus:ring-2 focus:ring-blue-400 focus:border-blue-400 transition-all" />
                </div>
            </header>

            <!-- Flash Message (unchanged) -->
            <?php if (isset($_SESSION['flash_message'])): ?>
                <!-- ... (flash message html is unchanged) ... -->
            <?php endif; ?>

            <!-- Quick Stats (unchanged) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6 mb-8 sm:mb-10">
                <!-- ... (all 3 stats cards are unchanged) ... -->
                <div class="p-5 bg-white/60 rounded-2xl border border-gray-100/80 shadow-md animate-fade-in stagger-2 flex items-center gap-4">
                    <div class="flex-shrink-0 w-12 h-12 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg></div>
                    <div><p class="text-3xl font-bold text-gray-800"><?= $pending_count ?></p><p class="text-sm font-medium text-gray-500">Pending Applications</p></div>
                </div>
                <div class="p-5 bg-white/60 rounded-2xl border border-gray-100/80 shadow-md animate-fade-in stagger-3 flex items-center gap-4">
                    <div class="flex-shrink-0 w-12 h-12 bg-green-100 text-green-600 rounded-full flex items-center justify-center"><svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></div>
                    <div><p class="text-3xl font-bold text-gray-800"><?= $approved_this_month_count ?></p><p class="text-sm font-medium text-gray-500">Approved This Month</p></div>
                </div>
                <div class="p-5 bg-white/60 rounded-2xl border border-gray-100/80 shadow-md animate-fade-in stagger-4 flex items-center gap-4">
                    <div class="flex-shrink-0 w-12 h-12 bg-purple-100 text-purple-600 rounded-full flex items-center justify-center"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg></div>
                    <div><p class="text-3xl font-bold text-gray-800"><?= $approved_pre_od_count ?></p><p class="text-sm font-medium text-gray-500">Approved Pre-ODs</p></div>
                </div>
            </div>

            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 sm:gap-8">
                <!-- Hero Card: Apply for Leave -->
                <a href="apply_leave.php" class="relative group lg:col-span-2 p-8 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-2xl shadow-xl shadow-blue-500/20 hover:shadow-2xl hover:shadow-blue-500/40 transition-all duration-300 flex flex-col justify-between overflow-hidden animate-fade-in stagger-3">
                    <div class="relative z-10">
                        <h2 class="text-3xl font-black text-white mb-2">Request Time Off</h2>
                        <p class="text-blue-100 max-w-sm mb-6">Need to apply for a leave of absence? Get started here with our simplified application process.</p>
                        <span class="inline-block bg-white text-blue-600 font-bold py-3 px-6 rounded-full shadow-md group-hover:scale-105 group-hover:shadow-lg transition-transform duration-300">Apply Now →</span>
                    </div>
                    <svg class="absolute -bottom-12 -right-12 w-48 h-48 text-white/10 z-0 transform transition-transform duration-500 group-hover:rotate-12 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                </a>
                
                <!-- Card: Application History -->
                <a href="student_leave_history.php" class="group block p-6 bg-white/60 rounded-2xl shadow-lg hover:shadow-xl hover:-translate-y-1 transition-all duration-300 border border-gray-100/80 animate-fade-in stagger-4">
                    <div class="flex items-center justify-center w-12 h-12 bg-indigo-100 text-indigo-600 rounded-lg mb-4 transition-transform duration-300 group-hover:scale-110">
                         <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-1">Application History</h3>
                    <p class="text-gray-600">Review the status of your past and pending leave requests.</p>
                </a>

                <!-- ================= START: NEW CHATBOT CARD ================= -->
                <!-- Use href="#" for a dummy link as requested -->
                <a href="login1.html" class="group block p-6 bg-white/60 rounded-2xl shadow-lg hover:shadow-xl hover:-translate-y-1 transition-all duration-300 border border-gray-100/80 flex flex-col animate-fade-in stagger-5">
                    <div class="flex-grow">
                        <div class="flex items-center justify-center w-12 h-12 bg-teal-100 text-teal-600 rounded-lg mb-4 transition-transform duration-300 group-hover:scale-110 group-hover:rotate-6">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                            </svg>
                        </div>
                        <h3 class="text-xl font-bold text-gray-800 mb-1">AI Assistant</h3>
                        <p class="text-gray-600">Have questions? Get instant answers from our AI-powered helper, 24/7.</p>
                    </div>
                    <div class="mt-6">
                        <span class="inline-flex items-center font-bold text-blue-600 group-hover:text-blue-800 transition-colors">
                            Chat Now
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 ml-1.5 transform transition-transform duration-300 group-hover:translate-x-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                            </svg>
                        </span>
                    </div>
                </a>
                <!-- ================= END: NEW CHATBOT CARD ================= -->


                <!-- Card: Recent Activity (animation delay adjusted) -->
                <div class="lg:col-span-2 p-6 bg-white/60 rounded-2xl shadow-lg border border-gray-100/80 animate-fade-in stagger-6">
                     <!-- ... (Recent activity content is unchanged) ... -->
                     <h3 class="text-xl font-bold text-gray-800 mb-4">Recent Activity</h3>
                    <ul class="space-y-4">
                        <?php if (empty($activity_feed)): ?>
                            <li class="flex items-center gap-4 p-4 bg-gray-50 rounded-lg">
                                <div class="flex-shrink-0 w-8 h-8 bg-gray-200 text-gray-500 rounded-full flex items-center justify-center"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path></svg></div>
                                <div><p class="font-semibold text-gray-600">No recent activity to show.</p><p class="text-xs text-gray-400">Apply for a leave to get started!</p></div>
                            </li>
                        <?php else: ?>
                            <?php foreach ($activity_feed as $activity): ?>
                                <?php
                                    $status = htmlspecialchars($activity['status']);
                                    $icon = ''; $color_class = ''; $text_class = '';
                                    switch ($status) {
                                        case 'Approved': $icon = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>'; $color_class = 'bg-green-100 text-green-600'; $text_class = 'text-green-600'; break;
                                        case 'Rejected': $icon = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>'; $color_class = 'bg-red-100 text-red-600'; $text_class = 'text-red-600'; break;
                                        default: $icon = '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3"></path></svg>'; $color_class = 'bg-yellow-100 text-yellow-600'; $text_class = 'text-yellow-600'; break;
                                    }
                                ?>
                                <li class="flex items-start gap-4">
                                    <div class="flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center <?= $color_class ?>"><?= $icon ?></div>
                                    <div>
                                        <p class="font-semibold text-gray-700">Your <span class="font-bold"><?= htmlspecialchars($activity['leave_type']) ?></span> request was <span class="<?= $text_class ?>"><?= strtolower($status) ?></span>.</p>
                                        <p class="text-xs text-gray-400"><?= time_elapsed_string($activity['application_date']) ?></p>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <!-- PRE-OD BLOCK (animation delay adjusted) -->
                <div class="p-6 bg-white/60 rounded-2xl shadow-lg border border-gray-100/80 flex flex-col animate-fade-in stagger-7">
                    <!-- ... (Pre-OD content is unchanged) ... -->
                    <div class="flex-shrink-0 w-12 h-12 bg-purple-100 text-purple-600 rounded-lg mb-4 flex items-center justify-center">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-1">Pre-OD Portal</h3>
                    <p class="text-gray-600 flex-grow mb-6">Manage your Pre-On-Duty (Pre-OD) applications for events and activities.</p>
                    <div class="mt-auto space-y-3">
                        <a href="apply_pre_od.php" class="group flex items-center justify-center w-full px-5 py-3 font-semibold text-white bg-gradient-to-r from-blue-500 to-purple-600 rounded-lg shadow-md hover:shadow-lg hover:from-blue-600 hover:to-purple-700 transform hover:-translate-y-0.5 transition-all duration-300">
                            <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg> Apply for Pre-OD
                        </a>
                        <a href="my_pre_od_applications.php" class="group flex items-center justify-center w-full px-5 py-3 font-semibold text-gray-700 bg-transparent border-2 border-gray-300 rounded-lg hover:bg-gray-100 hover:border-gray-400 hover:text-gray-800 transition-all duration-300">
                           <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> View History
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Footer Note -->
            <footer class="mt-10 pt-8 text-center text-gray-500 text-sm border-t border-gray-200/80">
                <p>Having trouble? Contact support or visit your <a href="student_profile.php" class="font-semibold text-indigo-600 hover:text-indigo-800 hover:underline">Profile Page</a> to manage your account.</p>
            </footer>
        </div>
    </div>
</body>
</html>