<?php
session_start();

include '../../database/dbcon.php';

// Initialize variables
$bpermit_no = '';
$bpermitno_issued_date = '';
$fsec_no = '';
$fsecno_issued_date = '';
$application_date = '';
$applicant_name = '';
$applicant_address = '';
$zipcode = '';
$contact = '';
$req_folder_path = '';
$project_name = '';
$project_location = '';
$char_of_occupancy = '';
$no_of_stores = '';
$no_of_units = '';
$total_gross_farea = '';
$completion_date = '';
$comm_tax_certno = '';
$date_issued = '';

// Check if bpermit_no is provided via GET (from application.php)
$is_view_mode = false;
if (isset($_GET['bpermit_no']) && !empty($_GET['bpermit_no'])) {
    $is_view_mode = true;
    $bpermit_no = mysqli_real_escape_string($conn, $_GET['bpermit_no']);
    
    // Fetch the record from database using bpermit_no
    $sql = "SELECT * FROM tbl_occupancy WHERE bpermit_no = '$bpermit_no'";
    $result = mysqli_query($conn, $sql);
    
    if ($result && $row = mysqli_fetch_assoc($result)) {
        // Populate variables from fetched data
        $bpermit_no = $row['bpermit_no'];
        $bpermitno_issued_date = $row['bpermitno_issued_date'];
        $fsec_no = $row['fsec_no'];
        $fsecno_issued_date = $row['fsecno_issued_date'];
        $application_date = $row['application_date'];
        $applicant_name = $row['applicant_name'];
        $applicant_address = $row['applicant_address'];
        $zipcode = $row['zipcode'];
        $contact = $row['contact'];
        $req_folder_path = $row['req_folder_path'];
        $project_name = $row['project_name'];
        $project_location = $row['project_location'];
        $char_of_occupancy = $row['char_of_occupancy'];
        $no_of_stores = $row['no_of_stores'];
        $no_of_units = $row['no_of_units'];
        $total_gross_farea = $row['total_gross_farea'];
        $completion_date = $row['completion_date'];
        $comm_tax_certno = $row['comm_tax_certno'];
        $date_issued = $row['date_issued'];
    } else {
        // If no record found, show error and redirect
        echo "<script>alert('Record not found for Building Permit No: " . htmlspecialchars($bpermit_no) . "'); window.location.href='../client/transaction.php';</script>";
        exit();
    }
} 
// Check if this is view mode (ID provided via GET) - keep existing functionality
else if (isset($_GET['id']) && !empty($_GET['id'])) {
    $is_view_mode = true;
    $occupancy_id = mysqli_real_escape_string($conn, $_GET['id']);
    
    // Fetch the record from database
    $sql = "SELECT * FROM tbl_occupancy WHERE occupancy_id = '$occupancy_id'";
    $result = mysqli_query($conn, $sql);
    
    if ($result && $row = mysqli_fetch_assoc($result)) {
        // Populate variables from fetched data
        $bpermit_no = $row['bpermit_no'];
        $bpermitno_issued_date = $row['bpermitno_issued_date'];
        $fsec_no = $row['fsec_no'];
        $fsecno_issued_date = $row['fsecno_issued_date'];
        $application_date = $row['application_date'];
        $applicant_name = $row['applicant_name'];
        $applicant_address = $row['applicant_address'];
        $zipcode = $row['zipcode'];
        $contact = $row['contact'];
        $req_folder_path = $row['req_folder_path'];
        $project_name = $row['project_name'];
        $project_location = $row['project_location'];
        $char_of_occupancy = $row['char_of_occupancy'];
        $no_of_stores = $row['no_of_stores'];
        $no_of_units = $row['no_of_units'];
        $total_gross_farea = $row['total_gross_farea'];
        $completion_date = $row['completion_date'];
        $comm_tax_certno = $row['comm_tax_certno'];
        $date_issued = $row['date_issued'];
    } else {
        // If no record found, show error and redirect or handle
        echo "<script>alert('Record not found.'); window.location.href='../application.php';</script>";
        exit;
    }
} else {
    // Create mode: Auto-generate if empty (on GET or if not provided in POST)
    if (empty($bpermit_no) && isset($_SESSION['client_id'])) {
        $client_id_temp = $_SESSION['client_id'];
        $current_year = date('Y');
        
        // Auto-generate Building Permit No. (sequential per client per year)
        $escaped_client = mysqli_real_escape_string($conn, $client_id_temp);
        $sql_bp = "SELECT COUNT(*) as cnt FROM tbl_occupancy WHERE client_id = '$escaped_client' AND bpermit_no LIKE 'BP-$current_year-%'";
        $result_bp = mysqli_query($conn, $sql_bp);
        $row_bp = mysqli_fetch_assoc($result_bp);
        $bp_seq = (int)$row_bp['cnt'] + 1;
        $bpermit_no = "BP-$current_year-" . str_pad($bp_seq, 4, '0', STR_PAD_LEFT);
        
        // Auto-generate FSEC No. (sequential per client per year)
        $sql_fsec = "SELECT COUNT(*) as cnt FROM tbl_occupancy WHERE client_id = '$escaped_client' AND fsec_no LIKE 'FSEC-$current_year-%'";
        $result_fsec = mysqli_query($conn, $sql_fsec);
        $row_fsec = mysqli_fetch_assoc($result_fsec);
        $fsec_seq = (int)$row_fsec['cnt'] + 1;
        $fsec_no = "FSEC-$current_year-" . str_pad($fsec_seq, 4, '0', STR_PAD_LEFT);
        
        // Auto-set dates if empty
        if (empty($bpermitno_issued_date)) $bpermitno_issued_date = date('Y-m-d');
        if (empty($fsecno_issued_date)) $fsecno_issued_date = date('Y-m-d');
        if (empty($application_date)) $application_date = date('Y-m-d');
    }
}

// Handle form submission for new records
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['btn_submit'])) {
    if(isset($_POST['btn_submit'])){
        $client_id          = $_SESSION['client_id'];
        $bpermit_no         = mysqli_real_escape_string($conn, $_POST['bpermit_no']);
        $bpermitno_issued_date = mysqli_real_escape_string($conn, $_POST['bpermitno_issued_date']);
        $fsec_no            = mysqli_real_escape_string($conn, $_POST['fsec_no']);
        $fsecno_issued_date = mysqli_real_escape_string($conn, $_POST['fsecno_issued_date']);
        $application_date   = mysqli_real_escape_string($conn, $_POST['application_date']);
        $applicant_name     = mysqli_real_escape_string($conn, $_POST['applicant_name']);
        $applicant_address  = mysqli_real_escape_string($conn, $_POST['applicant_address']);
        $zipcode            = mysqli_real_escape_string($conn, $_POST['zipcode']);
        $contact            = mysqli_real_escape_string($conn, $_POST['contact']);
        $project_name       = mysqli_real_escape_string($conn, $_POST['project_name']);
        $project_location   = mysqli_real_escape_string($conn, $_POST['project_location']);
        $char_of_occupancy  = mysqli_real_escape_string($conn, $_POST['char_of_occupancy']);
        $no_of_stores       = mysqli_real_escape_string($conn, $_POST['no_of_stores']);
        $no_of_units        = mysqli_real_escape_string($conn, $_POST['no_of_units']);
        $total_gross_farea  = mysqli_real_escape_string($conn, $_POST['total_gross_farea']);
        $completion_date    = mysqli_real_escape_string($conn, $_POST['completion_date']);
        $comm_tax_certno    = mysqli_real_escape_string($conn, $_POST['comm_tax_certno']);
        $date_issued        = mysqli_real_escape_string($conn, $_POST['date_issued']);
        

        $sql = "INSERT INTO tbl_occupancy 
            (client_id, bpermit_no, bpermitno_issued_date, fsec_no, fsecno_issued_date, 
             application_date, applicant_name, applicant_address, zipcode, contact,
             project_name, project_location, char_of_occupancy, no_of_stores, no_of_units,
             total_gross_farea, completion_date, comm_tax_certno, date_issued) 
            VALUES 
            ('$client_id', '$bpermit_no', '$bpermitno_issued_date', '$fsec_no', '$fsecno_issued_date',
             '$application_date', '$applicant_name', '$applicant_address', '$zipcode', '$contact',
             '$project_name', '$project_location', '$char_of_occupancy', '$no_of_stores', '$no_of_units',
             '$total_gross_farea', '$completion_date', '$comm_tax_certno', '$date_issued'
             )";

             
        $sqls = "INSERT INTO tbl_application 
            (client_id, bpermit_no, application_date, fullname, address, status, visit_schedule, permit_status) 
            VALUES 
            ('$client_id', '$bpermit_no', 
             '$application_date', '$applicant_name', '$applicant_address', 'pending', 'pending', 'pending'
             )";

        if (mysqli_query($conn, $sql) && mysqli_query($conn, $sqls)) {
            echo "<script>alert('New record created successfully'); window.location.href ='../client/transaction.html';</script>";
        } else {
            echo "Error: " . mysqli_error($conn);
        }
    }
}

// Handle Approve and Ignore actions
if (isset($_POST['btn_approve']) || isset($_POST['btn_ignore'])) {
    $bpermit_no = mysqli_real_escape_string($conn, $_POST['bpermit_no']);
    
    if (isset($_POST['btn_approve'])) {
        $status = 'approved';
        $update_sql = "UPDATE tbl_application SET status = 'approved' WHERE bpermit_no = '$bpermit_no'";
        $success_message = "Application approved successfully!";
    } else {
        $status = 'ignored';
        $update_sql = "UPDATE tbl_application SET status = 'ignored' WHERE bpermit_no = '$bpermit_no'";
        $success_message = "Application ignored successfully!";
    }
    
    if (mysqli_query($conn, $update_sql)) {
        echo "<script>alert('$success_message'); window.location.href='../application.php';</script>";
    } else {
        echo "<script>alert('Error updating application: " . mysqli_error($conn) . "');</script>";
    }
}

// Handle Send Message action
if (isset($_POST['btn_send_message'])) {
    $bpermit_no = mysqli_real_escape_string($conn, $_POST['bpermit_no']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    
    $update_sql = "UPDATE tbl_application SET message = '$message' WHERE bpermit_no = '$bpermit_no'";
    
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
  <meta charset="UTF-8">
  <title><?php echo $is_view_mode ? 'View' : 'Create'; ?> Certificate of Occupancy</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      font-size: 11px;
      padding: 20px;
      background-color: #f8f9fa;
    }

    @media print {
      .no-print {
        display: none !important;
      }

      body {
        margin: 0;
        width: 8.5in;
        height: 13in; /* Long bond paper */
        padding: 0.5in;
      }
    }

    .form-title {
      text-align: center;
      font-size: 11px;
      line-height: 1.5;
    }

    .form-title h5 {
      font-size: 13px;
      font-weight: bold;
      margin-top: 10px;
      text-transform: uppercase;
    }

    .form-box {
      background: #fff;
      padding: 20px;
      border: 1px solid #dee2e6;
      border-radius: 5px;
    }

    .section-title {
      font-weight: bold;
      margin-top: 15px;
      margin-bottom: 5px;
    }

    label {
      font-weight: 500;
    }

    .form-check-label {
      font-size: 10.5px;
    }

    .form-check-input{
      border: 1px solid #000;
    }

    .signature-line {
      border-bottom: 1px solid #000;
      height: 25px;
      margin-bottom: 5px;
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
  </style>
</head>
<body>

<form action="" method="post">
<input type="hidden" name="req_folder_path" value="<?php echo htmlspecialchars($req_folder_path); ?>">
<input type="hidden" name="bpermit_no" value="<?php echo htmlspecialchars($bpermit_no); ?>">
<div class="container form-box">
    <span class="form-number">OBO-066-0</span>
  <!-- HEADER -->
  <div class="form-title">
    Republic of the Philippines<br>
    Province of Eastern Samar<br>
    Municipality of ___________<br>
    <input class="form-check-input" type="checkbox" id="req3" name="req3" <?php echo !empty($bpermit_no) && strpos($bpermit_no, 'FULL') !== false ? 'checked' : ''; ?>>
    <label class="form-check-label" for="req3">FULL</label>
       <input class="form-check-input" type="checkbox" id="req4" name="req4" <?php echo !empty($bpermit_no) && strpos($bpermit_no, 'PARTIAL') !== false ? 'checked' : ''; ?>>
    <label class="form-check-label" for="req4">PARTIAL</label>
    <h5 class="mt-3">Unified Application Form for Certificate of Occupancy</h5>
    <small>This also applies for: <input class="form-check-input" type="checkbox" id="req5" name="req5" <?php echo isset($_POST['req5']) ? 'checked' : ''; ?>>
    <label class="form-check-label" for="req5">Fire Safety Inspection Certificate </label></small>
  </div>

  <!-- FORM CONTENT -->
  <div class="row mt-4 mb-2">
    <div class="col-md-3">
      <label>Building Permit No.</label>
      <input type="text" class="form-control form-control-sm" name="bpermit_no" value="<?php echo htmlspecialchars($bpermit_no); ?>" readonly>
    </div>
     <div class="col-md-3">
      <label>Date Issued</label>
      <input type="date" class="form-control form-control-sm" name="bpermitno_issued_date" value="<?php echo $bpermitno_issued_date; ?>">
    </div>
    <div class="col-md-3">
      <label>FSEC No.</label>
      <input type="text" class="form-control form-control-sm" name="fsec_no" value="<?php echo htmlspecialchars($fsec_no); ?>" readonly>
    </div>
    <div class="col-md-3">
      <label>Date Issued</label>
      <input type="date" class="form-control form-control-sm" name="fsecno_issued_date" value="<?php echo $fsecno_issued_date; ?>">
    </div>
  </div>

    <div class="row">
    <div class="col-md-3 offset-md-9">
      <label>Date</label>
      <input type="date" class="form-control form-control-sm" name="application_date" value="<?php echo $application_date; ?>">
    </div>
    </div>

  <div class="row mb-2">
    <div class="col-md-6">
      <label>Name of Applicant/Owner</label>
      <input type="text" class="form-control form-control-sm" name="applicant_name" value="<?php echo htmlspecialchars($applicant_name); ?>" placeholder="Last Name, First Name, Initial">
    </div>
    <div class="col-md-6">
      <label>Address of Applicant/Owner</label>
      <input type="text" class="form-control form-control-sm" name="applicant_address" value="<?php echo htmlspecialchars($applicant_address); ?>">
    </div>
  </div>

  
  <div class="row mb-2">

     <div class="col-md-6">
      <label>Zip Code</label>
      <input type="text" class="form-control form-control-sm" name="zipcode" value="<?php echo htmlspecialchars($zipcode); ?>">
    </div>
  
    <div class="col-md-6">
      <label>Contact No.</label>
      <input type="text" class="form-control form-control-sm" name="contact" value="<?php echo htmlspecialchars($contact); ?>">
    </div>
   
  </div>

  <div class="section-title">Requirements Submitted:</div>
  <div class="form-check">
    <input class="form-check-input" type="checkbox" id="req1" name="req1" <?php echo isset($_POST['req1']) ? 'checked' : ''; ?>>
    <label class="form-check-label" for="req1">3 copies of Certificate of Completion, duly notarized</label>
  </div>
  <div class="form-check">
    <input class="form-check-input" type="checkbox" id="req2" name="req2" <?php echo isset($_POST['req2']) ? 'checked' : ''; ?>>
    <label class="form-check-label" for="req2">Construction Logbook, signed and sealed by the Owner's Architect or Civil Engineer who undertook full-time inspection and supervision</label>
  </div>
    <div class="form-check">
    <input class="form-check-input" type="checkbox" id="req6" name="req6" <?php echo isset($_POST['req6']) ? 'checked' : ''; ?>>
    <label class="form-check-label" for="req6">As-Built Plans, signed and sealed by the Owner's Architect or Civil Engineer who undertook full-time inspection and supervision</label>
  </div>
  <div class="form-check">
    <input class="form-check-input" type="checkbox" id="req3" name="req3" <?php echo isset($_POST['req3']) ? 'checked' : ''; ?>>
    <label class="form-check-label" for="req3">1 Photocopy of valid licenses of all involved professionals</label>
  </div>
  <div class="form-check mb-1">
    <input class="form-check-input" type="checkbox" id="req4" name="req4" <?php echo isset($_POST['req4']) ? 'checked' : ''; ?>>
    <label class="form-check-label" for="req4">Captioned Photographs of Site and Completed Building/Structure and showing front, sides and rear areas,</label>
  </div>

   <div class="form-check mb-2">
    <input class="form-check-input" type="checkbox" id="req7" name="req7" <?php echo isset($_POST['req7']) ? 'checked' : ''; ?>>
    <label class="form-check-label" for="req7">Yellow Card issued by the Electrical Service Provider</label>
  </div>


  <div class="row mb-2">
    <div class="col-md-6">
      <label>Name of Project</label>
      <input type="text" class="form-control form-control-sm" name="project_name" value="<?php echo htmlspecialchars($project_name); ?>">
    </div>
    <div class="col-md-6">
      <label>Location of Project</label>
      <input type="text" class="form-control form-control-sm" name="project_location" value="<?php echo htmlspecialchars($project_location); ?>">
    </div>
  </div>

  <div class="row mb-2">
    <div class="col-md-3">
      <label>Use/Character of Occupancy</label>
      <input type="text" class="form-control form-control-sm" name="char_of_occupancy" value="<?php echo htmlspecialchars($char_of_occupancy); ?>">
    </div>
    <div class="col-md-3">
      <label>No. of Storey/s</label>
      <input type="number" class="form-control form-control-sm" name="no_of_stores" value="<?php echo htmlspecialchars($no_of_stores); ?>">
    </div>

     <div class="col-md-3">
      <label>No. of Units</label>
      <input type="number" class="form-control form-control-sm" name="no_of_units" value="<?php echo htmlspecialchars($no_of_units); ?>">
    </div>
    <div class="col-md-3">
      <label>Total Gross Floor Area (Square Meters)</label>
      <input type="number" class="form-control form-control-sm" name="total_gross_farea" value="<?php echo htmlspecialchars($total_gross_farea); ?>">
    </div>
    <div class="col-md-3">
      <label>Date of Completion</label>
      <input type="date" class="form-control form-control-sm" name="completion_date" value="<?php echo $completion_date; ?>">
    </div>
  </div>

  <!-- Modified Submitted By Section -->
  <div class="row mb-3">
    <div class="col-md-6 text-center">
      <label class="d-block">Submitted by:</label>
      <div class="signature-line"></div>
      <small><b>APPLICANT/OWNER</b> (Signature over Printed Name)</small>
    </div>

  <!-- Community Tax Certification Info -->
  <div class="row mb-3">
    <div class="col-md-4">
      <label>Community Tax Certificate No.</label>
      <input type="text" class="form-control form-control-sm" name="comm_tax_certno" value="<?php echo htmlspecialchars($comm_tax_certno); ?>">
    </div>
    <div class="col-md-4">
      <label>Date Issued</label>
      <input type="date" class="form-control form-control-sm" name="date_issued" value="<?php echo $date_issued; ?>">
    </div>
    <div class="col-md-4">
      <label>Place Issued</label>
      <input type="text" class="form-control form-control-sm" name="place_issued" value="">
    </div>
  </div>

    <div class="col-md-6 text-center">
      <label class="d-block">Attested by:</label>
      <div class="signature-line"></div>
      <small>FULL-TIME INSPECTOR OR SUPERVISOR OF CONSTRUCTION</small>
      
         <div class="signature-line"></div>
        <small>ARCHITECT OR CIVIL ENGINEER (Signed and Sealed Over Printed Name)</small>
         <div class="div" style="display: flex; margin-top: 10px;">
          
        <small>Date Issued: ________________________</small>
       
         </div>
 
    </div>

     
    
     
   
  <div class="row mb-3">

<table class="table table-bordered" 
       style="font-size:8px; border:1px solid #000; width:40%; margin-left:0; text-align:left; table-layout: fixed;">
  <tbody>
    <tr>
      <td style="width:50%;">PRC NO.</td>
      <td style="width:50%;">Validity</td>
    </tr>
    <tr>
      <td>PTR No.</td>
      <td>Date Issued</td>
    </tr>
    <tr>
      <td>Issued at</td>
      <td>TIN</td>
    </tr>
    <!-- Last Row with Colspan -->
    <tr>
      <td style="width:33%;">CTC No.</td>
      <td style="width:33%;" colspan="0">Date Issued </td>
    
    </tr>
  </tbody>
</table>

<label for="">Issued at:_______________</label>

</div>

  <!-- BUTTONS -->
  <div class="d-flex gap-3 no-print mt-3">
    <button onclick="window.print()" class="btn btn-outline-primary btn-sm">🖨️ Print Form</button>
    <button onclick="window.location.href='<?php echo $is_view_mode ? '../application.php' : '../client/transaction.html'; ?>';" class="btn btn-outline-secondary btn-sm">⬅️ Back</button>
    <?php if (!$is_view_mode): ?>
      <button class="btn btn-primary btn-sm" type="submit" name="btn_submit">✅ Submit</button>
    <?php endif; ?>
  </div>

  <!-- APPROVE, IGNORE AND SEND MESSAGE BUTTONS (Always show in view mode) -->
  <?php if ($is_view_mode): ?>
  <div class="action-buttons no-print">
    
  </div>
  <?php endif; ?>

</div>
</form>

<!-- Confirmation Modal for Approve/Ignore -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="confirmModalLabel">Confirm Action</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="post">
        <input type="hidden" name="bpermit_no" value="<?php echo htmlspecialchars($bpermit_no); ?>">
        <div class="modal-body">
          <p id="confirmMessage">Are you sure you want to proceed with this action?</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success" name="btn_approve" id="modal_approve_btn" style="display: none;">Confirm Approve</button>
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
        <input type="hidden" name="bpermit_no" value="<?php echo htmlspecialchars($bpermit_no); ?>">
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
  // Handle confirmation modal actions
  document.addEventListener('DOMContentLoaded', function() {
    const confirmModal = document.getElementById('confirmModal');
    
    confirmModal.addEventListener('show.bs.modal', function (event) {
      const button = event.relatedTarget;
      const action = button.getAttribute('data-action');
      const modalApproveBtn = document.getElementById('modal_approve_btn');
      const modalIgnoreBtn = document.getElementById('modal_ignore_btn');
      const confirmMessage = document.getElementById('confirmMessage');
      
      if (action === 'approve') {
        modalApproveBtn.style.display = 'block';
        modalIgnoreBtn.style.display = 'none';
        confirmModal.querySelector('.modal-title').textContent = 'Confirm Approval';
        confirmMessage.textContent = 'Are you sure you want to approve this application?';
      } else if (action === 'ignore') {
        modalApproveBtn.style.display = 'none';
        modalIgnoreBtn.style.display = 'block';
        confirmModal.querySelector('.modal-title').textContent = 'Confirm Ignore';
        confirmMessage.textContent = 'Are you sure you want to ignore this application?';
      }
    });
  });
</script>

</body>
</html>