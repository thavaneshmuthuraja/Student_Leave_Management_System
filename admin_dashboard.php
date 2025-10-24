<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>

    <!-- External Fonts and Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- ========== Embedded CSS ========== -->
    <style>
        /* --- Global Styles & Variables --- */
        :root {
            --primary-color: #4A90E2;
            --primary-hover: #357ABD;
            --secondary-color: #F4F5F7;
            --text-color: #4A4A4A;
            --text-light: #9B9B9B;
            --border-color: #E4E7EB;
            --bg-color: #F9FAFB;
            --sidebar-bg: #1F2937;
            --sidebar-text: #D1D5DB;
            --sidebar-active: #4A90E2;
            --font-family: 'Poppins', sans-serif;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: var(--font-family);
            background-color: var(--bg-color);
            color: var(--text-color);
        }

        /* --- Main Layout --- */
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* --- Sidebar --- */
        .sidebar {
            width: 260px;
            background-color: var(--sidebar-bg);
            color: var(--sidebar-text);
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100%;
            transition: width 0.3s ease;
        }

        .sidebar-header {
            display: flex;
            align-items: center;
            padding: 24px 20px;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .logo-icon {
            margin-right: 12px;
        }

        .sidebar-nav {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            padding-top: 20px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            padding: 14px 20px;
            margin: 4px 10px;
            border-radius: 8px;
            text-decoration: none;
            color: var(--sidebar-text);
            font-weight: 500;
            transition: background-color 0.2s, color 0.2s;
        }

        .nav-item i {
            font-size: 1.1rem;
            width: 24px;
            text-align: center;
            margin-right: 16px;
        }

        .nav-item:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        .nav-item.active {
            background-color: var(--sidebar-active);
            color: #fff;
            font-weight: 600;
        }

        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid #374151;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .user-profile {
            display: flex;
            align-items: center;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 12px;
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 600;
            font-size: 0.9rem;
            color: #fff;
        }

        .user-role {
            font-size: 0.8rem;
            color: var(--text-light);
        }

        .logout-button {
            background: none;
            border: none;
            color: var(--sidebar-text);
            font-size: 1.2rem;
            cursor: pointer;
            padding: 8px;
            border-radius: 50%;
            transition: background-color 0.2s;
        }

        .logout-button:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        /* --- Main Content --- */
        .main-content {
            flex-grow: 1;
            margin-left: 260px; /* Same as sidebar width */
            padding: 30px;
            transition: margin-left 0.3s ease;
        }

        .main-header {
            margin-bottom: 30px;
        }

        .main-header h1 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .main-header p {
            color: var(--text-light);
            font-size: 1rem;
        }

        /* --- Card Grid --- */
        .card-grid {
            display: grid;
            /* MODIFIED: Increased min-width and gap */
            grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));
            gap: 35px;
        }

        /* NEW: Style for the link wrapping the card */
        .card-link {
            text-decoration: none;
            color: inherit;
            display: block; /* Ensures the link takes up the full grid space */
        }

        .card {
            background-color: #fff;
            border-radius: 12px;
            border: 1px solid var(--border-color);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            display: flex;
            flex-direction: column;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            height: 100%; /* Make cards in a row equal height */
        }
        
        /* MODIFIED: Add cursor pointer to indicate it's clickable */
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.08);
            cursor: pointer;
        }

        .card-header {
            /* MODIFIED: Increased padding */
            padding: 24px;
            display: flex;
            align-items: center;
            border-bottom: 1px solid var(--border-color);
        }

        .card-icon {
            /* MODIFIED: Increased font-size and margin */
            font-size: 1.8rem;
            color: var(--primary-color);
            margin-right: 18px;
        }

        .card-header h2 {
            /* MODIFIED: Increased font-size */
            font-size: 1.25rem;
            font-weight: 600;
        }

        .card-body {
            /* MODIFIED: Increased padding */
            padding: 24px;
            flex-grow: 1; /* This makes the body take up available space */
        }

        .card-description {
            /* MODIFIED: Increased font-size and line-height */
            font-size: 1rem;
            color: var(--text-light);
            line-height: 1.6;
        }
        
        .card-footer {
            /* MODIFIED: Increased padding */
            padding: 24px;
            border-top: 1px solid var(--border-color);
            background-color: #fff;
            border-bottom-left-radius: 12px;
            border-bottom-right-radius: 12px;
            display: flex;
            justify-content: flex-end;
            align-items: center;
            font-weight: 600;
            color: var(--primary-color);
            transition: background-color 0.2s ease;
        }
        
        .card:hover .card-footer {
            background-color: #F9FAFB; /* Subtle background change on hover */
        }
        
        .card-footer i {
            margin-left: 8px;
            transition: transform 0.2s ease;
        }
        
        .card:hover .card-footer i {
            transform: translateX(5px); /* Animate arrow on hover */
        }

        /* --- Responsive Design --- */
        @media (max-width: 1200px) {
            .card-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 992px) {
            .sidebar {
                width: 78px;
            }
            .sidebar:hover {
                width: 260px;
            }
            .sidebar .logo-text, .sidebar .nav-item span, .sidebar .user-info {
                display: none;
            }
            .sidebar:hover .logo-text, .sidebar:hover .nav-item span, .sidebar:hover .user-info {
                display: inline-block;
            }
             .main-content {
                margin-left: 78px;
            }
        }

        @media (max-width: 768px) {
            .card-grid {
                grid-template-columns: 1fr;
            }
            .main-content {
                margin-left: 0;
            }
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }
            .dashboard-container {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>

    <div class="dashboard-container">
        <!-- ===== Sidebar ===== -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <i class="fas fa-university logo-icon"></i>
                <span class="logo-text">AdminSpace</span>
            </div>
            <nav class="sidebar-nav">
                <a href="admin_dashboard.php" class="nav-item active"><i class="fas fa-tachograph-alt"></i><span>Dashboard</span></a>
                <a href="students.php" class="nav-item"><i class="fas fa-user-graduate"></i><span>Students</span></a>
                <a href="faculty.php" class="nav-item"><i class="fas fa-chalkboard-teacher"></i><span>Faculty</span></a>
                <a href="#" class="nav-item"><i class="fas fa-file-alt"></i><span>Reports</span></a>
                <a href="#" class="nav-item"><i class="fas fa-cog"></i><span>Settings</span></a>
            </nav>
            <div class="sidebar-footer">
                <div class="user-profile">
                    <img src="https://placehold.co/40x40/737373/FFFFFF?text=AD" alt="AD" class="user-avatar">
                    <div class="user-info">
                        <span class="user-name">Admin</span>
                        <span class="user-role">Administrator</span>
                    </div>
                </div>
                <form action="logout.php" method="post" style="margin: 0;">
                    <button type="submit" class="logout-button" title="Logout">
                        <i class="fas fa-sign-out-alt"></i>
                    </button>
                </form>
            </div>
        </aside>

        <!-- ===== Main Content ===== -->
        <main class="main-content">
            <header class="main-header">
                <h1>Admin Dashboard</h1>
                <p>Select a task to continue.</p>
            </header>

            <div class="card-grid">

                <!-- Card 1: Add General File Link -->
                <a href="add.php" class="card-link">
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-cloud-upload-alt card-icon"></i>
                            <h2>Add General File</h2>
                        </div>
                        <div class="card-body">
                            <p class="card-description">Upload circulars, notices, or other general documents for the institution.</p>
                        </div>
                        <div class="card-footer">
                            <span>Manage Files</span>
                            <i class="fas fa-arrow-right"></i>
                        </div>
                    </div>
                </a>

                <!-- Card 2: Map Advisor File Link -->
                <a href="map_advisor.php" class="card-link">
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-user-tie card-icon"></i>
                            <h2>Map Advisors to Students</h2>
                        </div>
                        <div class="card-body">
                            <p class="card-description">Assign academic advisors to students by uploading a pre-formatted mapping file.</p>
                        </div>
                        <div class="card-footer">
                            <span>Go to Mapping</span>
                            <i class="fas fa-arrow-right"></i>
                        </div>
                    </div>
                </a>

                <!-- Card 3: Map HOD File Link -->
                <a href="map_hod_to_students.php" class="card-link">
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-sitemap card-icon"></i>
                            <h2>Map HOD to Department</h2>
                        </div>
                        <div class="card-body">
                            <p class="card-description">Assign Heads of Department to their respective departments via a file upload.</p>
                        </div>
                        <div class="card-footer">
                            <span>Go to Mapping</span>
                            <i class="fas fa-arrow-right"></i>
                        </div>
                    </div>
                </a>

                <!-- NEW Card 4: Reassign Advisor -->
                <a href="reassign_advisor.php" class="card-link">
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-exchange-alt card-icon"></i>
                            <h2>Reassign Advisor</h2>
                        </div>
                        <div class="card-body">
                            <p class="card-description">Change the assigned advisor for a specific student or group of students.</p>
                        </div>
                        <div class="card-footer">
                            <span>Go to Reassignment</span>
                            <i class="fas fa-arrow-right"></i>
                        </div>
                    </div>
                </a>
                
            </div>
        </main>
    </div>

</body>
</html>