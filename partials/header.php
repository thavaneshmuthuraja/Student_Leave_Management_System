<?php
// =========================================================================
//                             PHP LOGIC & SETUP
// =========================================================================
if (!defined('BASE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'];
    $project_folder_name = '/leave_management_system'; // CHANGE THIS IF YOUR FOLDER IS DIFFERENT
    $script_path_from_root = dirname($_SERVER['SCRIPT_NAME']);
    if (strpos($script_path_from_root, $project_folder_name) !== false) {
        $base_path_segment = substr($script_path_from_root, 0, strpos($script_path_from_root, $project_folder_name) + strlen($project_folder_name));
    } else {
        $base_path_segment = rtrim($script_path_from_root, '/');
        if ($base_path_segment === '' && $project_folder_name !== '/') {
             $base_path_segment = $project_folder_name;
        }
    }
    define('BASE_URL', $protocol . $host . rtrim($base_path_segment, '/') . '/');
}
function is_active($page_name) {
    if (is_array($page_name)) {
        foreach ($page_name as $page) { if (basename($_SERVER['PHP_SELF']) == $page) return 'active'; }
    } else { if (basename($_SERVER['PHP_SELF']) == $page_name) return 'active'; }
    return '';
}

// =========================================================================
// THE DUPLICATE FUNCTION HAS BEEN REMOVED FROM HERE
// =========================================================================
// The `generate_initial_avatar()` function is now correctly loaded only 
// from your 'config.php' file, which prevents the "Cannot redeclare" error.
// =========================================================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LearnWays</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- CSS STYLES (Unchanged) -->
    <style>
        :root {
            --primary-color: #4a55a2; --secondary-color: #7895cb; --text-color: #343a40;
            --background-color: #f8f9fa; --border-color: #dee2e6; --white: #ffffff;
            --shadow: 0 4px 15px rgba(0, 0, 0, 0.07); --font-family: 'Poppins', sans-serif;
            --danger-color: #ef4444; --danger-light: #fee2e2;
        }
        body { font-family: var(--font-family); background-color: var(--background-color); color: var(--text-color); margin: 0; padding-top: 70px; }
        .site-header { background-color: var(--white); position: fixed; top: 0; left: 0; width: 100%; height: 70px; box-shadow: var(--shadow); z-index: 1000; display: flex; align-items: center; transition: top 0.3s ease-in-out; }
        .header-container { width: 90%; max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .site-logo { text-decoration: none; font-weight: 600; font-size: 1.25rem; color: var(--primary-color); flex-shrink: 0; }
        .header-nav-actions { display: flex; align-items: center; gap: 1.5rem; }
        .primary-navigation { display: flex; gap: 1.5rem; }
        .nav-link { text-decoration: none; color: var(--text-color); font-weight: 500; padding: 0.5rem 0.25rem; position: relative; transition: color 0.3s ease; }
        .nav-link::after { content: ''; position: absolute; bottom: 0; left: 0; width: 100%; height: 2px; background-color: var(--primary-color); transform: scaleX(0); transform-origin: bottom right; transition: transform 0.3s ease-out; }
        .nav-link:hover, .nav-link.active { color: var(--primary-color); }
        .nav-link:hover::after, .nav-link.active::after { transform: scaleX(1); transform-origin: bottom left; }
        .user-actions { display: flex; align-items: center; gap: 1rem; }
        .login-icon-button { display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; background-color: #eef2ff; border-radius: 50%; color: var(--primary-color); font-size: 1.1rem; text-decoration: none; transition: all 0.3s ease; }
        .login-icon-button:hover { background-color: var(--primary-color); color: var(--white); transform: translateY(-2px) scale(1.05); box-shadow: 0 6px 12px rgba(74, 85, 162, 0.2); }
        .logout-icon-button { display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; background-color: var(--danger-light); border-radius: 50%; color: var(--danger-color); font-size: 1.1rem; text-decoration: none; transition: all 0.3s ease; }
        .logout-icon-button:hover { background-color: var(--danger-color); color: var(--white); transform: translateY(-2px) scale(1.05); box-shadow: 0 6px 12px rgba(239, 68, 68, 0.2); }
        .profile-dropdown { position: relative; }
        .profile-trigger { background: none; border: none; padding: 0; cursor: pointer; border-radius: 50%; display: block; transition: transform 0.2s ease; }
        .profile-trigger:hover { transform: scale(1.05); }
        .profile-trigger .avatar-initials { display: block; width: 40px; height: 40px; border-radius: 50%; border: 2px solid var(--primary-color); object-fit: cover; box-sizing: border-box; }
        .dropdown-content { position: absolute; top: calc(100% + 15px); right: 0; background-color: var(--white); border-radius: 8px; box-shadow: var(--shadow); min-width: 240px; overflow: hidden; opacity: 0; visibility: hidden; transform: translateY(-10px); transition: opacity 0.3s ease, transform 0.3s ease, visibility 0.3s; }
        .profile-dropdown.active .dropdown-content { opacity: 1; visibility: visible; transform: translateY(0); }
        .dropdown-header { padding: 1rem; border-bottom: 1px solid var(--border-color); }
        .user-name { display: block; font-weight: 600; }
        .user-role { display: block; font-size: 0.85rem; color: var(--secondary-color); }
        .dropdown-menu { list-style: none; padding: 0.5rem 0; margin: 0; }
        .dropdown-menu li a { display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem 1rem; text-decoration: none; color: var(--text-color); font-weight: 500; transition: background-color 0.2s ease; }
        .dropdown-menu li a:hover { background-color: #f1f5f9; }
        .dropdown-menu li a i { width: 20px; text-align: center; color: var(--secondary-color); }
        .dropdown-menu .logout-link { color: var(--danger-color); }
        .dropdown-menu .logout-link:hover { color: #c53030; }
        .mobile-nav-toggle { display: none; background: none; border: none; cursor: pointer; font-size: 1.5rem; color: var(--primary-color); z-index: 1001; }
        .sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border-width: 0; }
        .mobile-nav-toggle .icon-close { display: none; }
        body.nav-open .mobile-nav-toggle .icon-open { display: none; }
        body.nav-open .mobile-nav-toggle .icon-close { display: block; }
        body.nav-open { overflow: hidden; }
        @media (max-width: 768px) {
            .header-nav-actions { gap: 1rem; }
            .primary-navigation { display: none; }
            body.nav-open .primary-navigation { display: flex; position: fixed; inset: 70px 0 0 0; flex-direction: column; padding: 2rem; gap: 2rem; background: hsl(0 0% 100% / 0.95); backdrop-filter: blur(1rem); }
            .nav-link { font-size: 1.2rem; }
            .mobile-nav-toggle { display: block; }
        }
    </style>
</head>
<body>
    <script>
        // JAVASCRIPT (Unchanged)
        document.addEventListener('DOMContentLoaded', function() {
            const mobileNavToggle = document.querySelector('.mobile-nav-toggle');
            if (mobileNavToggle) { 
                mobileNavToggle.addEventListener('click', () => { 
                    document.body.classList.toggle('nav-open'); 
                    const isNavOpen = document.body.classList.contains('nav-open');
                    mobileNavToggle.setAttribute('aria-expanded', isNavOpen);
                }); 
            }
            const profileDropdown = document.querySelector('.profile-dropdown');
            if (profileDropdown) {
                const trigger = profileDropdown.querySelector('.profile-trigger');
                trigger.addEventListener('click', (event) => { event.stopPropagation(); profileDropdown.classList.toggle('active'); });
                document.addEventListener('click', (event) => { if (profileDropdown.classList.contains('active') && !profileDropdown.contains(event.target)) { profileDropdown.classList.remove('active'); } });
                document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && profileDropdown.classList.contains('active')) { profileDropdown.classList.remove('active'); } });
            }
            const header = document.querySelector('.site-header');
            if(header) {
                const headerHeight = header.offsetHeight;
                let lastScrollY = window.scrollY;
                window.addEventListener('scroll', () => {
                    const currentScrollY = window.scrollY;
                    if (currentScrollY > lastScrollY && currentScrollY > headerHeight) {
                        header.style.top = `-${headerHeight}px`;
                    } else {
                        header.style.top = '0';
                    }
                    lastScrollY = currentScrollY;
                });
            }
        });
    </script>

    <!-- HEADER HTML (Unchanged) -->
    <header class="site-header">
        <div class="header-container">
            <a href="<?php echo BASE_URL; ?>index.php" class="site-logo">
                <span>LearnWays</span>
            </a>
            <div class="header-nav-actions">
                <nav class="primary-navigation" id="primary-navigation">
                    <a href="<?php echo BASE_URL; ?>index.php" class="nav-link <?php echo is_active('index.php'); ?>">Home</a>
                    <?php if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
                        <?php
                        $dashboard_url = ''; $dashboard_text = 'Dashboard'; $dashboard_page_name = '';
                        if (isset($_SESSION['user_type'])) {
                            if ($_SESSION['user_type'] === 'student') {
                                $dashboard_url = BASE_URL . 'student_dashboard.php'; $dashboard_text = 'Student Dashboard'; $dashboard_page_name = 'student_dashboard.php';
                            } elseif ($_SESSION['user_type'] === 'teacher') {
                                $dashboard_url = BASE_URL . 'teacher_dashboard.php'; $dashboard_text = 'Teacher Dashboard'; $dashboard_page_name = 'teacher_dashboard.php';
                            }
                        }
                        if (!empty($dashboard_url)): ?>
                            <a href="<?php echo htmlspecialchars($dashboard_url); ?>" class="nav-link <?php echo is_active($dashboard_page_name); ?>"><?php echo $dashboard_text; ?></a>
                        <?php endif; ?>
                    <?php endif; ?>
                </nav>
                <div class="user-actions">
                    <?php if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
                        <?php $profile_url = (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'student') ? BASE_URL . 'profile_student.php' : BASE_URL . 'profile_teacher.php'; ?>
                        <a href="<?php echo BASE_URL; ?>logout.php" class="logout-icon-button" title="Logout" aria-label="Logout">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i>
                        </a>
                        <div class="profile-dropdown">
                            <button type="button" class="profile-trigger" aria-label="Open user menu" aria-haspopup="true">
                                <?php if (function_exists('generate_initial_avatar') && isset($_SESSION["name"])) echo generate_initial_avatar($_SESSION["name"], 40); ?>
                            </button>
                            <div class="dropdown-content">
                                <div class="dropdown-header">
                                    <span class="user-name"><?php echo htmlspecialchars($_SESSION["name"] ?? 'User'); ?></span>
                                    <span class="user-role"><?php echo htmlspecialchars(ucfirst($_SESSION["user_type"] ?? 'Guest')); ?></span>
                                </div>
                                <ul class="dropdown-menu" role="menu">
                                    <li><a href="<?php echo htmlspecialchars($profile_url); ?>" role="menuitem"><i class="fa-solid fa-user-pen"></i> My Profile</a></li>
                                    <li><a href="<?php echo BASE_URL; ?>logout.php" class="logout-link" role="menuitem"><i class="fa-solid fa-arrow-right-from-bracket"></i> Logout</a></li>
                                </ul>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="<?php echo BASE_URL; ?>index.php" class="login-icon-button" title="Login / Sign Up" aria-label="Login or Sign Up">
                            <i class="fa-solid fa-right-to-bracket"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <button class="mobile-nav-toggle" aria-controls="primary-navigation" aria-expanded="false">
                <span class="sr-only">Menu</span>
                <i class="fa-solid fa-bars-staggered icon-open"></i>
                <i class="fa-solid fa-xmark icon-close"></i>
            </button>
        </div>
    </header>

    <main class="main-content-area">
        <!-- Main page content starts here -->