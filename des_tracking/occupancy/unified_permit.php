<?php
session_start();
include '../../database/dbcon.php';

// Check if client is logged in
if (!isset($_SESSION['client_id'])) {
    header("Location:../../index.php ");
    exit();
}

$client_id = $_SESSION['client_id'];

// Function to check if all statuses are approved for the latest application
function checkAllStatusApproved($conn, $client_id) {
    $sql = "SELECT unified_status, occupancy_status, application_status, permit_status , project_status
            FROM tbl_application 
            WHERE client_id = '$client_id' 
            ORDER BY application_date DESC
            LIMIT 1";
    
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // Check if all statuses are equal to 'approved'
        if ($row['unified_status'] === 'approved' && 
            $row['project_status'] === 'done' && 
            $row['application_status'] === 'done' && 
            $row['permit_status'] === 'approved' &&   $row['unified_status'] === 'approved') {
            return true;
        }
    }
    
    return false;
}

// Check if submit button should be shown
$show_submit_button = true;

// Check if client has existing applications
$check_sql = "SELECT COUNT(*) as app_count FROM tbl_application WHERE client_id = '$client_id'";
$check_result = $conn->query($check_sql);

if ($check_result && $check_result->num_rows > 0) {
    $check_row = $check_result->fetch_assoc();
    
    // If client has existing applications, check their status
    if ($check_row['app_count'] > 0) {
        $show_submit_button = checkAllStatusApproved($conn, $client_id);
    }
}

// Auto-generate application number (format: APP-YYYY-MM-XXXX)
function generateApplicationNumber($conn) {
    $current_year = date('Y');
    $current_month = date('m');
    
    $sql = "SELECT MAX(application_no) as last_app_no FROM tbl_application 
            WHERE application_no LIKE 'APP-$current_year-$current_month-%'";
    $result = $conn->query($sql);
    
    if ($result && $row = $result->fetch_assoc()) {
        $last_app_no = $row['last_app_no'];
        if ($last_app_no) {
            $last_number = intval(substr($last_app_no, -4));
            $new_number = str_pad($last_number + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $new_number = '0001';
        }
    } else {
        $new_number = '0001';
    }
    
    return "APP-$current_year-$current_month-$new_number";
}

// Auto-generate area number (format: AREA-YYYY-XXXX)
function generateAreaNumber($conn) {
    $current_year = date('Y');
    
    $sql = "SELECT MAX(area_no) as last_area_no FROM tbl_application 
            WHERE area_no LIKE 'AREA-$current_year-%'";
    $result = $conn->query($sql);
    
    if ($result && $row = $result->fetch_assoc()) {
        $last_area_no = $row['last_area_no'];
        if ($last_area_no) {
            $last_number = intval(substr($last_area_no, -4));
            $new_number = str_pad($last_number + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $new_number = '0001';
        }
    } else {
        $new_number = '0001';
    }
    
    return "AREA-$current_year-$new_number";
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $show_submit_button) {
    // Generate application and area numbers
    $application_no = generateApplicationNumber($conn);
    $area_no = generateAreaNumber($conn);
    
    // Get form data - required fields only
    $firstname = $_POST['firstname'] ?? '';
    $lastname = $_POST['lastname'] ?? '';
    $mi = $_POST['mi'] ?? '';

    $tin = $_POST['tin'] ?? '';
    $address = $_POST['address'] ?? '';
    $zip_code = $_POST['zip_code'] ?? '';
    $location_of_project = $_POST['location_of_project'] ?? '';
    $form_ownership = $_POST['form_of_ownership'];
    
    // Optional fields
    $city_municipality = $_POST['city_municipality'] ?? '';
    $scope_of_work = $_POST['scope_of_work'] ?? '';
    $use_of_occupancy = $_POST['use_of_occupancy'] ?? '';
    $total_floor_area = $_POST['total_floor_area'] ?? 0;
    $lot_area = $_POST['lot_area'] ?? 0;
    $estimated_cost = $_POST['estimated_cost'] ?? 0;
    $inspector_supervisor = $_POST['inspector_supervisor'] ?? '';
    $prc_no = $_POST['prc_no'] ?? '';
    $ptr_no = $_POST['ptr_no'] ?? '';
    $lot_owner_representative = $_POST['lot_owner_representative'] ?? '';
    $lot_owner_address = $_POST['lot_owner_address'] ?? '';
    
    // Set default values for status fields
    $unified_status = 'pending';
    $application_date = date('Y-m-d');
    $visit_schedule = NULL;
    $permit_status = 'pending';
    $application_status = 'pending';
    $project_status = 'for_review';
    
    // Simple INSERT query
    $sql = "INSERT INTO tbl_application (
        client_id, area_no, application_no, firstname, lastname, mi, 
    address, project_location,
         unified_status, 
        application_date, visit_schedule, permit_status, application_status, 
        project_status, occupancy_status, zipcode, tin, form_ownership, city, scope_work
    ) VALUES (
        '$client_id', '$area_no', '$application_no', '$firstname', '$lastname', '$mi',
       '$address', '$location_of_project',
         'Pending',
        '$application_date', 'Submit Requirements First', '$permit_status', '$application_status',
        '$project_status', 'pending', '$zip_code', '$tin', '$form_ownership', '$city_municipality', '$scope_of_work'
    )";
    
    header("location:../client/transaction.php#record");
    if ($conn->query($sql) === TRUE) {
        $success_message = "Application submitted successfully!<br>
                          <strong>Application No.:</strong> $application_no<br>
                          <strong>Area No.:</strong> $area_no";
        
        // Hide submit button after successful submission
        $show_submit_button = false;
    } else {
        $error_message = "Error: " . $conn->error;
    }
}

// Generate preview numbers for display
$preview_app_no = generateApplicationNumber($conn);
$preview_area_no = generateAreaNumber($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Unified Application Form for Building Permit</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #f8f9fa;
      font-family: Arial, sans-serif;
    }
    .form-section {
      background-color: white;
      padding: 20px;
      border-radius: 8px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      margin-bottom: 20px;
      max-width: 1000px;
      margin-left: auto;
      margin-right: auto;
    }
    .header {
      text-align: center;
      margin-bottom: 15px;
    }
    .header h5, .header h6 {
      margin: 0;
      line-height: 1.2;
    }
    .form-label {
      font-weight: 500;
      margin-bottom: 5px;
      font-size: 13px;
    }
    .form-control, .form-select {
      font-size: 13px;
      padding: 6px 10px;
    }
    .btn {
      font-size: 14px;
      padding: 6px 15px;
    }
    
    /* Validation styles */
    .error-message {
      color: #dc3545;
      font-size: 11px;
      margin-top: 3px;
      display: none;
    }
    .is-invalid {
      border-color: #dc3545 !important;
    }
    .is-valid {
      border-color: #198754 !important;
    }
    
    /* Print-specific styles */
    @media print {
      body {
        background-color: white;
        font-size: 12px;
        margin: 0;
        padding: 0;
      }
      .container {
        max-width: none;
        width: 100%;
        margin: 0;
        padding: 0;
      }
      .form-section {
        box-shadow: none;
        border: 1px solid #000;
        padding: 15px;
        margin: 0;
        page-break-after: avoid;
        page-break-inside: avoid;
      }
      .header {
        margin-bottom: 10px;
      }
      .form-label {
        font-size: 11px;
      }
      .form-control, .form-select {
        font-size: 11px;
        padding: 4px 8px;
        border: 1px solid #000;
        background-color: white !important;
      }
      
      /* Hide buttons and error messages when printing */
      .no-print, button, .error-message {
        display: none !important;
      }
      
      /* Force consistent layout for printing */
      .row {
        display: flex;
        flex-wrap: nowrap;
      }
      .col-md-1, .col-md-2, .col-md-3, .col-md-4, 
      .col-md-5, .col-md-6, .col-md-7, .col-md-8, 
      .col-md-9, .col-md-10, .col-md-11, .col-md-12 {
        flex: 0 0 auto;
      }
      .col-md-1 { width: 8.333333%; }
      .col-md-2 { width: 16.666667%; }
      .col-md-3 { width: 25%; }
      .col-md-4 { width: 33.333333%; }
      .col-md-5 { width: 41.666667%; }
      .col-md-6 { width: 50%; }
      .col-md-7 { width: 58.333333%; }
      .col-md-8 { width: 66.666667%; }
      .col-md-9 { width: 75%; }
      .col-md-10 { width: 83.333333%; }
      .col-md-11 { width: 91.666667%; }
      .col-md-12 { width: 100%; }
      
      /* Adjust spacing for print */
      .mb-1 { margin-bottom: 0.25rem !important; }
      .mb-2 { margin-bottom: 0.5rem !important; }
      .mb-3 { margin-bottom: 1rem !important; }
      .mb-4 { margin-bottom: 1.5rem !important; }
      .mb-5 { margin-bottom: 3rem !important; }
      
      /* Ensure form elements don't break across pages */
      .row {
        page-break-inside: avoid;
      }
    }
    
    .status-alert {
      background-color: #fff3cd;
      border: 1px solid #ffeaa7;
      border-radius: 5px;
      padding: 15px;
      margin-bottom: 20px;
    }
  </style>
</head>
<body>
<div class="container mt-3 mb-4">
  <!-- Success/Error Messages -->
  <?php if (isset($success_message)): ?>
    <div class="alert alert-success"><?php echo $success_message; ?></div>
  <?php endif; ?>
  
  <?php if (isset($error_message)): ?>
    <div class="alert alert-danger"><?php echo $error_message; ?></div>
  <?php endif; ?>

  <!-- Status Alert Message -->
  <?php if (!$show_submit_button): ?>
    <div class="status-alert">
      <h6 class="fw-bold">Notice:</h6>
      <p class="mb-0">You cannot submit a new application at this time. Please wait for your current application to be fully approved (Unified Status, Occupancy Status, Application Status, Project Status and Permit Status must all be "Approved") before submitting a new application.</p>
    </div>
  <?php endif; ?>

  <div class="form-section">
    <div class="header">
      <h6>Republic of the Philippines</h6>
      <h6>Municipality of Dolores</h6>
      <h6>Province of Eastern Samar</h6>
      <h5 class="fw-bold mt-1">OFFICE OF THE BUILDING OFFICIAL</h5>
      <h5 class="fw-bold">UNIFIED APPLICATION FORM FOR BUILDING PERMIT</h5>
    </div>

    <form method="POST" action="" id="applicationForm">
      <div class="row mb-2">
        <div class="col-md-4">
          <label class="form-label">Application No.</label>
          <input type="text" class="form-control" value="<?php echo $preview_app_no; ?>" readonly>
          <input type="hidden" name="application_no" value="<?php echo $preview_app_no; ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Area No.</label>
          <input type="text" class="form-control" value="<?php echo $preview_area_no; ?>" readonly>
          <input type="hidden" name="area_no" value="<?php echo $preview_area_no; ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Date</label>
          <input type="date" name="application_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
        </div>
      </div>

      <div class="row mb-2">
        <div class="col-md-4">
          <label class="form-label">Owner / Applicant Last Name</label>
          <input type="text" name="lastname" class="form-control letters-only" placeholder="Last Name" required maxlength="50">
          <div class="error-message" id="lastname-error">Only letters, spaces, and hyphens are allowed</div>
        </div>
        <div class="col-md-4">
          <label class="form-label">First Name</label>
          <input type="text" name="firstname" class="form-control letters-only" placeholder="First Name" required maxlength="50">
          <div class="error-message" id="firstname-error">Only letters, spaces, and hyphens are allowed</div>
        </div>
        <div class="col-md-4">
          <label class="form-label">Middle Initial</label>
          <input type="text" name="mi" class="form-control letters-only" placeholder="M.I." maxlength="2">
          <div class="error-message" id="mi-error">Only letters are allowed (max 2 characters)</div>
        </div>
      </div>

      <div class="row mb-2">
        <div class="col-md-6">
          <label class="form-label">Form of Ownership</label>
          <input type="text" name="form_of_ownership" class="form-control letters-only" placeholder="Sole proprietorship, Corporation, etc." required maxlength="100">
          <div class="error-message" id="form_of_ownership-error">Only letters, spaces, and hyphens are allowed</div>
        </div>
        <div class="col-md-6">
          <label class="form-label">TIN</label>
          <input type="text" name="tin" class="form-control numbers-only" placeholder="Tax Identification Number" required maxlength="15">
          <div class="error-message" id="tin-error">Only numbers are allowed</div>
        </div>
      </div>

      <div class="row mb-2">
        <div class="col-md-8">
          <label class="form-label">Address</label>
          <input type="text" name="address" class="form-control" placeholder="Street, Barangay, City/Municipality" required maxlength="255">
        </div>
        <div class="col-md-4">
          <label class="form-label">ZIP Code</label>
          <input type="text" name="zip_code" class="form-control numbers-only" placeholder="ZIP Code" required maxlength="4">
          <div class="error-message" id="zip_code-error">Only numbers are allowed (4 digits)</div>
        </div>
      </div>

      <div class="row mb-2">
        <div class="col-md-6">
          <label class="form-label">Location of Project</label>
          <input type="text" name="location_of_project" class="form-control" placeholder="Lot / Blk / No. / Street / Barangay" required maxlength="255">
        </div>
        <div class="col-md-6">
          <label class="form-label">City / Municipality</label>
          <input type="text" name="city_municipality" class="form-control letters-only" placeholder="City / Municipality" maxlength="100">
          <div class="error-message" id="city_municipality-error">Only letters, spaces, and hyphens are allowed</div>
        </div>
      </div>

      <div class="row mb-10" style="margin-bottom: 20px;">
        <div class="col-md-12">
          <label class="form-label">Scope of Work</label>
          <select name="scope_of_work" class="form-select">
            <option value="">Select Scope</option>
            <option value="New Construction">New Construction</option>
            <option value="Renovation">Renovation</option>
            <option value="Repair">Repair</option>
            <option value="Alteration">Alteration</option>
            <option value="Others">Others</option>
          </select>
        </div>
       
      </div>

     <!-- Buttons - will be hidden when printing -->
      <div class="d-flex justify-content-end gap-2 no-print">
   
        <?php if ($show_submit_button): ?>
          <button type="submit" class="btn btn-primary" id="submitBtn">Submit Form</button>
        <?php else: ?>
          <button type="button" class="btn btn-secondary" disabled>Submit Form</button>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Real-time validation functions
function validateLettersOnly(input, errorElement) {
    const value = input.value.trim();
    // Allow letters, spaces, hyphens, and apostrophes
    const lettersOnly = /^[A-Za-z\s\-']+$/;
    
    if (value === '') {
        input.classList.remove('is-valid', 'is-invalid');
        errorElement.style.display = 'none';
        return false;
    }
    
    if (lettersOnly.test(value)) {
        input.classList.remove('is-invalid');
        input.classList.add('is-valid');
        errorElement.style.display = 'none';
        return true;
    } else {
        input.classList.remove('is-valid');
        input.classList.add('is-invalid');
        errorElement.style.display = 'block';
        return false;
    }
}

function validateNumbersOnly(input, errorElement) {
    const value = input.value.trim();
    const numbersOnly = /^\d+$/;
    
    if (value === '') {
        input.classList.remove('is-valid', 'is-invalid');
        errorElement.style.display = 'none';
        return false;
    }
    
    if (numbersOnly.test(value)) {
        input.classList.remove('is-invalid');
        input.classList.add('is-valid');
        errorElement.style.display = 'none';
        return true;
    } else {
        input.classList.remove('is-valid');
        input.classList.add('is-invalid');
        errorElement.style.display = 'block';
        return false;
    }
}

function validateMiddleInitial(input, errorElement) {
    const value = input.value.trim();
    const lettersOnly = /^[A-Za-z]?$/;
    
    if (value === '') {
        input.classList.remove('is-valid', 'is-invalid');
        errorElement.style.display = 'none';
        return true; // Middle initial is optional
    }
    
    if (lettersOnly.test(value) && value.length <= 2) {
        input.classList.remove('is-invalid');
        input.classList.add('is-valid');
        errorElement.style.display = 'none';
        return true;
    } else {
        input.classList.remove('is-valid');
        input.classList.add('is-invalid');
        errorElement.style.display = 'block';
        return false;
    }
}

// Event listeners for real-time validation
document.addEventListener('DOMContentLoaded', function() {
    // Letters-only fields
    const lettersOnlyFields = document.querySelectorAll('.letters-only');
    lettersOnlyFields.forEach(field => {
        field.addEventListener('input', function() {
            const fieldName = this.name;
            const errorElement = document.getElementById(fieldName + '-error');
            
            if (fieldName === 'mi') {
                validateMiddleInitial(this, errorElement);
            } else {
                validateLettersOnly(this, errorElement);
            }
        });
        
        // Also validate on blur for immediate feedback
        field.addEventListener('blur', function() {
            const fieldName = this.name;
            const errorElement = document.getElementById(fieldName + '-error');
            
            if (fieldName === 'mi') {
                validateMiddleInitial(this, errorElement);
            } else {
                validateLettersOnly(this, errorElement);
            }
        });
    });
    
    // Numbers-only fields
    const numbersOnlyFields = document.querySelectorAll('.numbers-only');
    numbersOnlyFields.forEach(field => {
        field.addEventListener('input', function() {
            const fieldName = this.name;
            const errorElement = document.getElementById(fieldName + '-error');
            validateNumbersOnly(this, errorElement);
        });
        
        field.addEventListener('blur', function() {
            const fieldName = this.name;
            const errorElement = document.getElementById(fieldName + '-error');
            validateNumbersOnly(this, errorElement);
        });
    });
    
    // Form submission validation
    document.getElementById('applicationForm').addEventListener('submit', function(e) {
        let isValid = true;
        
        // Validate all letters-only fields
        lettersOnlyFields.forEach(field => {
            const fieldName = field.name;
            const errorElement = document.getElementById(fieldName + '-error');
            let fieldValid = false;
            
            if (fieldName === 'mi') {
                fieldValid = validateMiddleInitial(field, errorElement);
            } else {
                fieldValid = validateLettersOnly(field, errorElement);
            }
            
            if (!fieldValid && field.required) {
                isValid = false;
            }
        });
        
        // Validate all numbers-only fields
        numbersOnlyFields.forEach(field => {
            const fieldName = field.name;
            const errorElement = document.getElementById(fieldName + '-error');
            const fieldValid = validateNumbersOnly(field, errorElement);
            
            if (!fieldValid && field.required) {
                isValid = false;
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            alert('Please fix the validation errors before submitting the form.');
        }
    });
    
    // Auto-format input (prevent invalid characters)
    lettersOnlyFields.forEach(field => {
        field.addEventListener('keypress', function(e) {
            const char = String.fromCharCode(e.keyCode || e.which);
            // Allow letters, space, hyphen, apostrophe, and backspace
            if (!/^[A-Za-z\s\-']$/.test(char) && e.keyCode !== 8) {
                e.preventDefault();
            }
        });
    });
    
    numbersOnlyFields.forEach(field => {
        field.addEventListener('keypress', function(e) {
            const char = String.fromCharCode(e.keyCode || e.which);
            // Allow numbers and backspace only
            if (!/^\d$/.test(char) && e.keyCode !== 8) {
                e.preventDefault();
            }
        });
    });
});
</script>
</body>
</html>