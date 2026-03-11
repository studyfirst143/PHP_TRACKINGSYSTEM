<?php
session_start();
include '../../database/dbcon.php';

// Check if client is logged in
if (!isset($_SESSION['client_id'])) {
    header("Location: login.php");
    exit();
}

$client_id = $_SESSION['client_id'];

// Get application data if application_no is provided
$application_data = null;
if (isset($_GET['application_no'])) {
    $application_no = mysqli_real_escape_string($conn, $_GET['application_no']);
    
    $sql = "SELECT * FROM tbl_application WHERE application_no = '$application_no'";
    $result = mysqli_query($conn, $sql);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $application_data = mysqli_fetch_assoc($result);
    }
}

// Handle Update Action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_application'])) {
    $application_no = mysqli_real_escape_string($conn, $_POST['application_no']);
    
    // Get form data - fields up to scope_work only
    $firstname = $_POST['firstname'] ?? '';
    $lastname = $_POST['lastname'] ?? '';
    $mi = $_POST['mi'] ?? '';
    $form_of_ownership = $_POST['form_of_ownership'] ?? '';
    $tin = $_POST['tin'] ?? '';
    $address = $_POST['address'] ?? '';
    $zip_code = $_POST['zip_code'] ?? '';
    $location_of_project = $_POST['location_of_project'] ?? '';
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

    
    $update_sql = "UPDATE tbl_application SET 
        firstname = '$firstname',
        lastname = '$lastname',
        mi = '$mi',
        form_ownership = '$form_of_ownership',
        tin = '$tin',
        address = '$address',
        zipcode = '$zip_code',
        project_location = '$location_of_project',
        city = '$city_municipality',
        scope_work = '$scope_of_work',
        use_of_occupancy = '$use_of_occupancy',
        total_floor_area = '$total_floor_area',
        lot_area = '$lot_area',
        estimated_cost = '$estimated_cost',
        inspector_supervisor = '$inspector_supervisor',
        prc_no = '$prc_no',
        ptr_no = '$ptr_no',
        lot_owner_representative = '$lot_owner_representative',
        lot_owner_address = '$lot_owner_address'
        WHERE application_no = '$application_no'";

    
    if (mysqli_query($conn, $update_sql)) {
        $success_message = "Application has been updated successfully!";
        // Refresh application data
        $sql = "SELECT * FROM tbl_application WHERE application_no = '$application_no'";
        $result = mysqli_query($conn, $sql);
        if ($result && mysqli_num_rows($result) > 0) {
            $application_data = mysqli_fetch_assoc($result);
        }
    } else {
        $error_message = "Error updating application: " . mysqli_error($conn);
    }
}

// Handle Approve Action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['approve_application'])) {
    $application_no = mysqli_real_escape_string($conn, $_POST['application_no']);
    
    $update_sql = "UPDATE tbl_application SET unified_status = 'approved' WHERE application_no = '$application_no'";
    
    if (mysqli_query($conn, $update_sql)) {
        $success_message = "Application has been approved successfully!";
        // Refresh application data
        $sql = "SELECT * FROM tbl_application WHERE application_no = '$application_no'";
        $result = mysqli_query($conn, $sql);
        if ($result && mysqli_num_rows($result) > 0) {
            $application_data = mysqli_fetch_assoc($result);
        }
        header("location:../application.php ");
    } else {
        $error_message = "Error approving application: " . mysqli_error($conn);
    }
}

// Handle Ignore Action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ignore_application'])) {
    $application_no = mysqli_real_escape_string($conn, $_POST['application_no']);
    
    $update_sql = "UPDATE tbl_application SET unified_status = 'ignored' WHERE application_no = '$application_no'";
    
    if (mysqli_query($conn, $update_sql)) {
        $success_message = "Application has been ignored successfully!";
        // Refresh application data
        $sql = "SELECT * FROM tbl_application WHERE application_no = '$application_no'";
        $result = mysqli_query($conn, $sql);
        if ($result && mysqli_num_rows($result) > 0) {
            $application_data = mysqli_fetch_assoc($result);
        }
    } else {
        $error_message = "Error ignoring application: " . mysqli_error($conn);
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
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_application'])) {
    // Generate application and area numbers
    $application_no = generateApplicationNumber($conn);
    $area_no = generateAreaNumber($conn);
    
    // Get form data - all fields
    $firstname = $_POST['firstname'] ?? '';
    $lastname = $_POST['lastname'] ?? '';
    $mi = $_POST['mi'] ?? '';
    $form_of_ownership = $_POST['form_of_ownership'] ?? '';
    $tin = $_POST['tin'] ?? '';
    $address = $_POST['address'] ?? '';
    $zip_code = $_POST['zip_code'] ?? '';
    $location_of_project = $_POST['location_of_project'] ?? '';
    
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
    $application_status = 'submitted';
    $project_status = 'for_review';
    $occupancy_status = 'pending';
    
    // Complete INSERT query with all fields
    $sql = "INSERT INTO tbl_application (
        client_id, area_no, application_no, firstname, lastname, mi, 
        form_of_ownership, tin, address, zip_code, project_location,
        city_municipality, scope_of_work, use_of_occupancy, total_floor_area, 
        lot_area, estimated_cost, inspector_supervisor, prc_no, ptr_no, 
        lot_owner_representative, lot_owner_address, unified_status, 
        application_date, visit_schedule, permit_status, application_status, 
        project_status, occupancy_status
    ) VALUES (
        '$client_id', '$area_no', '$application_no', '$firstname', '$lastname', '$mi',
        '$form_of_ownership', '$tin', '$address', '$zip_code', '$location_of_project',
        '$city_municipality', '$scope_of_work', '$use_of_occupancy', '$total_floor_area',
        '$lot_area', '$estimated_cost', '$inspector_supervisor', '$prc_no', '$ptr_no',
        '$lot_owner_representative', '$lot_owner_address', '$unified_status',
        '$application_date', '$visit_schedule', '$permit_status', '$application_status',
        '$project_status', '$occupancy_status'
    )";
        
    if ($conn->query($sql) === TRUE) {
        $success_message = "Application submitted successfully!<br>
                          <strong>Application No.:</strong> $application_no<br>
                          <strong>Area No.:</strong> $area_no";
    } else {
        $error_message = "Error: " . $conn->error;
    }
}

// Generate preview numbers for display (only if not viewing existing application)
if (!$application_data) {
    $preview_app_no = generateApplicationNumber($conn);
    $preview_area_no = generateAreaNumber($conn);
}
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
    
    .status-badge {
        font-size: 0.8em;
        padding: 4px 8px;
    }
    
    /* Signatory styles */
    .signatory-section {
      margin-top: 80px;
      text-align: center;
    }
    .signatory-line {
      width: 300px;
      border-top: 2px solid #000;
      margin: 0 auto 10px auto;
    }
    .signatory-name {
      font-weight: bold;
      margin-bottom: 0;
    }
    .signatory-position {
      font-size: 12px;
      margin-bottom: 0;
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
      
      /* Signatory styles for print */
      .signatory-section {
        margin-top: 100px;
        text-align: center;
      }
      .signatory-line {
        width: 300px;
        border-top: 2px solid #000;
 
      }
      .signatory-name {
        font-weight: bold;
        margin-bottom: 0;
      }
      .signatory-position {
        font-size: 12px;
        margin-bottom: 0;
      }
      
      /* Hide buttons when printing */
      .no-print, button {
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

    .view-mode {
      background-color: #f8f9fa;
      border: 1px solid #dee2e6;
      padding: 8px 12px;
      border-radius: 4px;
      min-height: 38px;
      display: flex;
      align-items: center;
    }
    
    .action-buttons {
        margin-top: 20px;
        padding-top: 20px;
        border-top: 1px solid #dee2e6;
    }

    /* Edit mode styles */
    .edit-mode {
        display: none;
    }
    .editing .view-mode {
        display: none;
    }
    .editing .edit-mode {
        display: block;
    }
  </style>
</head>
<body>
<div class="container mt-3 mb-4">
  <!-- Success/Error Messages -->
<!-- Success/Error Messages -->
<?php if (isset($success_message)): ?>
    <div class="alert alert-success" id="successAlert"><?php echo $success_message; ?></div>
    <script>
        setTimeout(function() {
            document.getElementById('successAlert').style.display = 'none';
        }, 3000);
    </script>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <div class="alert alert-danger" id="errorAlert"><?php echo $error_message; ?></div>
    <script>
        setTimeout(function() {
            document.getElementById('errorAlert').style.display = 'none';
        }, 3000);
    </script>
<?php endif; ?>

  <div class="form-section <?php echo $application_data ? 'editable-form' : ''; ?>" id="applicationFormSection">
    <div class="header">
      <h6>Republic of the Philippines</h6>
      <h6>Municipality of Dolores</h6>
      <h6>Province of Eastern Samar</h6>
      <h5 class="fw-bold mt-1">OFFICE OF THE BUILDING OFFICIAL</h5>
      <h5 class="fw-bold">UNIFIED APPLICATION FORM FOR BUILDING PERMIT</h5>
    </div>

    <!-- Current Status Display -->
    <?php if ($application_data): ?>
    <div class="row mb-3">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <strong>Current Status:</strong>
                    <?php 
                    $status_class = '';
                    switch($application_data['unified_status']) {
                        case 'approved':
                            $status_class = 'badge-success';
                            break;
                        case 'pending':
                            $status_class = 'badge-warning';
                            break;
                        case 'ignored':
                            $status_class = 'badge-danger';
                            break;
                        default:
                            $status_class = 'badge-secondary';
                    }
                    ?>
                    <span class="badge <?php echo $status_class; ?> status-badge">
                        <?php echo ucfirst(htmlspecialchars($application_data['unified_status'])); ?>
                    </span>
                </div>
                <div>
                    <strong>Application No:</strong> <?php echo htmlspecialchars($application_data['application_no']); ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <form method="POST" action="" id="applicationForm">
      <div class="row mb-2">
        <div class="col-md-4">
          <label class="form-label">Application No.</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['application_no']); ?></div>
            <input type="hidden" name="application_no" value="<?php echo htmlspecialchars($application_data['application_no']); ?>">
          <?php else: ?>
            <input type="text" class="form-control" value="<?php echo $preview_app_no; ?>" readonly>
            <input type="hidden" name="application_no" value="<?php echo $preview_app_no; ?>">
          <?php endif; ?>
        </div>
        <div class="col-md-4">
          <label class="form-label">Area No.</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['area_no']); ?></div>
            <input type="hidden" name="area_no" value="<?php echo htmlspecialchars($application_data['area_no']); ?>">
          <?php else: ?>
            <input type="text" class="form-control" value="<?php echo $preview_area_no; ?>" readonly>
            <input type="hidden" name="area_no" value="<?php echo $preview_area_no; ?>">
          <?php endif; ?>
        </div>
        <div class="col-md-4">
          <label class="form-label">Date</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo date('Y-m-d', strtotime($application_data['application_date'])); ?></div>
            <input type="hidden" name="application_date" value="<?php echo htmlspecialchars($application_data['application_date']); ?>">
          <?php else: ?>
            <input type="date" name="application_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
          <?php endif; ?>
        </div>
      </div>

      <!-- Personal Information - Editable -->
      <div class="row mb-2">
        <div class="col-md-4">
          <label class="form-label">Owner / Applicant Last Name</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['lastname']); ?></div>
            <input type="text" name="lastname" class="form-control edit-mode" value="<?php echo htmlspecialchars($application_data['lastname']); ?>" placeholder="Last Name" required>
          <?php else: ?>
            <input type="text" name="lastname" class="form-control" placeholder="Last Name" required>
          <?php endif; ?>
        </div>
        <div class="col-md-4">
          <label class="form-label">First Name</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['firstname']); ?></div>
            <input type="text" name="firstname" class="form-control edit-mode" value="<?php echo htmlspecialchars($application_data['firstname']); ?>" placeholder="First Name" required>
          <?php else: ?>
            <input type="text" name="firstname" class="form-control" placeholder="First Name" required>
          <?php endif; ?>
        </div>
        <div class="col-md-4">
          <label class="form-label">Middle Initial</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['mi']); ?></div>
            <input type="text" name="mi" class="form-control edit-mode" value="<?php echo htmlspecialchars($application_data['mi']); ?>" placeholder="M.I.">
          <?php else: ?>
            <input type="text" name="mi" class="form-control" placeholder="M.I.">
          <?php endif; ?>
        </div>
      </div>

      <div class="row mb-2">
        <div class="col-md-6">
          <label class="form-label">Form of Ownership</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['form_ownership']); ?></div>
            <input type="text" name="form_of_ownership" class="form-control edit-mode" value="<?php echo htmlspecialchars($application_data['form_ownership']); ?>" placeholder="ex. Sole Propriety">
          <?php else: ?>
            <input type="text" name="form_of_ownership" class="form-control" placeholder="ex. Sole Propriety">
          <?php endif; ?>
        </div>
        <div class="col-md-6">
          <label class="form-label">TIN</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['tin']); ?></div>
            <input type="text" name="tin" class="form-control edit-mode" value="<?php echo htmlspecialchars($application_data['tin']); ?>" placeholder="TIN">
          <?php else: ?>
            <input type="text" name="tin" class="form-control" placeholder="TIN">
          <?php endif; ?>
        </div>
      </div>

      <div class="row mb-2">
        <div class="col-md-8">
          <label class="form-label">Address</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['address']); ?></div>
            <input type="text" name="address" class="form-control edit-mode" value="<?php echo htmlspecialchars($application_data['address']); ?>" placeholder="Street, Barangay, City/Municipality" required>
          <?php else: ?>
            <input type="text" name="address" class="form-control" placeholder="Street, Barangay, City/Municipality" required>
          <?php endif; ?>
        </div>
        <div class="col-md-4">
          <label class="form-label">ZIP Code</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['zipcode']); ?></div>
            <input type="text" name="zip_code" class="form-control edit-mode" value="<?php echo htmlspecialchars($application_data['zipcode']); ?>" placeholder="ZIP Code" required>
          <?php else: ?>
            <input type="text" name="zip_code" class="form-control" placeholder="ZIP Code" required>
          <?php endif; ?>
        </div>
      </div>

      <div class="row mb-2">
        <div class="col-md-6">
          <label class="form-label">Location of Project</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['project_location']); ?></div>
            <input type="text" name="location_of_project" class="form-control edit-mode" value="<?php echo htmlspecialchars($application_data['project_location']); ?>" placeholder="Lot / Blk / No. / Street / Barangay" required>
          <?php else: ?>
            <input type="text" name="location_of_project" class="form-control" placeholder="Lot / Blk / No. / Street / Barangay" required>
          <?php endif; ?>
        </div>
        <div class="col-md-6">
          <label class="form-label">City / Municipality</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['city']); ?></div>
            <input type="text" name="city_municipality" class="form-control edit-mode" value="<?php echo htmlspecialchars($application_data['city']); ?>" placeholder="City / Municipality">
          <?php else: ?>
            <input type="text" name="city_municipality" class="form-control" placeholder="City / Municipality">
          <?php endif; ?>
        </div>
      </div>

      <div class="row mb-2">
        <div class="col-md-4">
          <label class="form-label">Scope of Work</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['scope_work']); ?></div>
            <select name="scope_of_work" class="form-select edit-mode">
              <option value="">Select Scope</option>
              <option value="New Construction" <?php echo ($application_data['scope_work'] == 'New Construction') ? 'selected' : ''; ?>>New Construction</option>
              <option value="Renovation" <?php echo ($application_data['scope_work'] == 'Renovation') ? 'selected' : ''; ?>>Renovation</option>
              <option value="Repair" <?php echo ($application_data['scope_work'] == 'Repair') ? 'selected' : ''; ?>>Repair</option>
              <option value="Alteration" <?php echo ($application_data['scope_work'] == 'Alteration') ? 'selected' : ''; ?>>Alteration</option>
              <option value="Others" <?php echo ($application_data['scope_work'] == 'Others') ? 'selected' : ''; ?>>Others</option>
            </select>
          <?php else: ?>
            <select name="scope_of_work" class="form-select">
              <option value="">Select Scope</option>
              <option value="New Construction">New Construction</option>
              <option value="Renovation">Renovation</option>
              <option value="Repair">Repair</option>
              <option value="Alteration">Alteration</option>
              <option value="Others">Others</option>
            </select>
          <?php endif; ?>
        </div>

        <div class="col-md-8">
          <label class="form-label">Use or Character of Occupancy</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['use_of_occupancy']); ?></div>
            <select name="use_of_occupancy" class="form-select edit-mode">
              <option value="">Select Use</option>
              <option value="Residential" <?php echo ($application_data['use_of_occupancy'] == 'Residential') ? 'selected' : ''; ?>>Residential</option>
              <option value="Commercial" <?php echo ($application_data['use_of_occupancy'] == 'Commercial') ? 'selected' : ''; ?>>Commercial</option>
              <option value="Industrial" <?php echo ($application_data['use_of_occupancy'] == 'Industrial') ? 'selected' : ''; ?>>Industrial</option>
              <option value="Institutional" <?php echo ($application_data['use_of_occupancy'] == 'Institutional') ? 'selected' : ''; ?>>Institutional</option>
              <option value="Others" <?php echo ($application_data['use_of_occupancy'] == 'Others') ? 'selected' : ''; ?>>Others</option>
            </select>
          <?php else: ?>
            <select name="use_of_occupancy" class="form-select">
              <option value="">Select Use</option>
              <option value="Residential">Residential</option>
              <option value="Commercial">Commercial</option>
              <option value="Industrial">Industrial</option>
              <option value="Institutional">Institutional</option>
              <option value="Others">Others</option>
            </select>
          <?php endif; ?>
        </div>
      </div>


      <!-- Non-editable fields (after scope_work) -->
      <div class="row mb-2">
        <div class="col-md-4">
          <label class="form-label">Total Floor Area (sq.m)</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['total_floor_area']); ?></div>
            <input type="number" name="total_floor_area" class="form-control edit-mode"
                  value="<?php echo htmlspecialchars($application_data['total_floor_area']); ?>" step="0.01">
          <?php else: ?>
            <input type="number" name="total_floor_area" class="form-control" placeholder="Floor area" step="0.01">
          <?php endif; ?>
        </div>
        <div class="col-md-4">
          <label class="form-label">Lot Area (sq.m)</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['lot_area']); ?></div>
            <input type="number" name="lot_area" class="form-control edit-mode"
                  value="<?php echo htmlspecialchars($application_data['lot_area']); ?>" step="0.01">
          <?php else: ?>
            <input type="number" name="lot_area" class="form-control" placeholder="Lot area" step="0.01">
          <?php endif; ?>
        </div>
        <div class="col-md-4">
          <label class="form-label">Estimated Cost (₱)</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['estimated_cost']); ?></div>
            <input type="number" name="estimated_cost" class="form-control edit-mode"
                  value="<?php echo htmlspecialchars($application_data['estimated_cost']); ?>" step="0.01">
          <?php else: ?>
            <input type="number" name="estimated_cost" class="form-control" placeholder="Estimated cost" step="0.01">
          <?php endif; ?>
        </div>
      </div>

      <div class="row mb-2">
        <div class="col-md-6">
          <label class="form-label">Full-time Inspector / Supervisor</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['inspector_supervisor']); ?></div>
            <input type="text" name="inspector_supervisor" class="form-control edit-mode"
                  value="<?php echo htmlspecialchars($application_data['inspector_supervisor']); ?>" placeholder="Name of Engineer">
          <?php else: ?>
            <input type="text" name="inspector_supervisor" class="form-control" placeholder="Name of Engineer">
          <?php endif; ?>
        </div>
        <div class="col-md-3">
          <label class="form-label">PRC No.</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['prc_no']); ?></div>
            <input type="text" name="prc_no" class="form-control edit-mode"
                  value="<?php echo htmlspecialchars($application_data['prc_no']); ?>" placeholder="PRC Number">
          <?php else: ?>
            <input type="text" name="prc_no" class="form-control" placeholder="PRC Number">
          <?php endif; ?>
        </div>
        <div class="col-md-3">
          <label class="form-label">PTR No.</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['ptr_no']); ?></div>
            <input type="text" name="ptr_no" class="form-control edit-mode"
                  value="<?php echo htmlspecialchars($application_data['ptr_no']); ?>" placeholder="PTR Number">
          <?php else: ?>
            <input type="text" name="ptr_no" class="form-control" placeholder="PTR Number">
          <?php endif; ?>
        </div>
      </div>

      <div class="row mb-3">
        <div class="col-md-6">
          <label class="form-label">Lot Owner / Authorized Representative</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['lot_owner_representative']); ?></div>
            <input type="text" name="lot_owner_representative" class="form-control edit-mode"
                  value="<?php echo htmlspecialchars($application_data['lot_owner_representative']); ?>" placeholder="Name">
          <?php else: ?>
            <input type="text" name="lot_owner_representative" class="form-control" placeholder="Name">
          <?php endif; ?>
        </div>
        <div class="col-md-6">
          <label class="form-label">Address</label>
          <?php if ($application_data): ?>
            <div class="view-mode"><?php echo htmlspecialchars($application_data['lot_owner_address']); ?></div>
            <input type="text" name="lot_owner_address" class="form-control edit-mode"
                  value="<?php echo htmlspecialchars($application_data['lot_owner_address']); ?>" placeholder="Address">
          <?php else: ?>
            <input type="text" name="lot_owner_address" class="form-control" placeholder="Address">
          <?php endif; ?>
        </div>
      </div>

      <!-- BAGONG DAGDAG: Signatory Section -->
      <div class="signatory-section">
        <div class="row justify-content-end">
          <div class="col-md-6 text-center">
               <p class="signatory-name">Marvin Concan Pomarejos</p>
            <div class="signatory-line"></div>
            <p class="signatory-position" style="margin-bottom: 20px;">Full-Time Inspector</p>
          </div>
          <div class="col-md-6 text-center">
            <p class="signatory-name">AGUSTIN SALARDA TEGIO</p>
            <div class="signatory-line"></div>
            <p class="signatory-position" style="margin-bottom: 20px;">Municipal Engineer</p>
          </div>
        </div>
      </div>

      <!-- Buttons - will be hidden when printing -->
      <div class="d-flex justify-content-end gap-2 no-print">
        <button type="button" class="btn btn-secondary" onclick="window.print()">Print Form</button>
        <?php if (!$application_data): ?>
          <button type="submit" name="submit_application" class="btn btn-primary">Submit Form</button>
        <?php else: ?>
          <a href="../application.php" class="btn btn-primary">Back to Applications</a>
         
          <button type="button" class="btn btn-warning" id="editBtn">Edit Form</button>
          <button type="submit" name="update_application" class="btn btn-success" id="updateBtn" style="display: none;">Update Form</button>
          <button type="button" class="btn btn-secondary" id="cancelBtn" style="display: none;">Cancel</button>

        <?php endif; ?>
      </div>
    </form>

    <!-- Action Buttons for Existing Applications -->
<?php if ($application_data && $application_data['unified_status'] == 'Pending' ): ?>
    <div class="action-buttons no-print">
      <div class="d-flex justify-content-center gap-3">
        <!-- Approve Button -->
        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#approveModal">
          <i class="fas fa-check"></i> Approve Application
        </button>
        
        <!-- Ignore Button -->
        
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Approve Confirmation Modal -->
<div class="modal fade" id="approveModal" tabindex="-1" aria-labelledby="approveModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="approveModalLabel">Confirm Approval</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        Are you sure you want to approve this application? This action cannot be undone.
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <form method="POST" action="" style="display: inline;">
          <input type="hidden" name="application_no" value="<?php echo $application_data ? htmlspecialchars($application_data['application_no']) : ''; ?>">
          <button type="submit" name="approve_application" class="btn btn-success">Yes, Approve</button>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Ignore Confirmation Modal -->


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>


<script>
document.addEventListener('DOMContentLoaded', function() {
  const editBtn = document.getElementById('editBtn');
  const updateBtn = document.getElementById('updateBtn');
  const cancelBtn = document.getElementById('cancelBtn');
  const form = document.getElementById('applicationForm');

  editBtn.addEventListener('click', function() {
    form.querySelectorAll('.edit-mode').forEach(el => el.removeAttribute('readonly'));
    form.querySelectorAll('.edit-mode, .form-select').forEach(el => el.style.display = 'block');
    editBtn.style.display = 'none';
    updateBtn.style.display = 'inline-block';
    cancelBtn.style.display = 'inline-block';
    form.querySelectorAll('.view-mode').forEach(el => el.style.display = 'none');
  });

  cancelBtn.addEventListener('click', function() {
    form.querySelectorAll('.edit-mode').forEach(el => el.setAttribute('readonly', true));
    form.querySelectorAll('.edit-mode, .form-select').forEach(el => el.style.display = 'none');
    editBtn.style.display = 'inline-block';
    updateBtn.style.display = 'none';
    cancelBtn.style.display = 'none';
    form.querySelectorAll('.view-mode').forEach(el => el.style.display = 'block');
  });
});
</script>


</body>
</html>