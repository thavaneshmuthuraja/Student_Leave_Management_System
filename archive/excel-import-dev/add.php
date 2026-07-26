<?php
require 'vendor/autoload.php'; // PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\IOFactory;

$conn = new mysqli("localhost", "root", "", "admin");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['excel_file'])) {
    $type = $_POST['type'];
    $file = $_FILES['excel_file']['tmp_name'];

    $spreadsheet = IOFactory::load($file);
    $data = $spreadsheet->getActiveSheet()->toArray();

    if ($type === 'student') {
        $stmt = $conn->prepare("INSERT INTO students (roll_number, full_name, email, password, department, batch, section, phone_number, parent_phone_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    } else {
        $stmt = $conn->prepare("INSERT INTO teachers (full_name, email, password, department, designation, phone_number, is_hod) VALUES (?, ?, ?, ?, ?, ?, ?)");
    }

    for ($i = 1; $i < count($data); $i++) {
        $row = $data[$i];
        if ($type === 'student') {
            [$roll, $name, $email, $pass, $dept, $batch, $section, $phone, $pphone] = $row;
            $stmt->bind_param("sssssssss", $roll, $name, $email, $pass, $dept, $batch, $section, $phone, $pphone);
        } else {
            [$name, $email, $pass, $dept, $desig, $phone, $is_hod] = $row;
            $stmt->bind_param("ssssssi", $name, $email, $pass, $dept, $desig, $phone, $is_hod);
        }
        $stmt->execute();
    }
    $message = ucfirst($type) . " data imported successfully!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Advanced Data Importer</title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  <style>
    body {
      background-color: #f0f2f5;
    }

    .card {
      border: none;
      border-radius: 0.8rem;
      transition: all 0.3s;
    }

    /* Stepper Styling */
    .stepper-wrapper {
      display: flex;
      justify-content: space-between;
      margin-bottom: 2rem;
    }
    .stepper-item {
      position: relative;
      display: flex;
      flex-direction: column;
      align-items: center;
      flex: 1;
    }
    .stepper-item .step-counter {
      height: 2.5rem;
      width: 2.5rem;
      display: grid;
      place-items: center;
      background-color: #e9ecef;
      border: 2px solid #ced4da;
      border-radius: 50%;
      font-weight: 600;
      color: #6c757d;
      z-index: 2;
      transition: all 0.3s ease;
    }
    .stepper-item .step-name {
      font-size: 0.8rem;
      font-weight: 500;
      margin-top: 0.5rem;
      color: #6c757d;
    }
    .stepper-item::before, .stepper-item::after {
      content: '';
      position: absolute;
      top: 1.25rem;
      width: 50%;
      height: 2px;
      background-color: #ced4da;
      z-index: 1;
      transform: translateY(-50%);
    }
    .stepper-item::before { left: 0; }
    .stepper-item::after { right: 0; }
    .stepper-item:first-child::before, .stepper-item:last-child::after {
      display: none;
    }

    /* Active & Completed States */
    .stepper-item.active .step-counter {
      background-color: #0d6efd;
      color: #fff;
      border-color: #0d6efd;
    }
    .stepper-item.active .step-name {
      color: #0d6efd;
      font-weight: 700;
    }
    .stepper-item.completed .step-counter {
      background-color: #198754;
      color: #fff;
      border-color: #198754;
      content: '\f26a'; /* Bootstrap Icon checkmark */
      font-family: 'bootstrap-icons';
      font-size: 1.2rem;
    }
    .stepper-item.completed::after, .stepper-item.active::before {
      background-color: #198754;
    }

    /* Step Content Panels */
    .step-panel {
      display: none;
      animation: fadeIn 0.5s ease-in-out;
    }
    .step-panel.active {
      display: block;
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }

    /* Custom File Upload */
    #drop-zone {
      border: 2px dashed #ced4da;
      border-radius: 0.5rem;
      padding: 40px;
      text-align: center;
      color: #6c757d;
      cursor: pointer;
      transition: all 0.3s ease;
    }
    #drop-zone:hover, #drop-zone.dragover {
      background-color: #f8f9fa;
      border-color: #0d6efd;
    }
    #excel_file { display: none; }
    
    .table-responsive { max-height: 250px; }
  </style>
</head>
<body class="py-5">

  <div class="container">
    
    <!-- === Back to Dashboard Button Added Here === -->
    <a href="admin_dashboard.php" class="btn btn-outline-secondary mb-4 d-inline-flex align-items-center">
        <i class="bi bi-arrow-left-circle me-2"></i>
        Back to Dashboard
    </a>
    
    <div class="card shadow-lg p-4 p-md-5">
      <h2 class="mb-4 text-center text-primary">Advanced Data Importer</h2>
      
      <!-- Stepper Navigation -->
      <div class="stepper-wrapper">
        <div id="stepper-1" class="stepper-item active">
          <div class="step-counter">1</div>
          <div class="step-name">Configure</div>
        </div>
        <div id="stepper-2" class="stepper-item">
          <div class="step-counter">2</div>
          <div class="step-name">Map & Preview</div>
        </div>
        <div id="stepper-3" class="stepper-item">
          <div class="step-counter">3</div>
          <div class="step-name">Import</div>
        </div>
        <div id="stepper-4" class="stepper-item">
          <div class="step-counter"><i class="bi bi-flag-fill"></i></div>
          <div class="step-name">Results</div>
        </div>
      </div>

      <!-- PHP Message Area -->
      <?php if (!empty($message)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
      <?php endif; ?>

      <form id="import-form" method="POST" enctype="multipart/form-data">
        <!-- Step 1: Configure & Upload -->
        <div id="step-1" class="step-panel active">
          <h4 class="mb-3">Step 1: Configure & Upload File</h4>
          <div class="mb-4">
            <label for="type" class="form-label fw-semibold">Select Destination Table</label>
            <select name="type" id="type" class="form-select form-select-lg" required>
              <option value="" disabled selected>Choose a table...</option>
              <option value="student">Students</option>
              <option value="teacher">Teachers</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Upload Excel File</label>
            <input type="file" name="excel_file" id="excel_file" accept=".xlsx,.xls" required>
            <label for="excel_file" id="drop-zone">
              <i class="bi bi-cloud-upload fs-1 text-primary"></i>
              <p class="mb-0 mt-2"><b>Drag & drop</b> file here or <b>click to browse</b>.</p>
              <small class="text-muted" id="file-name-display"></small>
            </label>
          </div>
          <div class="d-flex justify-content-end">
            <button type="button" class="btn btn-primary btn-lg" id="btn-step1-next">Next <i class="bi bi-arrow-right-short"></i></button>
          </div>
        </div>
        
        <!-- Step 2: Map Columns & Preview -->
        <div id="step-2" class="step-panel">
            <h4 class="mb-3">Step 2: Map Columns & Preview Data</h4>
            <p class="text-muted">Match the columns from your Excel file to the fields in the database. We've tried to guess for you.</p>
            <div id="mapping-area" class="p-3 bg-light rounded mb-4 border">
              <!-- Mapping will be dynamically inserted here -->
            </div>
            <h5 class="mb-3">Data Preview (First 5 Rows)</h5>
            <div class="table-responsive">
              <table class="table table-striped table-hover table-bordered">
                <thead id="preview-thead"></thead>
                <tbody id="preview-tbody"></tbody>
              </table>
            </div>
            <div class="d-flex justify-content-between mt-4">
              <button type="button" class="btn btn-secondary" id="btn-step2-back"><i class="bi bi-arrow-left-short"></i> Back</button>
              <button type="button" class="btn btn-success btn-lg" id="btn-step2-import"><i class="bi bi-database-add"></i> Confirm & Import</button>
            </div>
        </div>

        <!-- Step 3: Import Progress -->
        <div id="step-3" class="step-panel text-center py-5">
            <h4 class="mb-3">Step 3: Importing Data...</h4>
            <p class="text-muted">Please wait while we process your file. This may take a few moments.</p>
            <div class="progress" role="progressbar" aria-label="Import progress" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" style="height: 2rem;">
              <div id="progress-bar" class="progress-bar progress-bar-striped progress-bar-animated" style="width: 0%">0%</div>
            </div>
            <p class="mt-3 text-muted" id="progress-status"></p>
        </div>
        
        <!-- Step 4: Results -->
        <div id="step-4" class="step-panel text-center py-5">
            <i class="bi bi-check-circle-fill text-success" style="font-size: 5rem;"></i>
            <h4 class="mt-3 mb-3">Import Complete!</h4>
            <div class="d-flex justify-content-center gap-3">
                <div class="card bg-success-subtle text-success-emphasis p-3">
                    <div class="fs-4 fw-bold">145</div>
                    <div class="fs-6">Rows Imported</div>
                </div>
                <div class="card bg-danger-subtle text-danger-emphasis p-3">
                    <div class="fs-4 fw-bold">3</div>
                    <div class="fs-6">Rows Failed</div>
                </div>
            </div>
            <p class="mt-4">
              <a href="#" class="btn btn-outline-danger"><i class="bi bi-download"></i> Download Error Log</a>
            </p>
            <hr class="my-4">
            <button type="button" class="btn btn-primary btn-lg" id="btn-start-over"><i class="bi bi-arrow-clockwise"></i> Start New Import</button>
        </div>
      </form>
    </div>
  </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('import-form');
    // Stepper components
    const stepperItems = document.querySelectorAll('.stepper-item');
    const stepPanels = document.querySelectorAll('.step-panel');
    let currentStep = 1;

    // Step 1 components
    const typeSelect = document.getElementById('type');
    const dropZone = document.getElementById('drop-zone');
    const fileInput = document.getElementById('excel_file');
    const fileNameDisplay = document.getElementById('file-name-display');
    const btnStep1Next = document.getElementById('btn-step1-next');

    // Step 2 components
    const mappingArea = document.getElementById('mapping-area');
    const previewThead = document.getElementById('preview-thead');
    const previewTbody = document.getElementById('preview-tbody');
    const btnStep2Back = document.getElementById('btn-step2-back');
    const btnStep2Import = document.getElementById('btn-step2-import');

    // Step 3 components
    const progressBar = document.getElementById('progress-bar');
    const progressStatus = document.getElementById('progress-status');

    // Step 4 components
    const btnStartOver = document.getElementById('btn-start-over');
    
    // --- DUMMY DATA ---
    const dbFields = {
        student: ['ID', 'Full Name', 'Email Address', 'Enrollment Date'],
        teacher: ['Staff ID', 'Full Name', 'Email Address', 'Department', 'Hire Date']
    };
    const excelPreviewData = {
        header: ['id', 'name', 'email', 'date_joined'],
        rows: [
            ['101', 'John Doe', 'john.d@example.com', '2023-08-15'],
            ['102', 'Jane Smith', 'jane.s@example.com', '2023-08-16'],
            ['103', 'Peter Jones', 'peter.j@example.com', '2023-08-17'],
            ['104', 'Mary Williams', 'mary.w@example.com', '2023-08-18'],
            ['105', 'David Brown', 'david.b@example.com', '2023-08-19']
        ]
    };

    // --- Navigation Logic ---
    function navigateToStep(step) {
        stepPanels.forEach(panel => panel.classList.remove('active'));
        document.getElementById(`step-${step}`).classList.add('active');
        
        stepperItems.forEach((item, index) => {
            const stepNum = index + 1;
            item.classList.remove('active', 'completed');
            if (stepNum < step) {
                item.classList.add('completed');
            } else if (stepNum === step) {
                item.classList.add('active');
            }
        });
        currentStep = step;
    }

    // --- Step 1 Logic ---
    dropZone.addEventListener('dragover', (e) => { e.preventDefault(); dropZone.classList.add('dragover'); });
    dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));
    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('dragover');
        if (e.dataTransfer.files.length) {
            fileInput.files = e.dataTransfer.files;
            updateFileName();
        }
    });
    fileInput.addEventListener('change', updateFileName);

    function updateFileName() {
        if (fileInput.files.length > 0) {
            fileNameDisplay.textContent = `File selected: ${fileInput.files[0].name}`;
        } else {
            fileNameDisplay.textContent = '';
        }
    }

    btnStep1Next.addEventListener('click', () => {
        if (typeSelect.value && fileInput.files.length > 0) {
            // In a real app, you might upload the file via AJAX here and get back preview data
            // For now, we simulate this.
            prepareStep2();
            navigateToStep(2);
        } else {
            alert('Please select a table and upload a file.');
        }
    });

    // --- Step 2 Logic ---
    function prepareStep2() {
        const selectedTable = typeSelect.value;
        const targetFields = dbFields[selectedTable];
        const sourceHeaders = excelPreviewData.header;

        // Populate mapping area
        mappingArea.innerHTML = targetFields.map(field => `
            <div class="row align-items-center mb-2">
                <div class="col-md-5"><i class="bi bi-database me-2"></i><strong>${field}</strong> (Database)</div>
                <div class="col-md-2 text-center"><i class="bi bi-arrow-left-right"></i></div>
                <div class="col-md-5">
                    <select class="form-select form-select-sm">
                        <option value="">-- Ignore --</option>
                        ${sourceHeaders.map(header => `<option value="${header}" ${field.toLowerCase().includes(header.split('_').join(' ')) ? 'selected' : ''}>${header}</option>`).join('')}
                    </select>
                </div>
            </div>
        `).join('');

        // Populate preview table
        previewThead.innerHTML = `<tr>${sourceHeaders.map(h => `<th>${h}</th>`).join('')}</tr>`;
        previewTbody.innerHTML = excelPreviewData.rows.map(row => 
            `<tr>${row.map(cell => `<td>${cell}</td>`).join('')}</tr>`
        ).join('');
    }
    
    btnStep2Back.addEventListener('click', () => navigateToStep(1));
    btnStep2Import.addEventListener('click', () => {
        // Here you would finalize the data and settings and submit the form.
        // For this demo, we just move to the progress simulation.
        // form.submit(); // This would be the real action
        navigateToStep(3);
        simulateImport();
    });

    // --- Step 3 Logic ---
    function simulateImport() {
        let progress = 0;
        progressBar.style.width = '0%';
        progressBar.textContent = '0%';
        progressStatus.textContent = 'Initializing import...';

        const interval = setInterval(() => {
            progress += Math.floor(Math.random() * 10) + 5;
            if (progress >= 100) {
                progress = 100;
                clearInterval(interval);
                setTimeout(() => navigateToStep(4), 500); // Wait a bit before showing results
            }
            progressBar.style.width = progress + '%';
            progressBar.textContent = progress + '%';
            progressBar.setAttribute('aria-valuenow', progress);
            progressStatus.textContent = `Processing row ${Math.floor(progress * 1.5)} of 148...`;
        }, 300);
    }
    
    // --- Step 4 Logic ---
    btnStartOver.addEventListener('click', () => {
        form.reset();
        updateFileName();
        navigateToStep(1);
    });
});
</script>
</body>
</html>