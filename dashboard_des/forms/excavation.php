<?php
session_start();

include '../../database/dbcon.php';

// Initialize variables
$application_no = isset($_GET['application_no']) ? $_GET['application_no'] : '';
$client_id = isset($_SESSION['client_id']) ? $_SESSION['client_id'] : null;

// Fetch data from tbl_pendingpermits based on application_no
$bpermit_no = '';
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

// Additional fields for professional information
$design_professional = '';
$design_address = '';
$design_prc = '';
$design_validity = '';
$design_ptr = '';
$design_date_issued = '';
$design_issued_at = '';
$design_tin = '';
$inspector_professional = '';
$inspector_address = '';
$inspector_prc = '';
$inspector_validity = '';
$inspector_ptr = '';
$inspector_date_issued = '';
$inspector_issued_at = '';
$inspector_tin = '';
$building_owner = '';
$owner_address = '';
$owner_ctc = '';
$owner_date_issued = '';
$owner_place_issued = '';
$lot_owner = '';
$lot_owner_address = '';
$lot_owner_ctc = '';
$lot_owner_date_issued = '';
$lot_owner_place_issued = '';

// Checkbox data
$scope_new = '';
$scope_renovation = '';
$scope_erection = '';
$scope_repair = '';
$scope_addition = '';
$scope_others = '';
$scope_others_specify = '';
$group_a = '';
$group_b = '';
$group_c = '';
$group_d = '';
$group_e = '';
$group_f = '';
$group_g = '';
$group_h = '';
$group_i = '';
$group_j = '';
$group_others = '';
$group_others_specify = '';
$excavation_fills = '';
$foundation_walls = '';
$pile_foundations = '';
$grading_earthworks = '';
$excavation_others = '';
$excavation_others_specify = '';

// Fetch data from tbl_pendingpermits if application_no is provided
if (!empty($application_no)) {
    $sql = "SELECT * FROM tbl_pendingpermits WHERE application_no = '$application_no'";
    $result = mysqli_query($conn, $sql);
    
    if ($result && $row = mysqli_fetch_assoc($result)) {
        // Populate all fields from database
        $application_no = $row['application_no'];
        $bpermit_no = $row['bpermit_no']; // Get bpermit_no from database
        $eggp_no = $row['eggp_no'];
        $lastname = $row['lastname'];
        $firstname = $row['firstname'];
        $mi = $row['mi'];
        $tin = $row['tin'];
        $cons_owned = $row['cons_owned'];
        $form_ownership = $row['form_ownership'];
        $char_occupancy = $row['char_occupancy'];
        $telephone_no = $row['telephone_no'];
        $address = $row['address'];
        $location_of_construction = $row['location_of_construction'];
        $permit_name = $row['permit_name'];
        $date = $row['date'];
        
        // Parse scope_work data
        // Add your scope work parsing logic here
    }
}

// Handle Approve and Ignore actions
if (isset($_POST['btn_approve']) || isset($_POST['btn_ignore'])) {
    $application_no = mysqli_real_escape_string($conn, $_POST['application_no']);
    
    if (isset($_POST['btn_approve'])) {
        $permit_status = 'approved';
        
        // Get start date from form and calculate end date (start date + 1 year)
        $start_date = mysqli_real_escape_string($conn, $_POST['start_date']);
        if (!empty($start_date)) {
            $end_date = date('Y-m-d', strtotime($start_date . ' +1 year'));
            
            $update_sql = "UPDATE tbl_application 
                          SET permit_status = 'approved', 
                              start_date = '$start_date', 
                              end_date = '$end_date' 
                          WHERE application_no = '$application_no'";
        } else {
            $update_sql = "UPDATE tbl_application SET permit_status = 'approved' WHERE application_no = '$application_no'";
        }
        
        $success_message = "Excavation Permit approved successfully!";
    } else {
        $permit_status = 'ignored';
        $update_sql = "UPDATE tbl_application SET permit_status = 'ignored' WHERE application_no = '$application_no'";
        $success_message = "Excavation Permit ignored successfully!";
    }
    
    if (mysqli_query($conn, $update_sql)) {
        echo "<script>alert('$success_message'); window.location.href='../application.php';</script>";
    } else {
        echo "<script>alert('Error updating permit status: " . mysqli_error($conn) . "');</script>";
    }
}

// Handle Send Message action
if (isset($_POST['btn_send_message'])) {
    $application_no = mysqli_real_escape_string($conn, $_POST['application_no']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    
    $update_sql = "UPDATE tbl_application SET message = '$message' WHERE application_no = '$application_no'";
    
    if (mysqli_query($conn, $update_sql)) {
        echo "<script>alert('Message sent successfully!'); window.location.href='../application.php';</script>";
    } else {
        echo "<script>alert('Error sending message: " . mysqli_error($conn) . "');</script>";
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
      width: 8.5in;
      min-height: 13in;
      margin: 0 auto;
      padding: 0.5in;
      background-color: #fff;
      border: none;
      box-sizing: border-box;
      page-break-after: always;
    }
    .form-section:last-child {
      page-break-after: auto;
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
    
    /* View mode styles */
    .view-mode input, .view-mode select, .view-mode textarea {
      background-color: #f8f9fa !important;
      border: 1px solid #ced4da;
      color: #000;
    }
    .view-mode .form-check-input {
      pointer-events: none;
      opacity: 0.5;
    }
    .view-mode .btn-primary {
      display: none;
    }
    
    .action-buttons {
      display: flex;
      gap: 10px;
      justify-content: center;
      margin-top: 20px;
    }
    .btn-approve {
      background-color: #28a745;
      border-color: #28a745;
      color: white;
    }
    .btn-ignore {
      background-color: #dc3545;
      border-color: #dc3545;
      color: white;
    }
    .btn-message {
      background-color: #17a2b8;
      border-color: #17a2b8;
      color: white;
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
    }
    @media screen {
      body {
        padding: 20px;
        background-color: #f8f9fa;
      }
      .form-section {
        border: 1px solid #ccc;
        margin-bottom: 20px;
        box-shadow: 0 0 10px rgba(0,0,0,0.1);
      }
    }
    
    /* Date input styling */
    .date-input-group {
      margin-bottom: 15px;
    }
    .date-input-group label {
      font-weight: bold;
      margin-bottom: 5px;
    }
    .computed-date {
      background-color: #e9ecef;
      padding: 8px;
      border-radius: 4px;
      margin-top: 5px;
      font-weight: bold;
    }
  </style>
</head>
<body class="view-mode">

<form action="" method="post">
  <!-- FIRST PAGE -->
  <div class="form-section">
    <h6 class="text-center mb-1">Republic of the Philippines</h6>
    <h6 class="text-center mb-1">City/Municipality of <strong>Dolores</strong></h6>
    <h6 class="text-center mb-1">Province of <strong>Eastern Samar</strong></h6>
    <h5 class="text-center mb-2">OFFICE OF THE BUILDING OFFICIAL</h5>
    <div class="form-title">EXCAVATION AND GROUND PREPARATION PERMIT</div>

    <input type="hidden" name="application_no" value="<?php echo htmlspecialchars($application_no); ?>">

    <div class="row mb-2">
      <div class="col-4">APPLICATION NO.: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($application_no); ?>" readonly></div>
      <div class="col-4">EGPP NO.: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($eggp_no); ?>" readonly></div>
      <div class="col-4">BUILDING PERMIT NO.: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($bpermit_no); ?>" readonly></div>
    </div>

    <div class="box-title">BOX 1 (TO BE ACCOMPLISHED BY THE OWNER/APPLICANT)</div>
    <div class="box-content">
      <div class="row mb-1">
        <div class="col-3">Last Name: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($lastname); ?>" readonly></div>
        <div class="col-3">First Name: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($firstname); ?>" readonly></div>
        <div class="col-2">M.I.: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($mi); ?>" readonly></div>
        <div class="col-4">TIN: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($tin); ?>" readonly></div>
      </div>

      <div class="row mb-1">
        <div class="col-3">For Construction Owned: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($cons_owned); ?>" readonly></div>
        <div class="col-3">Form Ownership: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($form_ownership); ?>" readonly></div>
        <div class="col-3"><small>Use Or Character of Occupancy:</small> <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($char_occupancy); ?>" readonly></div>
        <div class="col-3">Telephone NO: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($telephone_no); ?>" readonly></div>
      </div>
     
      <div class="mb-1">Address: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($address); ?>" readonly></div>
      <div class="mb-1">Location of Construction: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($location_of_construction); ?>" readonly></div>
      
      <hr class="my-2">
      
      <div class="mb-1">
        <strong>Scope of Work:</strong>
        <div class="checkbox-wrap mt-1">
          <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" <?php echo $scope_new; ?> disabled> New Construction</div>
          <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" <?php echo $scope_renovation; ?> disabled> Renovation</div>
          <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" <?php echo $scope_erection; ?> disabled> Erection</div>
          <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" <?php echo $scope_repair; ?> disabled> Repair</div>
          <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" <?php echo $scope_addition; ?> disabled> Addition</div>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="checkbox" <?php echo $scope_others; ?> disabled> Others:
            <input type="text" class="form-control form-control-sm d-inline-block" value="<?php echo htmlspecialchars($scope_others_specify); ?>" style="width: 120px;" readonly>
          </div>
        </div>
      </div>
      
      <hr class="my-2">
      
      <div class="mb-1">
        <strong>Use or Character of Occupancy:</strong>
        <div class="row mt-1">
          <div class="col-6">
            <div class="form-check"><input class="form-check-input" type="checkbox" <?php echo $group_a; ?> disabled><label class="form-check-label">GROUP A: RESIDENTIAL, DWELLINGS</label></div>
            <div class="form-check"><input class="form-check-input" type="checkbox" <?php echo $group_b; ?> disabled><label class="form-check-label">GROUP B: RESIDENTIAL HOTEL, APARTMENT</label></div>
            <div class="form-check"><input class="form-check-input" type="checkbox" <?php echo $group_c; ?> disabled><label class="form-check-label">GROUP C: EDUCATIONAL, RECREATIONAL</label></div>
            <div class="form-check"><input class="form-check-input" type="checkbox" <?php echo $group_d; ?> disabled><label class="form-check-label">GROUP D: INSTITUTIONAL</label></div>
            <div class="form-check"><input class="form-check-input" type="checkbox" <?php echo $group_e; ?> disabled><label class="form-check-label">GROUP E: BUSINESS AND MERCANTILE</label></div>
          </div>
          <div class="col-6">
            <div class="form-check"><input class="form-check-input" type="checkbox" <?php echo $group_f; ?> disabled><label class="form-check-label">GROUP F: INDUSTRIAL</label></div>
            <div class="form-check"><input class="form-check-input" type="checkbox" <?php echo $group_g; ?> disabled><label class="form-check-label">GROUP G: INDUSTRIAL STORAGE AND HAZARDOUS</label></div>
            <div class="form-check"><input class="form-check-input" type="checkbox" <?php echo $group_h; ?> disabled><label class="form-check-label">GROUP H: RECREATIONAL ASSEMBLY OCCUPANT LOAD LESS THAN 1000</label></div>
            <div class="form-check"><input class="form-check-input" type="checkbox" <?php echo $group_i; ?> disabled><label class="form-check-label">GROUP I: RECREATIONAL ASSEMBLY OCCUPANT LOAD 1000 OR MORE</label></div>
            <div class="form-check"><input class="form-check-input" type="checkbox" <?php echo $group_j; ?> disabled><label class="form-check-label">GROUP J: AGRICULTURAL ACCESSORY</label></div>
          </div>
          <div class="col-12">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" <?php echo $group_others; ?> disabled> 
              <label class="form-check-label">OTHERS (specify)</label>
              <input type="text" class="form-control form-control-sm d-inline-block" value="<?php echo htmlspecialchars($group_others_specify); ?>" style="width: 200px;" readonly>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-6">
        <div class="box-title">BOX 2</div>
        <div class="box-content">
          <p class="mb-1"><small>DESIGN PROFESSIONAL, PLANS AND SPECIFICATIONS</small></p>
          <label><small>ARCHITECT OR CIVIL ENGINEER (Signed and Sealed Over Printed Name)</small></label>
          <input type="text" class="form-control form-control-sm mb-1" value="<?php echo htmlspecialchars($design_professional); ?>" readonly>
          <div class="row">
            <div class="col-12">Address: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($design_address); ?>" readonly></div>
          </div>
          <div class="row mt-1">
            <div class="col-6">PRC No.: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($design_prc); ?>" readonly></div>
            <div class="col-6">Validity: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($design_validity); ?>" readonly></div>
          </div>
          <div class="row mt-1">
            <div class="col-6">PTR No.: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($design_ptr); ?>" readonly></div>
            <div class="col-6">Date Issued: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($design_date_issued); ?>" readonly></div>
          </div>
          <div class="row mt-1">
            <div class="col-6">Issued at: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($design_issued_at); ?>" readonly></div>
            <div class="col-6">TIN: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($design_tin); ?>" readonly></div>
          </div>
        </div>
      </div>

      <div class="col-6">
        <div class="box-title">BOX 3 - FULL-TIME INSPECTOR AND SUPERVISOR OF CONSTRUCTION WORKS</div>
        <div class="box-content">
          <label><small>ARCHITECT OR CIVIL ENGINEER (Signed and Sealed Over Printed Name)</small></label>
          <input type="text" class="form-control form-control-sm mb-1" value="<?php echo htmlspecialchars($inspector_professional); ?>" readonly>
          <div class="row">
            <div class="col-12">Address: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($inspector_address); ?>" readonly></div>
          </div>
          <div class="row mt-1">
            <div class="col-6">PRC No.: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($inspector_prc); ?>" readonly></div>
            <div class="col-6">Validity: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($inspector_validity); ?>" readonly></div>
          </div>
          <div class="row mt-1">
            <div class="col-6">PTR No.: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($inspector_ptr); ?>" readonly></div>
            <div class="col-6">Date Issued: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($inspector_date_issued); ?>" readonly></div>
          </div>
          <div class="row mt-1">
            <div class="col-6">Issued at: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($inspector_issued_at); ?>" readonly></div>
            <div class="col-6">TIN: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($inspector_tin); ?>" readonly></div>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-6">
        <div class="box-title">BOX 4</div>
        <div class="box-content">
          <p class="mb-1"><small>BUILDING OWNER</small></p>
          <label><small>(Signature Over Printed Name)</small></label>
          <input type="text" class="form-control form-control-sm mb-1" value="<?php echo htmlspecialchars($building_owner); ?>" readonly>
          <div class="row">
            <div class="col-12">Address: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($owner_address); ?>" readonly></div>
          </div>
          <div class="row mt-1">
            <div class="col-4">CTC No.: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($owner_ctc); ?>" readonly></div>
            <div class="col-4">Date Issued: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($owner_date_issued); ?>" readonly></div>
            <div class="col-4">Place Issued: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($owner_place_issued); ?>" readonly></div>
          </div>
        </div>
      </div>
      <div class="col-6">
        <div class="box-title">BOX 5</div>
        <div class="box-content">
          <p class="mb-1"><small>WITH MY CONSENT: LOT OWNER</small></p>
          <label><small>(Signature Over Printed Name)</small></label>
          <input type="text" class="form-control form-control-sm mb-1" value="<?php echo htmlspecialchars($lot_owner); ?>" readonly>
          <div class="row">
            <div class="col-12">Address: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($lot_owner_address); ?>" readonly></div>
          </div>
          <div class="row mt-1">
            <div class="col-4">CTC No.: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($lot_owner_ctc); ?>" readonly></div>
            <div class="col-4">Date Issued: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($lot_owner_date_issued); ?>" readonly></div>
            <div class="col-4">Place Issued: <input type="text" class="form-control form-control-sm" value="<?php echo htmlspecialchars($lot_owner_place_issued); ?>" readonly></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- SECOND PAGE -->
  <div class="form-section">
    <div class="box-title">BOX 6 (TO BE ACCOMPLISHED BY THE DESIGN PROFESSIONAL)</div>
    <div class="box-content">
      <div class="checkbox-wrap">
        <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" <?php echo $excavation_fills; ?> disabled> Excavation and Fills</div>
        <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" <?php echo $foundation_walls; ?> disabled> Foundation and Retaining Walls</div>
        <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" <?php echo $pile_foundations; ?> disabled> Pile Foundations</div>
        <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" <?php echo $grading_earthworks; ?> disabled> Grading and Earthworks</div>
        <div class="form-check form-check-inline">
          <input class="form-check-input" type="checkbox" <?php echo $excavation_others; ?> disabled> Others (Specify): 
          <input type="text" class="form-control form-control-sm d-inline-block" value="<?php echo htmlspecialchars($excavation_others_specify); ?>" style="width: 150px;" readonly>
        </div>
      </div>
    </div>

    <div class="box-title">BOX 7 (TO BE ACCOMPLISHED BY THE BUILDING OFFICIAL)</div>
    <div class="box-content">
      <p class="fw-bold mb-1">ACTION TAKEN:</p>
      <p class="mb-2">PERMIT IS HEREBY ISSUED/GRANTED SUBJECT TO THE FOLLOWING CONDITIONS:</p>
      <ol style="font-size: 0.65rem; padding-left: 15px;" class="mb-3">
        <li class="mb-1">That under Article 1723 of the Civil Code of the Philippines...</li>
        <li class="mb-1">That the proposed excavation and ground preparation...</li>
        <li class="mb-1">
          That prior to commencement of the proposed projects:
          <ol type="a" style="padding-left: 20px;">
            <li class="mb-1">Relocation survey by licensed Geodetic Engineer...</li>
            <li class="mb-1">Verification with the adjoining lot owner...</li>
            <li class="mb-1">Engagement of a licensed Architect or Civil Engineer...</li>
            <li class="mb-1">Logbook, construction signage, and submission of reports...</li>
          </ol>
        </li>
        <li class="mb-1">
          That during excavation:
          <ol type="a" style="padding-left: 20px;">
            <li class="mb-1">Licensed engineer/architect to supervise...</li>
            <li class="mb-1">Waste disposal and drainage compliance...</li>
          </ol>
        </li>
        <li class="mb-1">That this permit does not guarantee subsequent granting of principal building permit...</li>
        <li class="mb-1">That this permit does not serve as exemption from other required permits/clearances...</li>
        <li class="mb-1">For excavations more than 50 cubic meters...</li>
      </ol>

      <div class="mt-4">
        PERMIT ISSUED BY:<br /><br />
        <strong>Engr. JUDITH P. ORAYA</strong><br />
        BUILDING OFFICIAL<br />
        (Signature Over Printed Name)<br />
        Date: _______________________
      </div>
    </div>
  </div>

  <!-- ACTION BUTTONS -->
  <div class="no-print text-center mt-3">
    
  </div>

  <div class="action-buttons no-print">
    <button type="button" class="btn btn-approve btn-sm" data-bs-toggle="modal" data-bs-target="#approveModal" data-action="approve">
      ✅ Approve
    </button>
    <button onclick="window.print()" class="btn btn-primary btn-sm">Print Form</button>
    <button onclick="window.print()" style="background:dodgerblue; color:white; padding:7px 15px">Print Form</button>
    
    <button type="button" onclick="window.location.href='../application.php';" class="btn btn-outline-secondary btn-sm">⬅️ Back</button>
   
  </div>

</form>

<!-- Approve Modal with Start Date Input -->
<div class="modal fade" id="approveModal" tabindex="-1" aria-labelledby="approveModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="approveModalLabel">Approve Excavation Permit</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="post">
        <input type="hidden" name="application_no" value="<?php echo htmlspecialchars($application_no); ?>">
        <div class="modal-body">
          <p>Are you sure you want to approve this Excavation Permit?</p>
          
          <div class="date-input-group">
            <label for="start_date" class="form-label">Start Date of Construction: <span class="text-danger">*</span></label>
            <input type="date" class="form-control" id="start_date" name="start_date" required 
                   min="<?php echo date('Y-m-d'); ?>" 
                 >
            <small class="text-muted">Select the start date for construction</small>
          </div>
          
          <div class="date-input-group">
            <label class="form-label">Computed End Date:</label>
            <div id="end_date_display" class="computed-date">Please select a start date</div>
            <input type="hidden" id="computed_end_date" name="computed_end_date">
            <small class="text-muted">End date will be automatically calculated (start date + 1 year)</small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success" name="btn_approve">Confirm Approve</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Confirmation Modal for Ignore -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="confirmModalLabel">Confirm Action</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="post">
        <input type="hidden" name="application_no" value="<?php echo htmlspecialchars($application_no); ?>">
        <div class="modal-body">
          <p id="confirmMessage">Are you sure you want to proceed with this action?</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger" name="btn_ignore" id="modal_ignore_btn" style="display: none;">Confirm Ignore</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Message Modal -->
<div class="modal fade" id="messageModal" tabindex="-1" aria-labelledby="messageModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="messageModalLabel">Send Message</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="post">
        <input type="hidden" name="application_no" value="<?php echo htmlspecialchars($application_no); ?>">
        <div class="modal-body">
          <div class="mb-3">
            <label for="message" class="form-label">Message:</label>
            <textarea class="form-control" id="message" name="message" rows="4" placeholder="Enter your message here..." required></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" name="btn_send_message">Send Message</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Function to calculate end date (start date + 1 year)
function calculateEndDate() {
    const startDateInput = document.getElementById('start_date');
    const endDateDisplay = document.getElementById('end_date_display');
    const computedEndDateInput = document.getElementById('computed_end_date');
    
    if (startDateInput.value) {
        const startDate = new Date(startDateInput.value);
        const endDate = new Date(startDate);
        endDate.setFullYear(endDate.getFullYear() + 1);
        
        // Format date for display
        const formattedEndDate = endDate.toISOString().split('T')[0];
        const displayDate = endDate.toLocaleDateString('en-US', { 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        });
        
        endDateDisplay.textContent = displayDate + ' (' + formattedEndDate + ')';
        computedEndDateInput.value = formattedEndDate;
    } else {
        endDateDisplay.textContent = 'Please select a start date';
        computedEndDateInput.value = '';
    }
}

// Handle confirmation modal actions
document.addEventListener('DOMContentLoaded', function() {
    const confirmModal = document.getElementById('confirmModal');
    
    confirmModal.addEventListener('show.bs.modal', function(event) {
        const button = event.relatedTarget;
        const action = button.getAttribute('data-action');
        const modalTitle = confirmModal.querySelector('.modal-title');
        const confirmMessage = confirmModal.querySelector('#confirmMessage');
        const ignoreBtn = confirmModal.querySelector('#modal_ignore_btn');
        
        if (action === 'ignore') {
            modalTitle.textContent = 'Confirm Ignore';
            confirmMessage.textContent = 'Are you sure you want to ignore this Excavation Permit?';
            ignoreBtn.style.display = 'inline-block';
        }
    });
    
    // Set minimum date for start date to today
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('start_date').min = today;
});
</script>
</body>
</html>