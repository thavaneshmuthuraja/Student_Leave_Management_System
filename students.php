<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students Roster - Admin Dashboard</title>

    <!-- External Fonts and Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <!-- ========== Embedded CSS ========== -->
    <style>
        :root {
            /* MODIFIED: Font family changed to Poppins to match the reference */
            --font-family: 'Poppins', sans-serif; 
            
            /* MODIFIED: These color variables are updated to match your reference file */
            --primary-color: #4A90E2; 
            --primary-hover: #357ABD; 
            --secondary-color: #F4F5F7;
            --text-color: #4A4A4A;
            --text-light: #9B9B9B;
            --border-color: #E4E7EB;
            --bg-color: #F9FAFB;
            --sidebar-bg: #1F2937; /* <-- Changed from #111827 */
            --sidebar-text: #D1D5DB; /* <-- Changed from #9CA3AF */
            --sidebar-active: #4A90E2; 
            
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05); 
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: var(--font-family); background-color: var(--bg-color); color: var(--text-color); }
        a { text-decoration: none; color: var(--primary-color); }

        .dashboard-container { display: flex; min-height: 100vh; }

        /* --- Sidebar Styles (Updated to match reference) --- */
        .sidebar { width: 260px; background-color: var(--sidebar-bg); color: var(--sidebar-text); display: flex; flex-direction: column; position: fixed; height: 100%; transition: width 0.3s ease; z-index: 200;}
        .sidebar-header { display: flex; align-items: center; padding: 24px 20px; font-size: 1.5rem; font-weight: 600; }
        .logo-icon { margin-right: 12px; }
        .sidebar-nav { flex-grow: 1; display: flex; flex-direction: column; padding-top: 20px; }
        .nav-item { display: flex; align-items: center; padding: 14px 20px; margin: 4px 10px; border-radius: 8px; text-decoration: none; color: var(--sidebar-text); font-weight: 500; transition: background-color 0.2s, color 0.2s; }
        .nav-item i { font-size: 1.1rem; width: 24px; text-align: center; margin-right: 16px; }
        .nav-item:hover { background-color: rgba(255, 255, 255, 0.1); } /* <-- Changed from 0.05 */
        .nav-item.active { background-color: var(--sidebar-active); color: #fff; font-weight: 600; }
        .sidebar-footer { padding: 20px; border-top: 1px solid #374151; }
        .user-profile { display: flex; align-items: center; justify-content: space-between; }
        .user-info { display: flex; align-items: center; gap: 12px; }
        .user-avatar { width: 40px; height: 40px; border-radius: 50%; }
        .user-details span { display: block; }
        .user-name { font-weight: 600; font-size: 0.9rem; color: #fff; }
        .user-role { font-size: 0.8rem; color: var(--text-light); }
        .logout-button { background: none; border: none; color: var(--sidebar-text); font-size: 1.2rem; cursor: pointer; padding: 8px; border-radius: 50%; transition: background-color 0.2s; }
        .logout-button:hover { background-color: rgba(255, 255, 255, 0.1); }

        /* --- Main Content Area (font changed via :root) --- */
        .main-content { flex-grow: 1; margin-left: 260px; padding: 30px; transition: margin-left 0.3s ease; }
        .main-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 25px; }
        .header-title h1 { font-size: 1.75rem; font-weight: 700; }
        .header-title p { color: var(--text-light); font-size: 0.9rem; margin-top: 4px; }
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; border: 1px solid transparent; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.2s; font-size: 0.9rem; }
        .btn-primary { background-color: var(--primary-color); color: #fff; box-shadow: var(--shadow-sm); }
        .btn-primary:hover { background-color: var(--primary-hover); transform: translateY(-1px); box-shadow: var(--shadow-md); }
        .btn-secondary { background-color: #fff; color: var(--text-color); border-color: var(--border-color); }
        .btn-secondary:hover { background-color: #f7f7f7; }

        /* --- Roster Controls: Search & Filter Button --- */
        .roster-controls { display: flex; gap: 1rem; margin-bottom: 20px; }
        .search-container { position: relative; flex-grow: 1; }
        .search-container i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #ccc; }
        #searchInput { width: 100%; padding: 12px 16px 12px 40px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 0.95rem; font-family: var(--font-family); }
        #searchInput:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.2); outline: none; }
        
        /* --- Table Container & Styles --- */
        .table-container { background-color: #fff; border-radius: 12px; border: 1px solid var(--border-color); box-shadow: var(--shadow-md); overflow: hidden; }
        .table-wrapper { overflow-x: auto; }
        .content-table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        .content-table thead tr { background-color: #F9FAFB; color: var(--text-light); text-align: left; font-weight: 600; text-transform: uppercase; font-size: 0.75rem; letter-spacing: 0.05em; }
        .content-table th { padding: 12px 20px; white-space: nowrap; }
        .content-table th.sortable { cursor: pointer; transition: color 0.2s; }
        .content-table th.sortable:hover { color: var(--text-color); }
        .content-table th .sort-icon { margin-left: 8px; color: #ccc; }
        .content-table th.sort-asc .sort-icon, .content-table th.sort-desc .sort-icon { color: var(--text-color); }
        .content-table td { padding: 15px 20px; border-top: 1px solid var(--border-color); white-space: nowrap; }
        .student-name-cell { display: flex; align-items: center; gap: 12px; font-weight: 500; }
        .status-badge { padding: 4px 10px; border-radius: 16px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; }
        .status-active { background-color: #E6F7F0; color: #0D9488; }
        .status-on-leave { background-color: #FEF3C7; color: #D97706; }
        .action-buttons a { color: var(--text-light); margin: 0 6px; font-size: 1.1rem; transition: color 0.2s; }
        .action-buttons a:hover { color: var(--primary-color); }

        /* --- Pagination Styles --- */
        .pagination-container { padding: 20px; display: flex; justify-content: space-between; align-items: center; font-size: 0.9rem; color: var(--text-light); }
        .pagination-controls button, .pagination-controls a { border: 1px solid var(--border-color); background-color: #fff; padding: 8px 12px; margin: 0 2px; border-radius: 6px; cursor: pointer; transition: all 0.2s; }
        .pagination-controls button:disabled { opacity: 0.5; cursor: not-allowed; }
        .pagination-controls a.active, .pagination-controls button:not(:disabled):hover { background-color: var(--primary-color); color: #fff; border-color: var(--primary-color); }
        
        /* --- Filter Sidebar --- */
        .filter-sidebar { position: fixed; top: 0; right: -350px; width: 350px; height: 100%; background-color: #fff; z-index: 150; box-shadow: -10px 0 25px -5px rgba(0,0,0,0.1); transition: right 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94); border-left: 1px solid var(--border-color); display: flex; flex-direction: column; }
        .filter-sidebar.open { right: 0; }
        .filter-header { padding: 20px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); }
        .filter-header h3 { font-size: 1.1rem; }
        #closeFilterBtn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-light); }
        .filter-body { padding: 25px; flex-grow: 1; overflow-y: auto; }
        .filter-group { margin-bottom: 25px; }
        .filter-group label { display: block; font-weight: 600; margin-bottom: 8px; font-size: 0.9rem; }
        .filter-group select, .filter-group input { width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid var(--border-color); font-size: 0.95rem; font-family: var(--font-family); }
        .filter-footer { padding: 20px; border-top: 1px solid var(--border-color); display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }

        /* --- General & Responsive --- */
        .empty-state { text-align: center; padding: 60px 20px; }
        .empty-state i { font-size: 3rem; color: #e4e7eb; margin-bottom: 15px; }
        .empty-state h4 { font-size: 1.1rem; font-weight: 600; }
        @media (max-width: 992px) { .main-content { margin-left: 0; } .sidebar { left: -260px; } /* Mobile nav would need a toggle button */ }
    </style>
</head>
<body>

    <div class="dashboard-container">
        <!-- ===== PHP Data Fetching ===== -->
        <?php
            // Using a try-catch block for cleaner error handling
            try {
                // IMPORTANT: In a real app, use a config file for credentials
                $conn = new mysqli("localhost", "root", "", "leave_system_db");
                if ($conn->connect_error) {
                    throw new Exception("Connection failed: " . $conn->connect_error);
                }

                // Fetch all student data once. We'll filter/sort/paginate with JS
                // We add a 'status' column for demonstration. In a real DB, you'd have this column.
                $sql = "SELECT id, roll_number, full_name, email, department, batch_year, section, phone_number, 
                        (CASE WHEN id % 5 = 0 THEN 'On-Leave' ELSE 'Active' END) as status
                        FROM students ORDER BY full_name ASC";
                $result = $conn->query($sql);
                $students_data = [];
                if ($result) {
                    $students_data = $result->fetch_all(MYSQLI_ASSOC);
                }

                // Get distinct values for filter sidebar
                $departments = $conn->query("SELECT DISTINCT department FROM students ORDER BY department ASC")->fetch_all(MYSQLI_ASSOC);
                $batch_years = $conn->query("SELECT DISTINCT batch_year FROM students ORDER BY batch_year DESC")->fetch_all(MYSQLI_ASSOC);
                $sections = $conn->query("SELECT DISTINCT section FROM students WHERE section IS NOT NULL AND section != '' ORDER BY section ASC")->fetch_all(MYSQLI_ASSOC);
                
                $conn->close();

            } catch (Exception $e) {
                // A simple but effective error display
                die("<div style='padding: 2rem; background-color: #FFF0F0; color: #C53030; border: 1px solid #C53030;'>
                    <strong>Database Error:</strong> " . htmlspecialchars($e->getMessage()) . 
                "</div>");
            }
        ?>

        <!-- ===== Sidebar ===== -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <i class="fas fa-university logo-icon"></i>
                <span class="logo-text">AdminSpace</span>
            </div>
            <nav class="sidebar-nav">
                <a href="admin_dashboard.php" class="nav-item"><i class="fas fa-tachograph-alt"></i><span>Dashboard</span></a>
                <a href="students.php" class="nav-item active"><i class="fas fa-user-graduate"></i><span>Students</span></a>
                <a href="faculty.php" class="nav-item"><i class="fas fa-chalkboard-teacher"></i><span>Faculty</span></a>
                <a href="#" class="nav-item"><i class="fas fa-file-alt"></i><span>Reports</span></a>
                <a href="#" class="nav-item"><i class="fas fa-cog"></i><span>Settings</span></a>
            </nav>
            <div class="sidebar-footer">
                 <div class="user-profile">
                    <div class="user-info">
                        <img src="https://placehold.co/40x40/737373/FFFFFF?text=AD" alt="Admin" class="user-avatar">
                        <div class="user-details">
                            <span class="user-name">Admin</span>
                            <span class="user-role">Administrator</span>
                        </div>
                    </div>
                    <form action="logout.php" method="post">
                        <button type="submit" class="logout-button" title="Logout">
                            <i class="fas fa-sign-out-alt"></i>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- ===== Main Content ===== -->
        <main class="main-content">
            <header class="main-header">
                <div class="header-title">
                    <h1>Students Roster</h1>
                    <p>Manage and view all registered students in the system.</p>
                </div>
            </header>

            <div class="roster-controls">
                <div class="search-container">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search by name, roll number, or email...">
                </div>
                <button id="openFilterBtn" class="btn btn-secondary">
                    <i class="fas fa-filter"></i> Filters
                </button>
            </div>

            <div class="table-container">
                <div class="table-wrapper">
                    <table class="content-table">
                        <thead>
                            <tr>
                                <th class="sortable" data-sort="full_name">Name <i class="sort-icon fas fa-sort"></i></th>
                                <th class="sortable" data-sort="roll_number">Roll Number <i class="sort-icon fas fa-sort"></i></th>
                                <th class="sortable" data-sort="department">Department <i class="sort-icon fas fa-sort"></i></th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="studentsTableBody">
                            <!-- Student rows will be injected here by JavaScript -->
                        </tbody>
                    </table>
                </div>
                <div class="pagination-container">
                    <div id="pagination-info"></div>
                    <div class="pagination-controls" id="pagination-controls"></div>
                </div>
            </div>
        </main>
        
        <!-- ===== Filter Sidebar ===== -->
        <aside class="filter-sidebar" id="filterSidebar">
            <div class="filter-header">
                <h3>Filter Students</h3>
                <button id="closeFilterBtn">×</button>
            </div>
            <form id="filterForm">
                <div class="filter-body">
                    <div class="filter-group">
                        <label for="filterDepartment">Department</label>
                        <select name="department" id="filterDepartment">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo htmlspecialchars($dept['department']); ?>"><?php echo htmlspecialchars($dept['department']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="filterBatch">Batch Year</label>
                        <select name="batch" id="filterBatch">
                            <option value="">All Batches</option>
                            <?php foreach ($batch_years as $batch): ?>
                                <option value="<?php echo htmlspecialchars($batch['batch_year']); ?>"><?php echo htmlspecialchars($batch['batch_year']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="filterSection">Section</label>
                        <select name="section" id="filterSection">
                            <option value="">All Sections</option>
                            <?php foreach ($sections as $sec): ?>
                                <option value="<?php echo htmlspecialchars($sec['section']); ?>"><?php echo htmlspecialchars($sec['section']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                     <div class="filter-group">
                        <label for="filterStatus">Status</label>
                        <select name="status" id="filterStatus">
                            <option value="">All Statuses</option>
                            <option value="Active">Active</option>
                            <option value="On-Leave">On-Leave</option>
                        </select>
                    </div>
                </div>
                <div class="filter-footer">
                    <button type="reset" id="clearFiltersBtn" class="btn btn-secondary">Clear Filters</button>
                    <button type="submit" id="applyFiltersBtn" class="btn btn-primary">Apply Filters</button>
                </div>
            </form>
        </aside>
    </div>

    <!-- ========== JavaScript Logic (unchanged) ========== -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // --- PHP data to JS ---
            const allStudents = <?php echo json_encode($students_data); ?>;
            let filteredStudents = [...allStudents];
            
            // --- State Variables ---
            let currentPage = 1;
            const rowsPerPage = 10;
            let sortColumn = 'full_name';
            let sortDirection = 'asc';

            // --- DOM Elements ---
            const tableBody = document.getElementById('studentsTableBody');
            const searchInput = document.getElementById('searchInput');
            const filterForm = document.getElementById('filterForm');
            const clearFiltersBtn = document.getElementById('clearFiltersBtn');
            const paginationInfo = document.getElementById('pagination-info');
            const paginationControls = document.getElementById('pagination-controls');
            const filterSidebar = document.getElementById('filterSidebar');
            const openFilterBtn = document.getElementById('openFilterBtn');
            const closeFilterBtn = document.getElementById('closeFilterBtn');

            // --- Main Function to Render Everything ---
            function render() {
                // 1. Apply Filters
                applyAllFilters();
                
                // 2. Apply Sorting
                sortData();

                // 3. Render Table and Pagination
                renderTable();
                renderPagination();
            }

            // --- Filtering Logic ---
            function applyAllFilters() {
                const searchVal = searchInput.value.toLowerCase();
                
                const filterDept = document.getElementById('filterDepartment').value;
                const filterBatch = document.getElementById('filterBatch').value;
                const filterSection = document.getElementById('filterSection').value;
                const filterStatus = document.getElementById('filterStatus').value;
                
                filteredStudents = allStudents.filter(student => {
                    const matchesSearch = searchVal === '' ||
                        student.full_name.toLowerCase().includes(searchVal) ||
                        student.roll_number.toLowerCase().includes(searchVal) ||
                        student.email.toLowerCase().includes(searchVal);
                    
                    const matchesDept = filterDept === '' || student.department === filterDept;
                    const matchesBatch = filterBatch === '' || student.batch_year === filterBatch;
                    const matchesSection = filterSection === '' || student.section === filterSection;
                    const matchesStatus = filterStatus === '' || student.status === filterStatus;

                    return matchesSearch && matchesDept && matchesBatch && matchesSection && matchesStatus;
                });
                currentPage = 1; // Reset to first page after filtering
            }

            // --- Sorting Logic ---
            function sortData() {
                filteredStudents.sort((a, b) => {
                    let valA = a[sortColumn];
                    let valB = b[sortColumn];

                    if (typeof valA === 'string') {
                        valA = valA.toLowerCase();
                        valB = valB.toLowerCase();
                    }

                    if (valA < valB) return sortDirection === 'asc' ? -1 : 1;
                    if (valA > valB) return sortDirection === 'asc' ? 1 : -1;
                    return 0;
                });
            }

            // --- Rendering Table Rows ---
            function renderTable() {
                tableBody.innerHTML = '';
                if (filteredStudents.length === 0) {
                    tableBody.innerHTML = `<tr><td colspan="5"><div class="empty-state">
                        <i class="fas fa-search"></i>
                        <h4>No Students Found</h4>
                        <p>Try adjusting your search or filter criteria.</p>
                    </div></td></tr>`;
                    return;
                }

                const start = (currentPage - 1) * rowsPerPage;
                const end = start + rowsPerPage;
                const paginatedStudents = filteredStudents.slice(start, end);

                paginatedStudents.forEach(student => {
                    const statusClass = student.status === 'Active' ? 'status-active' : 'status-on-leave';
                    const row = `
                        <tr>
                            <td class="student-name-cell">
                                ${student.full_name}
                            </td>
                            <td>${student.roll_number}</td>
                            <td>${student.department}</td>
                            <td><span class="status-badge ${statusClass}">${student.status}</span></td>
                            <td class="action-buttons">
                                <a href="view_student.php?id=${student.id}" title="View Details"><i class="fas fa-eye"></i></a>
                                <a href="edit_student.php?id=${student.id}" title="Edit Student"><i class="fas fa-pencil-alt"></i></a>
                            </td>
                        </tr>
                    `;
                    tableBody.insertAdjacentHTML('beforeend', row);
                });
            }
            
            // --- Rendering Pagination ---
            function renderPagination() {
                const totalPages = Math.ceil(filteredStudents.length / rowsPerPage);
                paginationControls.innerHTML = '';
                paginationInfo.textContent = '';

                if (totalPages <= 1) return;

                const start = (currentPage - 1) * rowsPerPage + 1;
                const end = Math.min(start + rowsPerPage - 1, filteredStudents.length);
                paginationInfo.textContent = `Showing ${start}-${end} of ${filteredStudents.length} results`;

                let buttons = '';
                buttons += `<button id="prevPage" ${currentPage === 1 ? 'disabled' : ''}>« Prev</button>`;
                
                for (let i = 1; i <= totalPages; i++) {
                     buttons += `<a href="#" class="page-num ${i === currentPage ? 'active' : ''}" data-page="${i}">${i}</a>`;
                }
                buttons += `<button id="nextPage" ${currentPage === totalPages ? 'disabled' : ''}>Next »</button>`;
                paginationControls.innerHTML = buttons;
            }

            // --- Event Listeners ---
            searchInput.addEventListener('keyup', () => render());

            filterForm.addEventListener('submit', (e) => {
                e.preventDefault();
                render();
                filterSidebar.classList.remove('open');
            });

            clearFiltersBtn.addEventListener('click', () => {
                filterForm.reset();
                render();
            });

            document.querySelectorAll('.sortable').forEach(header => {
                header.addEventListener('click', () => {
                    const newSortColumn = header.dataset.sort;
                    if (sortColumn === newSortColumn) {
                        sortDirection = sortDirection === 'asc' ? 'desc' : 'asc';
                    } else {
                        sortColumn = newSortColumn;
                        sortDirection = 'asc';
                    }
                    
                    document.querySelectorAll('.sortable').forEach(h => h.classList.remove('sort-asc', 'sort-desc'));
                    header.classList.add(sortDirection === 'asc' ? 'sort-asc' : 'sort-desc');

                    render();
                });
            });

            paginationControls.addEventListener('click', (e) => {
                e.preventDefault();
                if (e.target.id === 'prevPage') currentPage--;
                else if (e.target.id === 'nextPage') currentPage++;
                else if (e.target.classList.contains('page-num')) {
                    currentPage = parseInt(e.target.dataset.page);
                }
                renderTable();
                renderPagination();
            });

            // Filter sidebar toggle
            openFilterBtn.addEventListener('click', () => filterSidebar.classList.add('open'));
            closeFilterBtn.addEventListener('click', () => filterSidebar.classList.remove('open'));

            // --- Initial Load ---
            document.querySelector(`[data-sort="${sortColumn}"]`).classList.add('sort-asc');
            render();
        });
    </script>
</body>
</html>