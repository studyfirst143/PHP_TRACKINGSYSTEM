<?php
session_start();

include '../../database/dbcon.php';

// Initialize variables
$client_id = isset($_SESSION['client_id']) ? $_SESSION['client_id'] : null;
$bpermit_no = '';
$application_no = '';
$eggp_no = '';
$lastname = '';
$firstname = '';
$mi = '';
$tin = '';
$cons_owned = '';
$form_ownership = '';
$char_occupancy = '';
$telephone_no = '';
$address = '';
$location_of_construction = '';
$permit_name = 'Excavation';
$date = date('Y-m-d');

// IMPROVED: Generate unique numbers with duplicate checking
function generateUniqueNumbers($conn, $client_id) {
    $max_attempts = 10; // Prevent infinite loop
    $attempts = 0;
    
    do {
        $bpermit_no = generateBuildingPermitNo($conn);
        $application_no = generateApplicationNumber($conn, $client_id);
        $eggp_no = generateEGPPNumber($conn);
        
        // Check if any number exists in tbl_pendingpermits
        $check_sql = "SELECT COUNT(*) as count FROM tbl_pendingpermits 
                     WHERE bpermit_no = '$bpermit_no' 
                     OR application_no = '$application_no' 
                     OR eggp_no = '$eggp_no'";
        $result = mysqli_query($conn, $check_sql);
        $row = mysqli_fetch_assoc($result);
        
        $attempts++;
        if ($attempts >= $max_attempts) {
            // If max attempts reached, add timestamp to make unique
            $timestamp = time();
            $bpermit_no = $bpermit_no . '-' . $timestamp;
            $application_no = $application_no . '-' . $timestamp;
            $eggp_no = $eggp_no . '-' . $timestamp;
            break;
        }
        
    } while ($row['count'] > 0);
    
    return [
        'bpermit_no' => $bpermit_no,
        'application_no' => $application_no, 
        'eggp_no' => $eggp_no
    ];
}

// Generate Building Permit Number with existence check
function generateBuildingPermitNo($conn) {
    $current_year = date('Y');
    
    // Get the latest building permit number for the current year from BOTH tables
    $sql = "(SELECT bpermit_no FROM tbl_application WHERE bpermit_no LIKE 'BP-$current_year-%' ORDER BY application_id DESC LIMIT 1)
            UNION
            (SELECT bpermit_no FROM tbl_pendingpermits WHERE bpermit_no LIKE 'BP-$current_year-%' ORDER BY id DESC LIMIT 1)
            ORDER BY bpermit_no DESC LIMIT 1";
    $result = mysqli_query($conn, $sql);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $last_bpermit_no = $row['bpermit_no'];
        // Extract the sequential number and increment
        $parts = explode('-', $last_bpermit_no);
        $last_seq = (int)end($parts);
        $new_seq = $last_seq + 1;
    } else {
        $new_seq = 1;
    }
    
    // Format: BP-YYYY-XXXX (4-digit sequential)
    return "BP-" . $current_year . "-" . str_pad($new_seq, 4, '0', STR_PAD_LEFT);
}

// Generate Application Number with existence check
function generateApplicationNumber($conn, $client_id) {
    $current_year = date('Y');
    
    // Get the latest application number from BOTH tables
    $sql = "(SELECT application_no FROM tbl_application WHERE application_no LIKE 'APP-$current_year-%' ORDER BY application_id DESC LIMIT 1)
            UNION
            (SELECT application_no FROM tbl_pendingpermits WHERE application_no LIKE 'APP-$current_year-%' ORDER BY id DESC LIMIT 1)
            ORDER BY application_no DESC LIMIT 1";
    $result = mysqli_query($conn, $sql);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $last_app_no = $row['application_no'];
        $parts = explode('-', $last_app_no);
        $last_seq = (int)end($parts);
        $new_seq = $last_seq + 1;
    } else {
        $new_seq = 1;
    }
    
    return "APP-" . $current_year . "-" . str_pad($new_seq, 4, '0', STR_PAD_LEFT);
}

// Generate EGPP Number with existence check
function generateEGPPNumber($conn) {
    $current_year = date('Y');
    
    // Get the latest EGPP number from tbl_pendingpermits
    $sql = "SELECT eggp_no FROM tbl_pendingpermits 
            WHERE eggp_no LIKE 'EGPP-$current_year-%' 
            AND permit_name = 'Excavation' 
            ORDER BY id DESC 
            LIMIT 1";
    $result = mysqli_query($conn, $sql);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $last_eggp_no = $row['eggp_no'];
        $parts = explode('-', $last_eggp_no);
        $last_seq = (int)end($parts);
        $new_seq = $last_seq + 1;
    } else {
        $new_seq = 1;
    }
    
    return "EGPP-" . $current_year . "-" . str_pad($new_seq, 4, '0', STR_PAD_LEFT);
}

// Get client data and generate numbers
if ($client_id) {
    // Get the latest application data for this client
    $sql = "SELECT application_id, application_no, firstname, lastname, mi, address, application_date, scope_work 
            FROM tbl_application 
            WHERE client_id = '$client_id' 
            ORDER BY application_date DESC, application_id DESC 
            LIMIT 1";
    $result = mysqli_query($conn, $sql);
    
    if ($result && $row = mysqli_fetch_assoc($result)) {
        // Check if application_no already exists in tbl_pendingpermits
        $existing_app_sql = "SELECT application_no FROM tbl_pendingpermits WHERE application_no = '{$row['application_no']}'";
        $existing_app_result = mysqli_query($conn, $existing_app_sql);
        
        if ($existing_app_result && mysqli_num_rows($existing_app_result) > 0) {
            // Generate new unique numbers if application_no exists in pending permits
            $numbers = generateUniqueNumbers($conn, $client_id);
            $application_no = $numbers['application_no'];
            $bpermit_no = $numbers['bpermit_no'];
            $eggp_no = $numbers['eggp_no'];
        } else {
            // Use the existing application_no from tbl_application
            $application_no = $row['application_no'];
            
            // Generate other numbers
            $numbers = generateUniqueNumbers($conn, $client_id);
            $bpermit_no = $numbers['bpermit_no'];
            $eggp_no = $numbers['eggp_no'];
        }
        
        // Pre-fill name from application
        $firstname = $row['firstname'];
        $lastname = $row['lastname'];
        $mi = $row['mi'];
        
        // Pre-fill address
        $address = $row['address'];
        
        // Pre-fill scope_work if exists
        $scope_work = $row['scope_work'] ?? '';
    } else {
        // If no existing application, generate new unique numbers
        $numbers = generateUniqueNumbers($conn, $client_id);
        $application_no = $numbers['application_no'];
        $bpermit_no = $numbers['bpermit_no'];
        $eggp_no = $numbers['eggp_no'];
    }
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['btn_submit'])) {
    $client_id = $_SESSION['client_id'];
    $bpermit_no = mysqli_real_escape_string($conn, $_POST['bpermit_no']);
    $lastname = mysqli_real_escape_string($conn, $_POST['lastname']);
    $firstname = mysqli_real_escape_string($conn, $_POST['firstname']);
    $mi = mysqli_real_escape_string($conn, $_POST['mi']);
    $tin = mysqli_real_escape_string($conn, $_POST['tin']);
    $cons_owned = mysqli_real_escape_string($conn, $_POST['cons_owned']);
    $form_ownership = mysqli_real_escape_string($conn, $_POST['form_ownership']);
    $char_occupancy = mysqli_real_escape_string($conn, $_POST['char_occupancy']);
    $telephone_no = mysqli_real_escape_string($conn, $_POST['telephone_no']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $location_of_construction = mysqli_real_escape_string($conn, $_POST['location_of_construction']);
    $permit_name = mysqli_real_escape_string($conn, $_POST['permit_name']);
    $date = mysqli_real_escape_string($conn, $_POST['date']);
    $eggp_no = mysqli_real_escape_string($conn, $_POST['eggp_no']);
    $application_no = mysqli_real_escape_string($conn, $_POST['application_no']);
    
    // IMPROVED: Final duplicate check and regeneration if needed - NO ALERTS
    $final_check_sql = "SELECT COUNT(*) as count FROM tbl_pendingpermits 
                       WHERE bpermit_no = '$bpermit_no' 
                       OR application_no = '$application_no' 
                       OR eggp_no = '$eggp_no'";
    $final_check_result = mysqli_query($conn, $final_check_sql);
    $final_check_row = mysqli_fetch_assoc($final_check_result);
    
    if ($final_check_row['count'] > 0) {
        // Regenerate numbers if duplicates found - SILENTLY
        $numbers = generateUniqueNumbers($conn, $client_id);
        $bpermit_no = $numbers['bpermit_no'];
        $application_no = $numbers['application_no'];
        $eggp_no = $numbers['eggp_no'];
    }
    
    // Validation
    $errors = [];
    
    // Required field validation
    if (empty(trim($lastname))) $errors['lastname'] = "Last name is required";
    if (empty(trim($firstname))) $errors['firstname'] = "First name is required";
    if (empty(trim($address))) $errors['address'] = "Address is required";
    if (empty(trim($location_of_construction))) $errors['location_of_construction'] = "Location of construction is required";
    
    // Text-only validation for name fields
    if (!empty($lastname) && preg_match('/[0-9]/', $lastname)) {
        $errors['lastname'] = "Last name should not contain numbers";
    }
    if (!empty($firstname) && preg_match('/[0-9]/', $firstname)) {
        $errors['firstname'] = "First name should not contain numbers";
    }
    if (!empty($mi) && preg_match('/[0-9]/', $mi)) {
        $errors['mi'] = "Middle initial should not contain numbers";
    }
    
    // Text-only validation for other text fields
    if (!empty($cons_owned) && preg_match('/[0-9]/', $cons_owned)) {
        $errors['cons_owned'] = "This field should not contain numbers";
    }
    if (!empty($form_ownership) && preg_match('/[0-9]/', $form_ownership)) {
        $errors['form_ownership'] = "This field should not contain numbers";
    }
    if (!empty($char_occupancy) && preg_match('/[0-9]/', $char_occupancy)) {
        $errors['char_occupancy'] = "This field should not contain numbers";
    }
    
    // TIN validation (if provided)
    if (!empty($tin)) {
        // Remove dashes for validation
        $clean_tin = str_replace('-', '', $tin);
        if (!preg_match('/^\d{12}$/', $clean_tin)) {
            $errors['tin'] = "TIN must contain exactly 12 digits";
        } else {
            // Format TIN properly for database
            $tin = substr($clean_tin, 0, 3) . '-' . substr($clean_tin, 3, 3) . '-' . substr($clean_tin, 6, 3) . '-' . substr($clean_tin, 9, 3);
        }
    }
    
    // Telephone number validation
    if (!empty($telephone_no) && !preg_match('/^[\d\s\-\(\)\+]+$/', $telephone_no)) {
        $errors['telephone_no'] = "Invalid telephone number format";
    }
    
    // If no errors, proceed with submission
    if (empty($errors)) {
        // Get scope of work
        $scope_work = '';
        if (isset($_POST['scope_new'])) $scope_work .= 'New Construction,';
        if (isset($_POST['scope_renovation'])) $scope_work .= 'Renovation,';
        if (isset($_POST['scope_erection'])) $scope_work .= 'Erection,';
        if (isset($_POST['scope_repair'])) $scope_work .= 'Repair,';
        if (isset($_POST['scope_addition'])) $scope_work .= 'Addition,';
        if (isset($_POST['scope_others']) && isset($_POST['scope_others_specify'])) {
            $scope_work .= 'Others:' . mysqli_real_escape_string($conn, $_POST['scope_others_specify']) . ',';
        }
        $scope_work = rtrim($scope_work, ',');
        
        // Insert into tbl_pendingpermits
        $sql = "INSERT INTO tbl_pendingpermits 
                (client_id, bpermit_no, lastname, firstname, mi, form_ownership, 
                 char_occupancy, telephone_no, address, location_of_construction, permit_name, 
                 date, eggp_no, application_no, scope_work, cons_owned, tin) 
                VALUES 
                ('$client_id', '$bpermit_no', '$lastname', '$firstname', '$mi',  
                 '$form_ownership', '$char_occupancy', '$telephone_no', '$address', '$location_of_construction', 
                 '$permit_name', '$date', '$eggp_no', '$application_no', '$scope_work', '$cons_owned', '$tin')";

        if (mysqli_query($conn, $sql)) {
            // UPDATE existing application ONLY - NO INSERT QUERY
            $update_sql = "UPDATE tbl_application 
                          SET project_location = '$location_of_construction', 
                              permit_name = '$permit_name', 
                              permit_status = 'pending', 
                              bpermit_no = '$bpermit_no',
                              scope_work = '$scope_work'
                          WHERE application_no = '$application_no'";
            
            if (mysqli_query($conn, $update_sql)) {
                echo "<script>
                    alert('Excavation and Ground Preparation Permit submitted successfully!');
                    window.location.href='../client/transaction.php';
                </script>";
                exit();
            } else {
                echo "<script>alert('Permit submitted but error updating application: " . mysqli_error($conn) . "');</script>";
            }
        } else {
            // Check if it's a duplicate entry error - SILENTLY REGENERATE AND RETRY
            if (mysqli_errno($conn) == 1062) {
                // Regenerate numbers and retry insertion
                $numbers = generateUniqueNumbers($conn, $client_id);
                $bpermit_no = $numbers['bpermit_no'];
                $application_no = $numbers['application_no'];
                $eggp_no = $numbers['eggp_no'];
                
                // Retry insertion with new numbers
                $retry_sql = "INSERT INTO tbl_pendingpermits 
                            (client_id, bpermit_no, lastname, firstname, mi, form_ownership, 
                             char_occupancy, telephone_no, address, location_of_construction, permit_name, 
                             date, eggp_no, application_no, scope_work, cons_owned, tin) 
                            VALUES 
                            ('$client_id', '$bpermit_no', '$lastname', '$firstname', '$mi',  
                             '$form_ownership', '$char_occupancy', '$telephone_no', '$address', '$location_of_construction', 
                             '$permit_name', '$date', '$eggp_no', '$application_no', '$scope_work', '$cons_owned', '$tin')";
                
                if (mysqli_query($conn, $retry_sql)) {
                    // Update application table with new numbers - UPDATE ONLY
                    $update_app_sql = "UPDATE tbl_application 
                                      SET project_location = '$location_of_construction', 
                                          permit_name = '$permit_name', 
                                          permit_status = 'pending', 
                                          bpermit_no = '$bpermit_no',
                                          scope_work = '$scope_work'
                                      WHERE application_no = '$application_no'";
                    
                    mysqli_query($conn, $update_app_sql);
                    
                    echo "<script>
                        alert('Excavation and Ground Preparation Permit submitted successfully!');
                        window.location.href='../client/transaction.php';
                    </script>";
                    exit();
                } else {
                    echo "<script>alert('Error submitting permit after regeneration: " . mysqli_error($conn) . "');</script>";
                }
            } else {
                echo "<script>alert('Error submitting permit: " . mysqli_error($conn) . "');</script>";
            }
        }
    } else {
        // Store errors in session to display them
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_data'] = $_POST;
        echo "<script>alert('Please fix the form errors before submitting.');</script>";
    }
}

// Retrieve errors and form data from session if they exist
if (isset($_SESSION['form_errors'])) {
    $errors = $_SESSION['form_errors'];
    unset($_SESSION['form_errors']);
    
    // Pre-fill form with submitted data
    if (isset($_SESSION['form_data'])) {
        $lastname = $_SESSION['form_data']['lastname'] ?? $lastname;
        $firstname = $_SESSION['form_data']['firstname'] ?? $firstname;
        $mi = $_SESSION['form_data']['mi'] ?? $mi;
        $tin = $_SESSION['form_data']['tin'] ?? $tin;
        $cons_owned = $_SESSION['form_data']['cons_owned'] ?? $cons_owned;
        $form_ownership = $_SESSION['form_data']['form_ownership'] ?? $form_ownership;
        $char_occupancy = $_SESSION['form_data']['char_occupancy'] ?? $char_occupancy;
        $telephone_no = $_SESSION['form_data']['telephone_no'] ?? $telephone_no;
        $address = $_SESSION['form_data']['address'] ?? $address;
        $location_of_construction = $_SESSION['form_data']['location_of_construction'] ?? $location_of_construction;
        unset($_SESSION['form_data']);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Excavation and Ground Preparation Permit</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      font-family: Arial, sans-serif;
      background: #fff;
      color: #000;
      padding: 0;
      margin: 0;
      font-size: 0.75rem;
    }
    .form-section {
      width: 100%;
      max-width: 8.5in;
      min-height: auto;
      margin: 0 auto;
      padding: 20px;
      background-color: #fff;
      border: none;
      box-sizing: border-box;
    }
    .form-title {
      text-align: center;
      font-weight: bold;
      margin-bottom: 20px;
      margin-top: 10px;
      font-size: 18px;
    }
    .box-title {
      font-weight: bold;
      background-color: #f2f2f2;
      padding: 5px;
      border: 1px solid #000;
      margin-top: 15px;
      font-size: 0.7rem;
    }
    .box-content {
      border: 1px solid #000;
      padding: 8px;
      margin-bottom: 10px;
    }
    .form-check-inline, .form-check {
      margin-right: 8px;
      font-size: 0.65rem;
    }
    .checkbox-wrap {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
    }
    .form-control-sm {
      font-size: 0.65rem;
      padding: 2px 5px;
      height: 25px;
    }
    .row {
      margin-bottom: 8px;
    }
    .col {
      padding: 0 5px;
    }
    
    /* Mobile Responsive Styles */
    @media (max-width: 768px) {
      body {
        padding: 10px;
        background-color: #f8f9fa;
      }
      .form-section {
        padding: 15px;
        border: 1px solid #ccc;
        box-shadow: 0 0 10px rgba(0,0,0,0.1);
        margin-bottom: 20px;
      }
      .form-title {
        font-size: 16px;
      }
      .box-title {
        font-size: 0.8rem;
      }
      .form-control-sm {
        font-size: 0.8rem;
        height: 30px;
      }
      .checkbox-wrap {
        flex-direction: column;
        gap: 5px;
      }
      .form-check-inline {
        margin-right: 0;
        margin-bottom: 5px;
      }
      .row {
        margin-bottom: 10px;
      }
      .col-3, .col-4, .col-2 {
        flex: 0 0 100%;
        max-width: 100%;
        margin-bottom: 8px;
      }
    }
    
    /* Error notification styles */
    .error-notification {
      position: fixed;
      top: 20px;
      right: 20px;
      background: #f8d7da;
      color: #721c24;
      padding: 10px 15px;
      border: 1px solid #f5c6cb;
      border-radius: 5px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      z-index: 1000;
      max-width: 300px;
      display: none;
    }
    .error-field {
      border-color: #dc3545 !important;
      background-color: #f8d7da !important;
    }
    .error-message {
      color: #dc3545;
      font-size: 0.6rem;
      margin-top: 2px;
      display: none;
    }
    .field-container {
      position: relative;
    }
    .error-list {
      margin: 0;
      padding-left: 15px;
    }
    
    @media print {
      .no-print {
        display: none !important;
      }
      body {
        padding: 0;
        margin: 0;
      }
      .form-section {
        padding: 0.5in;
        margin: 0;
        border: none;
      }
      .error-notification,
      .error-message {
        display: none !important;
      }
    }
  </style>
</head>
<body>

<!-- Error Notification -->
<div id="errorNotification" class="error-notification">
  <strong>Form Validation Error!</strong>
  <div id="errorContent"></div>
</div>

<form action="" method="post" id="permitForm">
  <!-- FIRST PAGE -->
  <div class="form-section">
    <h6 class="text-center mb-1">Republic of the Philippines</h6>
    <h6 class="text-center mb-1">City/Municipality of <strong>Dolores</strong></h6>
    <h6 class="text-center mb-1">Province of <strong>Eastern Samar</strong></h6>
    <h5 class="text-center mb-2">OFFICE OF THE BUILDING OFFICIAL</h5>
    <div class="form-title">EXCAVATION AND GROUND PREPARATION PERMIT</div>

    <input type="hidden" name="permit_name" value="Excavation">
    <input type="hidden" name="date" value="<?php echo $date; ?>">

    <div class="row mb-2">
      <div class="col-12 col-md-4">
        <div class="field-container">
          APPLICATION NO.: 
          <input type="text" class="form-control form-control-sm" name="application_no" value="<?php echo htmlspecialchars($application_no); ?>" readonly>
        </div>
      </div>
      <div class="col-12 col-md-4">
        <div class="field-container">
          EGPP NO.: 
          <input type="text" class="form-control form-control-sm" name="eggp_no" value="<?php echo htmlspecialchars($eggp_no); ?>" readonly>
        </div>
      </div>
      <div class="col-12 col-md-4">
        <div class="field-container">
          BUILDING PERMIT NO.: 
          <input type="text" class="form-control form-control-sm" name="bpermit_no" value="<?php echo htmlspecialchars($bpermit_no); ?>" readonly>
          <div class="error-message" id="bpermit_no_error"></div>
        </div>
      </div>
    </div>

    <div class="box-title">BOX 1 (TO BE ACCOMPLISHED BY THE OWNER/APPLICANT)</div>
    <div class="box-content">
      <div class="row mb-1">
        <div class="col-12 col-md-3">
          <div class="field-container">
            Last Name: 
            <input type="text" class="form-control form-control-sm" name="lastname" value="<?php echo htmlspecialchars($lastname); ?>" 
                   oninput="validateTextField(this, 'lastname', true)" required>
            <div class="error-message" id="lastname_error">
              <?php echo isset($errors['lastname']) ? $errors['lastname'] : ''; ?>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-3">
          <div class="field-container">
            First Name: 
            <input type="text" class="form-control form-control-sm" name="firstname" value="<?php echo htmlspecialchars($firstname); ?>" 
                   oninput="validateTextField(this, 'firstname', true)" required>
            <div class="error-message" id="firstname_error">
              <?php echo isset($errors['firstname']) ? $errors['firstname'] : ''; ?>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-2">
          <div class="field-container">
            M.I.: 
            <input type="text" class="form-control form-control-sm" name="mi" value="<?php echo htmlspecialchars($mi); ?>" 
                   maxlength="1" oninput="validateInitial(this)">
            <div class="error-message" id="mi_error">
              <?php echo isset($errors['mi']) ? $errors['mi'] : ''; ?>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-4">
          <div class="field-container">
            TIN: 
            <input type="text" class="form-control form-control-sm" name="tin" value="<?php echo htmlspecialchars($tin); ?>" 
                   placeholder="XXX-XXX-XXX-XXX" oninput="formatTIN(this)">
            <div class="error-message" id="tin_error">
              <?php echo isset($errors['tin']) ? $errors['tin'] : ''; ?>
            </div>
          </div>
        </div>
      </div>

      <div class="row mb-1">
        <div class="col-12 col-md-3">
          <div class="field-container">
            For Construction Owned: 
            <input type="text" placeholder="BY AN ENTERPRISE" class="form-control form-control-sm" name="cons_owned" 
                   value="<?php echo htmlspecialchars($cons_owned); ?>" oninput="validateTextField(this, 'cons_owned', false)">
            <div class="error-message" id="cons_owned_error">
              <?php echo isset($errors['cons_owned']) ? $errors['cons_owned'] : ''; ?>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-3">
          <div class="field-container">
            Form Ownership: 
            <input type="text" class="form-control form-control-sm" name="form_ownership" 
                   value="<?php echo htmlspecialchars($form_ownership); ?>" oninput="validateTextField(this, 'form_ownership', false)">
            <div class="error-message" id="form_ownership_error">
              <?php echo isset($errors['form_ownership']) ? $errors['form_ownership'] : ''; ?>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-3">
          <div class="field-container">
            <small>Use Or Character of Occupancy:</small> 
            <input type="text" class="form-control form-control-sm" name="char_occupancy" 
                   value="<?php echo htmlspecialchars($char_occupancy); ?>" oninput="validateTextField(this, 'char_occupancy', false)">
            <div class="error-message" id="char_occupancy_error">
              <?php echo isset($errors['char_occupancy']) ? $errors['char_occupancy'] : ''; ?>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-3">
          <div class="field-container">
            Telephone NO: 
            <input type="text" class="form-control form-control-sm" name="telephone_no" value="<?php echo htmlspecialchars($telephone_no); ?>" 
                   oninput="validatePhone(this)">
            <div class="error-message" id="telephone_no_error">
              <?php echo isset($errors['telephone_no']) ? $errors['telephone_no'] : ''; ?>
            </div>
          </div>
        </div>
      </div>
     
      <div class="mb-1">
        <div class="field-container">
          Address: 
          <input type="text" class="form-control form-control-sm" name="address" 
                 placeholder="No., Street, Barangay, City/Municipality, Zip Code, Telephone No." 
                 value="<?php echo htmlspecialchars($address); ?>" 
                 oninput="validateField(this, 'address')" required>
          <div class="error-message" id="address_error">
            <?php echo isset($errors['address']) ? $errors['address'] : ''; ?>
          </div>
        </div>
      </div>
      
      <div class="mb-1">
        <div class="field-container">
          Location of Construction: 
          <input type="text" class="form-control form-control-sm" name="location_of_construction" 
                 placeholder="Street, Barangay, Lot No., Blk No., TCT No., Tax Dec. No., City/Municipality" 
                 value="<?php echo htmlspecialchars($location_of_construction); ?>" 
                 oninput="validateField(this, 'location_of_construction')" required>
          <div class="error-message" id="location_of_construction_error">
            <?php echo isset($errors['location_of_construction']) ? $errors['location_of_construction'] : ''; ?>
          </div>
        </div>
      </div>
      
      <hr class="my-2">
      
      <div class="mb-1">
        <strong>Scope of Work:</strong>
        <div class="checkbox-wrap mt-1">
          <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="scope_new" value="1" <?php echo isset($_POST['scope_new']) ? 'checked' : ''; ?>> New Construction</div>
          <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="scope_renovation" value="1" <?php echo isset($_POST['scope_renovation']) ? 'checked' : ''; ?>> Renovation</div>
          <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="scope_erection" value="1" <?php echo isset($_POST['scope_erection']) ? 'checked' : ''; ?>> Erection</div>
          <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="scope_repair" value="1" <?php echo isset($_POST['scope_repair']) ? 'checked' : ''; ?>> Repair</div>
          <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="scope_addition" value="1" <?php echo isset($_POST['scope_addition']) ? 'checked' : ''; ?>> Addition</div>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="checkbox" name="scope_others" value="1" <?php echo isset($_POST['scope_others']) ? 'checked' : ''; ?>> Others:
            <input type="text" class="form-control form-control-sm d-inline-block" name="scope_others_specify" style="width: 120px;" value="<?php echo isset($_POST['scope_others_specify']) ? htmlspecialchars($_POST['scope_others_specify']) : ''; ?>">
          </div>
        </div>
      </div>
      
      <hr class="my-2">
      
    </div>

  </div>

  <div class="no-print text-center mt-3">
    <button type="submit" name="btn_submit" class="btn btn-success btn-sm">Submit</button>
    <button type="button" onclick="window.location.href='../client/transaction.php';" class="btn btn-outline-secondary btn-sm">⬅️ Back</button>
  </div>

</form>

<script>
// Show PHP errors on page load
document.addEventListener('DOMContentLoaded', function() {
    <?php if (isset($errors) && !empty($errors)): ?>
        showAllErrors(<?php echo json_encode($errors); ?>);
    <?php endif; ?>
});

// Improved TIN formatting function
function formatTIN(field) {
    let value = field.value.replace(/\D/g, '');
    
    if (value.length > 0) {
        // Format as XXX-XXX-XXX-XXX
        let formatted = '';
        for (let i = 0; i < value.length; i++) {
            if (i === 3 || i === 6 || i === 9) {
                formatted += '-';
            }
            if (i < 12) { // Limit to 12 digits
                formatted += value[i];
            }
        }
        field.value = formatted;
    }
    
    validateTIN(field);
}

// Improved TIN validation
function validateTIN(field) {
    const value = field.value.trim();
    const errorElement = document.getElementById(field.name + '_error') || document.getElementById('tin_error');
    
    if (value === '') {
        clearError(field, errorElement);
        return true;
    }
    
    // Remove dashes for validation
    const cleanValue = value.replace(/-/g, '');
    
    // Check if it's exactly 12 digits
    if (!/^\d{12}$/.test(cleanValue)) {
        showError(field, errorElement, 'TIN must contain exactly 12 digits (XXX-XXX-XXX-XXX)');
        return false;
    } else {
        clearError(field, errorElement);
        return true;
    }
}

// Validation functions
function validateField(field, fieldName) {
    const value = field.value.trim();
    const errorElement = document.getElementById(fieldName + '_error');
    
    if (value === '') {
        showError(field, errorElement, 'This field is required');
        return false;
    } else {
        clearError(field, errorElement);
        return true;
    }
}

function validateTextField(field, fieldName, isRequired) {
    const value = field.value.trim();
    const errorElement = document.getElementById(fieldName + '_error');
    
    // Remove numbers while typing
    field.value = value.replace(/[0-9]/g, '');
    
    if (isRequired && value === '') {
        showError(field, errorElement, 'This field is required');
        return false;
    }
    
    // Check if there are numbers (should be removed already, but double-check)
    if (/[0-9]/.test(value)) {
        showError(field, errorElement, 'This field should not contain numbers');
        return false;
    } else {
        clearError(field, errorElement);
        return true;
    }
}

function validateInitial(field) {
    const value = field.value.trim();
    const errorElement = document.getElementById('mi_error');
    
    // Only allow letters and maximum 1 character
    field.value = value.replace(/[^a-zA-Z]/g, '').substring(0, 1).toUpperCase();
    
    // Check for numbers
    if (/[0-9]/.test(value)) {
        showError(field, errorElement, 'Middle initial should not contain numbers');
        return false;
    }
    
    if (value.length > 1) {
        showError(field, errorElement, 'Middle initial should be 1 character only');
        return false;
    } else {
        clearError(field, errorElement);
        return true;
    }
}

function validatePhone(field) {
    const value = field.value.trim();
    const errorElement = document.getElementById('telephone_no_error');
    
    if (value === '') {
        clearError(field, errorElement);
        return true;
    }
    
    // Basic phone validation - allow numbers, spaces, hyphens, parentheses, and plus
    const phoneRegex = /^[\d\s\-\(\)\+]+$/;
    if (!phoneRegex.test(value)) {
        showError(field, errorElement, 'Invalid telephone number format');
        return false;
    } else {
        clearError(field, errorElement);
        return true;
    }
}

function showError(field, errorElement, message) {
    if (!field || !errorElement) return;
    
    field.classList.add('error-field');
    errorElement.textContent = message;
    errorElement.style.display = 'block';
}

function clearError(field, errorElement) {
    if (!field || !errorElement) return;
    
    field.classList.remove('error-field');
    errorElement.style.display = 'none';
}

function showErrorNotification(message) {
    const notification = document.getElementById('errorNotification');
    const content = document.getElementById('errorContent');
    if (!notification || !content) return;
    
    content.textContent = message;
    notification.style.display = 'block';
    
    // Auto-hide after 5 seconds
    setTimeout(hideErrorNotification, 5000);
}

function hideErrorNotification() {
    const notification = document.getElementById('errorNotification');
    if (notification) {
        notification.style.display = 'none';
    }
}

function showAllErrors(errors) {
    let errorMessages = [];
    
    // Show errors for each field
    for (const [fieldName, errorMessage] of Object.entries(errors)) {
        const field = document.querySelector(`[name="${fieldName}"]`);
        const errorElement = document.getElementById(fieldName + '_error');
        
        if (field && errorElement) {
            showError(field, errorElement, errorMessage);
            errorMessages.push(errorMessage);
        }
    }
    
    // Show notification with all errors
    if (errorMessages.length > 0) {
        const notification = document.getElementById('errorNotification');
        const content = document.getElementById('errorContent');
        if (notification && content) {
            content.innerHTML = '<ul class="error-list">' + 
                errorMessages.map(msg => `<li>${msg}</li>`).join('') + 
                '</ul>';
            notification.style.display = 'block';
            
            // Scroll to first error field
            const firstErrorField = document.querySelector('.error-field');
            if (firstErrorField) {
                firstErrorField.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstErrorField.focus();
            }
        }
    }
}

// Form validation before submission
document.getElementById('permitForm').addEventListener('submit', function(e) {
    if (!validateForm()) {
        e.preventDefault();
        showErrorNotification('Please fix the errors in the form before submitting.');
    }
});

function validateForm() {
    const requiredFields = [
        'lastname',
        'firstname', 
        'address',
        'location_of_construction'
    ];
    
    const textFields = [
        { name: 'lastname', required: true },
        { name: 'firstname', required: true },
        { name: 'mi', required: false },
        { name: 'cons_owned', required: false },
        { name: 'form_ownership', required: false },
        { name: 'char_occupancy', required: false }
    ];
    
    let isValid = true;
    
    // Validate required fields
    requiredFields.forEach(fieldName => {
        const field = document.querySelector(`[name="${fieldName}"]`);
        if (!validateField(field, fieldName)) {
            isValid = false;
        }
    });
    
    // Validate text fields (no numbers)
    textFields.forEach(fieldInfo => {
        const field = document.querySelector(`[name="${fieldInfo.name}"]`);
        if (!validateTextField(field, fieldInfo.name, fieldInfo.required)) {
            isValid = false;
        }
    });
    
    // Validate TIN fields
    const tinFields = document.querySelectorAll('input[name="tin"], input[name="design_tin"], input[name="inspector_tin"]');
    tinFields.forEach(field => {
        if (field.value.trim() !== '' && !validateTIN(field)) {
            isValid = false;
        }
    });
    
    // Validate phone
    const phoneField = document.querySelector('[name="telephone_no"]');
    if (phoneField.value.trim() !== '' && !validatePhone(phoneField)) {
        isValid = false;
    }
    
    // Validate middle initial
    const miField = document.querySelector('[name="mi"]');
    if (miField.value.trim() !== '' && !validateInitial(miField)) {
        isValid = false;
    }
    
    return isValid;
}

// Auto-format phone input
document.querySelector('[name="telephone_no"]').addEventListener('input', function(e) {
    e.target.value = e.target.value.replace(/[^\d\s\-\(\)\+]/g, '');
});

// Prevent number input in text fields
document.querySelectorAll('input[type="text"]').forEach(field => {
    if (!['tin', 'telephone_no', 'design_tin', 'inspector_tin'].includes(field.name)) {
        field.addEventListener('keypress', function(e) {
            if (/[0-9]/.test(e.key)) {
                e.preventDefault();
            }
        });
    }
});
</script>

</body>
</html>