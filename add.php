<?php
session_start();
ob_start();

// Updated vendor path to match your directory structure
$autoloadPath = __DIR__ . '/vendor1/autoload.php';
if (!file_exists($autoloadPath)) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        ob_clean();
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Autoloader not found. Please check the vendor directory.']);
        exit;
    } else {
        die('Autoloader not found. Please check the vendor directory.');
    }
}
require $autoloadPath;

use PhpOffice\PhpSpreadsheet\IOFactory;

$conn = new mysqli("localhost", "root", "", "leave_system_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = '';
$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// Handle file upload and preview
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'preview' && isset($_FILES['excel_file'])) {
            $type = $_POST['type'];
            $file = $_FILES['excel_file']['tmp_name'];
            
            try {
                $spreadsheet = IOFactory::load($file);
                $sheet = $spreadsheet->getActiveSheet();
                
                // Get all data
                $data = $sheet->toArray();
                $header = array_shift($data);
                
                // Store in session for import
                $_SESSION['import_data'] = $data;
                $_SESSION['import_type'] = $type;
                $_SESSION['import_header'] = $header;
                
                // Return first 5 rows for preview
                $previewRows = array_slice($data, 0, 5);
                
                // Clear any previous output
                ob_clean();
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'success',
                    'header' => $header,
                    'preview' => $previewRows
                ]);
                exit;
                
            } catch (Exception $e) {
                ob_clean();
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Error reading Excel file: ' . $e->getMessage()
                ]);
                exit;
            }
        }
        
        // Handle actual import
        if ($_POST['action'] === 'import') {
            if (!isset($_SESSION['import_data'])) {
                ob_clean();
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'error',
                    'message' => 'No data to import. Please upload a file first.'
                ]);
                exit;
            }
            
            $type = $_SESSION['import_type'];
            $data = $_SESSION['import_data'];
            
            $imported = 0;
            $errors = [];
            
            if ($type === 'student') {
                $stmt = $conn->prepare("INSERT INTO students (roll_number, full_name, email, password, department, batch_year, section, phone_number, parent_phone_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            } else {
                $stmt = $conn->prepare("INSERT INTO teachers (full_name, email, password, department, designation, phone_number, is_hod) VALUES (?, ?, ?, ?, ?, ?, ?)");
            }
            
            if (!$stmt) {
                ob_clean();
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Database error: ' . $conn->error
                ]);
                exit;
            }
            
            foreach ($data as $index => $row) {
                try {
                    if ($type === 'student') {
                        if (count($row) < 9) {
                            $errors[] = "Row " . ($index + 1) . ": Insufficient data (expected 9 columns)";
                            continue;
                        }
                        [$roll, $name, $email, $pass, $dept, $batch, $section, $phone, $pphone] = $row;
                        $stmt->bind_param("sssssssss", $roll, $name, $email, $pass, $dept, $batch, $section, $phone, $pphone);
                    } else {
                        if (count($row) < 7) {
                            $errors[] = "Row " . ($index + 1) . ": Insufficient data (expected 7 columns)";
                            continue;
                        }
                        [$name, $email, $pass, $dept, $desig, $phone, $is_hod] = $row;
                        $is_hod_int = $is_hod === 'Yes' ? 1 : 0;
                        $stmt->bind_param("ssssssi", $name, $email, $pass, $dept, $desig, $phone, $is_hod_int);
                    }
                    
                    if ($stmt->execute()) {
                        $imported++;
                    } else {
                        $errors[] = "Row " . ($index + 1) . ": " . $stmt->error;
                    }
                } catch (Exception $e) {
                    $errors[] = "Row " . ($index + 1) . ": " . $e->getMessage();
                }
            }
            
            // Clear session data
            unset($_SESSION['import_data']);
            unset($_SESSION['import_type']);
            unset($_SESSION['import_header']);
            
            ob_clean();
            header('Content-Type: application/json');
            echo json_encode([
                'status' => 'success',
                'imported' => $imported,
                'errors' => $errors,
                'total' => count($data)
            ]);
            exit;
        }
    }
}

ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Advanced Data Importer</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    body { background-color: #f0f2f5; padding-top: 20px; padding-bottom: 40px; }
    .card { border: none; border-radius: 0.8rem; transition: all 0.3s; box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
    .stepper-wrapper { display: flex; justify-content: space-between; margin-bottom: 2rem; }
    .stepper-item { position: relative; display: flex; flex-direction: column; align-items: center; flex: 1; }
    .stepper-item .step-counter { height: 2.5rem; width: 2.5rem; display: grid; place-items: center; background-color: #e9ecef; border: 2px solid #ced4da; border-radius: 50%; font-weight: 600; color: #6c757d; z-index: 2; transition: all 0.3s ease; }
    .stepper-item .step-name { font-size: 0.8rem; font-weight: 500; margin-top: 0.5rem; color: #6c757d; }
    .stepper-item::before, .stepper-item::after { content: ''; position: absolute; top: 1.25rem; width: 50%; height: 2px; background-color: #ced4da; z-index: 1; transform: translateY(-50%); }
    .stepper-item::before { left: 0; }
    .stepper-item::after { right: 0; }
    .stepper-item:first-child::before, .stepper-item:last-child::after { display: none; }
    .stepper-item.active .step-counter { background-color: #0d6efd; color: #fff; border-color: #0d6efd; }
    .stepper-item.active .step-name { color: #0d6efd; font-weight: 700; }
    .stepper-item.completed .step-counter { background-color: #198754; color: #fff; border-color: #198754; font-family: 'bootstrap-icons'; font-size: 1.2rem; }
    .stepper-item.completed::after, .stepper-item.active::before { background-color: #198754; }
    .step-panel { display: none; animation: fadeIn 0.5s ease-in-out; }
    .step-panel.active { display: block; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    #drop-zone { border: 2px dashed #ced4da; border-radius: 0.5rem; padding: 40px; text-align: center; color: #6c757d; cursor: pointer; transition: all 0.3s ease; background-color: #f8f9fa; }
    #drop-zone:hover, #drop-zone.dragover { background-color: #e9f5ff; border-color: #0d6efd; }
    #excel_file { display: none; }
    .table-responsive { max-height: 250px; border: 1px solid #dee2e6; border-radius: 0.5rem; }
    .preview-table th { background-color: #f1f5f9; position: sticky; top: 0; }
    .import-summary-card { min-width: 200px; border-radius: 0.8rem; box-shadow: 0 4px 8px rgba(0,0,0,0.05); }
    .btn-lg { padding: 0.7rem 1.5rem; font-size: 1.1rem; }
    .spinner-lg { width: 3rem; height: 3rem; border-width: 0.2em; }
    .error-row { background-color: #fff3f3 !important; }
    .fade-in { animation: fadeIn 0.3s ease-in-out; }
    .alert-fixed { position: fixed; top: 20px; right: 20px; z-index: 1000; width: 350px; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
    .system-status { position: fixed; bottom: 20px; right: 20px; background: #28a745; color: white; padding: 5px 10px; border-radius: 5px; font-size: 0.8rem; }
  </style>
</head>
<body>
  <div id="alert-container" class="alert-fixed"></div>
  <div class="system-status">Vendor Path: vendor1/autoload.php</div>
  
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-10">
        <a href="admin_dashboard.php" class="btn btn-outline-secondary mb-4 d-inline-flex align-items-center">
          <i class="bi bi-arrow-left-circle me-2"></i> Back to Dashboard
        </a>
        
        <div class="card shadow-lg p-4 p-md-5 mb-5">
          <h2 class="mb-4 text-center text-primary">
            <i class="bi bi-file-earmark-spreadsheet me-2"></i> Advanced Data Importer
          </h2>
          
          <div class="stepper-wrapper">
            <div id="stepper-1" class="stepper-item active"><div class="step-counter">1</div><div class="step-name">Configure</div></div>
            <div id="stepper-2" class="stepper-item"><div class="step-counter">2</div><div class="step-name">Preview</div></div>
            <div id="stepper-3" class="stepper-item"><div class="step-counter">3</div><div class="step-name">Import</div></div>
            <div id="stepper-4" class="stepper-item"><div class="step-counter"><i class="bi bi-flag-fill"></i></div><div class="step-name">Results</div></div>
          </div>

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
                <div class="form-text mt-1"><i class="bi bi-info-circle me-1"></i> Select the database table where the data will be imported</div>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Upload Excel File</label>
                <input type="file" name="excel_file" id="excel_file" accept=".xlsx,.xls" required>
                <label for="excel_file" id="drop-zone">
                  <i class="bi bi-cloud-upload fs-1 text-primary"></i>
                  <p class="mb-0 mt-2"><b>Drag & drop</b> file here or <b>click to browse</b>.</p>
                  <small class="text-muted" id="file-name-display">Supports .xlsx and .xls formats</small>
                </label>
                <div class="form-text mt-1"><i class="bi bi-lightbulb me-1"></i> The first row should contain column headers</div>
              </div>
              <div class="d-flex justify-content-end mt-4">
                <button type="button" class="btn btn-primary btn-lg" id="btn-step1-next">Next <i class="bi bi-arrow-right-short"></i></button>
              </div>
            </div>
            
            <!-- Step 2: Preview Data -->
            <div id="step-2" class="step-panel">
              <h4 class="mb-3">Step 2: Preview Data</h4>
              <p class="text-muted"><i class="bi bi-check-circle-fill text-success me-1"></i> File successfully uploaded. Previewing first 5 rows.</p>
              <div id="preview-container">
                <h5 class="mb-3">Data Preview</h5>
                <div class="table-responsive">
                  <table class="table table-striped preview-table">
                    <thead id="preview-thead"></thead>
                    <tbody id="preview-tbody"></tbody>
                  </table>
                </div>
                <div class="alert alert-info mt-3"><i class="bi bi-info-circle me-2"></i><span id="preview-message">Showing first 5 rows of your data</span></div>
              </div>
              <div class="d-flex justify-content-between mt-4">
                <button type="button" class="btn btn-secondary btn-lg" id="btn-step2-back"><i class="bi bi-arrow-left-short"></i> Back</button>
                <button type="button" class="btn btn-success btn-lg" id="btn-step2-import"><i class="bi bi-database-add me-1"></i> Confirm & Import</button>
              </div>
            </div>

            <!-- Step 3: Import Progress -->
            <div id="step-3" class="step-panel text-center py-5">
              <h4 class="mb-3">Step 3: Importing Data...</h4>
              <p class="text-muted">Please wait while we process your file. This may take a few moments.</p>
              <div class="d-flex justify-content-center my-4">
                <div class="spinner-border spinner-lg text-primary" role="status"><span class="visually-hidden">Loading...</span></div>
              </div>
              <p class="mt-3 text-muted" id="progress-status">Processing your data...</p>
            </div>
            
            <!-- Step 4: Results -->
            <div id="step-4" class="step-panel">
              <div class="text-center py-3">
                <i class="bi bi-check-circle-fill text-success" style="font-size: 5rem;"></i>
                <h4 class="mt-3 mb-3">Import Complete!</h4>
              </div>
              <div class="d-flex justify-content-center gap-3 mb-4">
                <div class="card import-summary-card bg-success-subtle text-success-emphasis p-3">
                  <div class="fs-4 fw-bold"><span id="imported-count">0</span></div>
                  <div class="fs-6">Rows Imported</div>
                </div>
                <div class="card import-summary-card bg-danger-subtle text-danger-emphasis p-3">
                  <div class="fs-4 fw-bold"><span id="failed-count">0</span></div>
                  <div class="fs-6">Rows Failed</div>
                </div>
              </div>
              <div id="error-log-container" class="d-none">
                <h5 class="mb-3">Import Errors</h5>
                <div class="table-responsive">
                  <table class="table table-sm">
                    <thead><tr><th>Row #</th><th>Error Message</th></tr></thead>
                    <tbody id="error-log"></tbody>
                  </table>
                </div>
                <div class="d-flex justify-content-center mt-4">
                  <a href="#" class="btn btn-outline-danger" id="download-error-log"><i class="bi bi-download me-1"></i> Download Error Log</a>
                </div>
              </div>
              <hr class="my-4">
              <div class="d-flex justify-content-center">
                <button type="button" class="btn btn-primary btn-lg" id="btn-start-over"><i class="bi bi-arrow-clockwise me-1"></i> Start New Import</button>
              </div>
            </div>
          </form>
        </div>
        
        <div class="text-center text-muted mt-4">
          <small><i class="bi bi-shield-lock me-1"></i> Your data is processed securely and not stored beyond the import process</small>
        </div>
      </div>
    </div>
  </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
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
    const previewThead = document.getElementById('preview-thead');
    const previewTbody = document.getElementById('preview-tbody');
    const btnStep2Back = document.getElementById('btn-step2-back');
    const btnStep2Import = document.getElementById('btn-step2-import');
    const previewMessage = document.getElementById('preview-message');

    // Step 4 components
    const btnStartOver = document.getElementById('btn-start-over');
    const importedCount = document.getElementById('imported-count');
    const failedCount = document.getElementById('failed-count');
    const errorLogContainer = document.getElementById('error-log-container');
    const errorLog = document.getElementById('error-log');
    const downloadErrorLog = document.getElementById('download-error-log');
    const alertContainer = document.getElementById('alert-container');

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
        
        document.querySelector('.card').scrollIntoView({behavior: 'smooth', block: 'start'});
    }

    // --- Step 1 Logic ---
    dropZone.addEventListener('dragover', (e) => { 
        e.preventDefault(); 
        dropZone.classList.add('dragover');
    });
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
            fileNameDisplay.textContent = `Selected file: ${fileInput.files[0].name}`;
            fileNameDisplay.classList.add('text-success', 'fw-bold');
        } else {
            fileNameDisplay.textContent = 'Supports .xlsx and .xls formats';
            fileNameDisplay.classList.remove('text-success', 'fw-bold');
        }
    }

    btnStep1Next.addEventListener('click', () => {
        if (typeSelect.value && fileInput.files.length > 0) {
            uploadForPreview();
        } else {
            showAlert('Please select a table and upload a file.', 'danger');
        }
    });

    // --- Step 2 Logic ---
    function prepareStep2(header, previewRows) {
        // Populate preview table
        let theadHTML = '<tr>';
        header.forEach(col => {
            theadHTML += `<th>${col}</th>`;
        });
        theadHTML += '</tr>';
        previewThead.innerHTML = theadHTML;
        
        let tbodyHTML = '';
        previewRows.forEach((row, rowIndex) => {
            tbodyHTML += '<tr>';
            row.forEach(cell => {
                tbodyHTML += `<td>${cell || ''}</td>`;
            });
            tbodyHTML += '</tr>';
        });
        previewTbody.innerHTML = tbodyHTML;
        
        // Update preview message
        previewMessage.textContent = `Showing first ${previewRows.length} rows of your data`;
    }
    
    btnStep2Back.addEventListener('click', () => navigateToStep(1));
    btnStep2Import.addEventListener('click', () => {
        navigateToStep(3);
        startImport();
    });

    // --- Step 3 Logic ---
    function startImport() {
        // Send import request
        fetch('', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=import'
        })
        .then(response => {
            // Check if response is JSON
            const contentType = response.headers.get('content-type');
            if (contentType && contentType.includes('application/json')) {
                return response.json();
            } else {
                return response.text().then(text => {
                    throw new Error(`Invalid response: ${text.substring(0, 100)}...`);
                });
            }
        })
        .then(data => {
            if (data.status === 'success') {
                showImportResults(data);
                navigateToStep(4);
            } else {
                throw new Error(data.message || 'Import failed');
            }
        })
        .catch(error => {
            showAlert('Error during import: ' + error.message, 'danger');
            navigateToStep(2);
        });
    }
    
    // --- Step 4 Logic ---
    function showImportResults(data) {
        importedCount.textContent = data.imported;
        failedCount.textContent = data.errors.length;
        
        if (data.errors.length > 0) {
            errorLogContainer.classList.remove('d-none');
            let errorHTML = '';
            data.errors.forEach((error, index) => {
                errorHTML += `<tr class="${index % 2 === 0 ? 'error-row' : ''}">`;
                errorHTML += `<td>${error.split(':')[0]}</td>`;
                errorHTML += `<td>${error.split(':').slice(1).join(':')}</td>`;
                errorHTML += '</tr>';
            });
            errorLog.innerHTML = errorHTML;
            
            // Create downloadable error log
            const errorText = data.errors.join('\n');
            const blob = new Blob([errorText], { type: 'text/plain' });
            const url = URL.createObjectURL(blob);
            downloadErrorLog.href = url;
            downloadErrorLog.download = 'import_errors.txt';
        } else {
            errorLogContainer.classList.add('d-none');
        }
    }
    
    btnStartOver.addEventListener('click', () => {
        document.getElementById('import-form').reset();
        updateFileName();
        previewThead.innerHTML = '';
        previewTbody.innerHTML = '';
        errorLog.innerHTML = '';
        navigateToStep(1);
    });

    // --- Helper Functions ---
    function uploadForPreview() {
        const formData = new FormData();
        formData.append('type', typeSelect.value);
        formData.append('excel_file', fileInput.files[0]);
        formData.append('action', 'preview');
        
        const originalText = btnStep1Next.innerHTML;
        btnStep1Next.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span> Processing...';
        btnStep1Next.disabled = true;

        fetch('', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            const contentType = response.headers.get('content-type');
            if (contentType && contentType.includes('application/json')) {
                return response.json();
            } else {
                return response.text().then(text => {
                    throw new Error(`Invalid response: ${text.substring(0, 100)}...`);
                });
            }
        })
        .then(data => {
            if (data.status === 'success') {
                prepareStep2(data.header, data.preview);
                navigateToStep(2);
            } else {
                throw new Error(data.message || 'Error processing file');
            }
        })
        .catch(error => {
            showAlert(error.message, 'danger');
        })
        .finally(() => {
            btnStep1Next.innerHTML = originalText;
            btnStep1Next.disabled = false;
        });
    }
    
    function showAlert(message, type) {
        const alert = document.createElement('div');
        alert.className = `alert alert-${type} alert-dismissible fade show fade-in`;
        alert.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        `;
        alertContainer.appendChild(alert);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            alert.classList.remove('show');
            setTimeout(() => alert.remove(), 150);
        }, 5000);
    }
});
</script>
</body>
</html>