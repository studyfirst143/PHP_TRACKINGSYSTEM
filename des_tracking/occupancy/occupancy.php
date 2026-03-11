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
$notification = '';

// Check if user has submitted requirements for occupancy
$has_requirements_submitted = false;
$current_occupancy_folder = '';
$application_data = [];
$latest_application_id = '';

if(isset($_SESSION['client_id'])) {
    $client_id = $_SESSION['client_id'];
    
    // Get the latest application for requirements
    $application_query = "SELECT application_id, application_no, bpermit_no, firstname, lastname, occupancy_requirements, application_date
                         FROM tbl_application 
                         WHERE client_id = '$client_id'
                         ORDER BY application_date DESC 
                         LIMIT 1";
    $application_result = mysqli_query($conn, $application_query);
    
    if ($application_result && mysqli_num_rows($application_result) > 0) {
        $application_data = mysqli_fetch_assoc($application_result);
        $latest_application_id = $application_data['application_id'];
        $current_occupancy_folder = $application_data['occupancy_requirements'];
        $has_requirements_submitted = !empty($current_occupancy_folder);
        
        // GET ACTUAL VALUES FROM DATABASE - FOR VIEWING ONLY
        $bpermit_no = $application_data['bpermit_no'];
    }
}

// FIXED: Get actual FSEC number from database if exists
if(isset($_SESSION['client_id']) && !empty($latest_application_id)) {
    $fsec_query = "SELECT fsec_no FROM tbl_occupancy 
                   WHERE client_id = '$client_id' 
                   ORDER BY application_date DESC 
                   LIMIT 1";
    $fsec_result = mysqli_query($conn, $fsec_query);
    
    if ($fsec_result && mysqli_num_rows($fsec_result) > 0) {
        $fsec_data = mysqli_fetch_assoc($fsec_result);
        $fsec_no = $fsec_data['fsec_no'];
    }
}

// FIXED: Folder Creation using LATEST APPLICATION_DATE and CLIENT_ID as basis for update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_occupancy_folder') {
    
    if(!isset($_SESSION['client_id'])) {
        echo json_encode(['success' => false, 'message' => 'User not logged in.']);
        exit();
    }
    
    $client_id = $_SESSION['client_id'];
    
    // GET LATEST APPLICATION BASED ON CLIENT_ID AND LATEST APPLICATION_DATE
    $application_sql = "SELECT application_id FROM tbl_application 
                       WHERE client_id = '$client_id'
                       ORDER BY application_date DESC 
                       LIMIT 1";
    $application_result = mysqli_query($conn, $application_sql);
    
    if (!$application_result || mysqli_num_rows($application_result) == 0) {
        echo json_encode(['success' => false, 'message' => 'No application found for this client.']);
        exit();
    }
    
    $app_data = mysqli_fetch_assoc($application_result);
    $actual_application_id = $app_data['application_id'];
    
    // Generate folder name using ACTUAL values
    $timestamp = date('Ymd_His');
    $folder_name = 'occupancy_' . $actual_application_id . '_' . $timestamp;
    
    // Setup paths - FIXED PATH
    $base_dir = $_SERVER['DOCUMENT_ROOT'] . "/des_ts/des_tracking/client/occupancy_requirements/";
    $target_dir = $base_dir . $folder_name . "/";
    
    // Create base directory if not exists
    if (!is_dir($base_dir)) {
        if (!mkdir($base_dir, 0755, true)) {
            echo json_encode(['success' => false, 'message' => 'Cannot create base directory.']);
            exit();
        }
    }
    
    // Create folder
    if (mkdir($target_dir, 0755, true)) {
        // CRITICAL FIX: UPDATE DATABASE USING LATEST APPLICATION_DATE AND CLIENT_ID
        $update_sql = "UPDATE tbl_application 
                      SET occupancy_requirements = '$folder_name' 
                      WHERE client_id = '$client_id' 
                      AND application_date = (SELECT MAX(application_date) FROM tbl_application WHERE client_id = '$client_id')";
        
        if (mysqli_query($conn, $update_sql)) {
            // Verify the update was successful USING CLIENT_ID AND LATEST APPLICATION_DATE
            $verify_sql = "SELECT occupancy_requirements, application_date 
                          FROM tbl_application 
                          WHERE client_id = '$client_id' 
                          ORDER BY application_date DESC 
                          LIMIT 1";
            $verify_result = mysqli_query($conn, $verify_sql);
            
            if ($verify_result && mysqli_num_rows($verify_result) > 0) {
                $verified_data = mysqli_fetch_assoc($verify_result);
                $verified_folder = $verified_data['occupancy_requirements'];
                
                if ($verified_folder === $folder_name) {
                    // Database update verified successfully
                    echo json_encode([
                        'success' => true, 
                        'message' => 'Occupancy folder created and database updated successfully!',
                        'folder_name' => $folder_name,
                        'application_id' => $actual_application_id,
                        'client_id' => $client_id,
                        'database_updated' => true
                    ]);
                } else {
                    echo json_encode([
                        'success' => false, 
                        'message' => 'Folder created but database verification failed.'
                    ]);
                }
            } else {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Folder created but cannot verify database update.'
                ]);
            }
        } else {
            echo json_encode([
                'success' => false, 
                'message' => 'Folder created but database update failed: ' . mysqli_error($conn)
            ]);
            
            // Clean up: remove the created folder since database update failed
            rmdir($target_dir);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Cannot create folder. Please check permissions.']);
    }
    exit();
}

// FIXED: Image Upload using CLIENT_ID to get latest application
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_occupancy_images') {
    
    if(!isset($_SESSION['client_id'])) {
        echo json_encode(['success' => false, 'message' => 'User not logged in.']);
        exit();
    }
    
    $client_id = $_SESSION['client_id'];
    
    // GET LATEST APPLICATION BASED ON CLIENT_ID AND LATEST APPLICATION_DATE
    $application_sql = "SELECT application_id, occupancy_requirements, bpermit_no 
                       FROM tbl_application 
                       WHERE client_id = '$client_id'
                       ORDER BY application_date DESC 
                       LIMIT 1";
    $application_result = mysqli_query($conn, $application_sql);
    
    if (!$application_result || mysqli_num_rows($application_result) == 0) {
        echo json_encode(['success' => false, 'message' => 'No application found for this client.']);
        exit();
    }
    
    $app_data = mysqli_fetch_assoc($application_result);
    $application_id = $app_data['application_id'];
    $folder_name = $app_data['occupancy_requirements'];
    $actual_bpermit_no = $app_data['bpermit_no'];
    
    if (empty($folder_name)) {
        echo json_encode([
            'success' => false, 
            'message' => 'No occupancy folder found in database. Please create folder first.'
        ]);
        exit();
    }
    
    // Setup paths - FIXED PATH
    $base_dir = $_SERVER['DOCUMENT_ROOT'] . "/des_ts/des_tracking/client/occupancy_requirements/";
    $target_dir = $base_dir . $folder_name . "/";
    
    // Check if folder exists in file system
    if (!is_dir($target_dir)) {
        echo json_encode([
            'success' => false, 
            'message' => 'Occupancy folder does not exist in file system. Folder: ' . $folder_name
        ]);
        exit();
    }
    
    // UPLOAD IMAGES
    $uploaded_images = [];
    $error_messages = [];
    
    if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        $images = $_FILES['images'];
        
        foreach ($images['name'] as $key => $name) {
            if ($images['error'][$key] === UPLOAD_ERR_OK) {
                $temp_name = $images['tmp_name'][$key];
                $clean_name = basename($name);
                $target_file = $target_dir . $clean_name;
                
                // Check if file is an image
                $image_info = getimagesize($temp_name);
                if ($image_info === false) {
                    $error_messages[] = "File '" . htmlspecialchars($name) . "' is not a valid image.";
                    continue;
                }
                
                // Check file size (10MB max)
                if ($images['size'][$key] > 10485760) {
                    $error_messages[] = "Image '" . htmlspecialchars($name) . "' is too large! Maximum size is 10MB.";
                    continue;
                }
                
                // Check if file already exists and rename if necessary
                $counter = 1;
                $original_name = pathinfo($clean_name, PATHINFO_FILENAME);
                $extension = pathinfo($clean_name, PATHINFO_EXTENSION);
                
                while (file_exists($target_file)) {
                    $clean_name = $original_name . '_' . $counter . '.' . $extension;
                    $target_file = $target_dir . $clean_name;
                    $counter++;
                }
                
                // Upload image
                if (move_uploaded_file($temp_name, $target_file)) {
                    $uploaded_images[] = $clean_name;
                } else {
                    $error_messages[] = "Failed to upload image: " . htmlspecialchars($name);
                }
            }
        }
    }
    
    // Return JSON response
    if (!empty($uploaded_images)) {
        echo json_encode([
            'success' => true,
            'message' => 'Occupancy images uploaded successfully!',
            'uploaded_images' => $uploaded_images,
            'folder_name' => $folder_name,
            'application_id' => $application_id,
            'client_id' => $client_id,
            'image_count' => count($uploaded_images)
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'No images were uploaded.',
            'error_messages' => $error_messages
        ]);
    }
    exit();
}

// Handle AJAX request for occupancy requirements files
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'get_occupancy_requirements_files') {
    
    if(!isset($_SESSION['client_id'])) {
        echo json_encode(['success' => false, 'message' => 'User not logged in.']);
        exit();
    }
    
    $client_id = $_SESSION['client_id'];
    
    // GET LATEST APPLICATION BASED ON CLIENT_ID AND LATEST APPLICATION_DATE
    $application_sql = "SELECT application_id, occupancy_requirements 
                       FROM tbl_application 
                       WHERE client_id = '$client_id'
                       ORDER BY application_date DESC 
                       LIMIT 1";
    $application_result = mysqli_query($conn, $application_sql);
    
    if (!$application_result || mysqli_num_rows($application_result) == 0) {
        echo json_encode(['success' => false, 'message' => 'No application found for this client.']);
        exit();
    }
    
    $app_data = mysqli_fetch_assoc($application_result);
    $application_id = $app_data['application_id'];
    $folder_name = $app_data['occupancy_requirements'];
    
    if (empty($folder_name)) {
        echo json_encode(['success' => false, 'message' => 'No folder specified']);
        exit();
    }
    
    // Setup path to occupancy requirements folder - FIXED PATH
    $base_path = $_SERVER['DOCUMENT_ROOT'] . '/des_ts/des_tracking/client/occupancy_requirements/';
    $folder_path = $base_path . $folder_name . '/';
    
    // Check if folder exists
    if (!is_dir($folder_path)) {
        echo json_encode(['success' => false, 'message' => 'Occupancy requirements folder not found']);
        exit();
    }
    
    // Scan folder for files
    $files = [];
    $scanned_files = scandir($folder_path);
    
    foreach ($scanned_files as $file) {
        if ($file !== '.' && $file !== '..') {
            $file_path = $folder_path . $file;
            
            if (is_file($file_path)) {
                $file_extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                $file_type = 'other';
                
                // Determine file type
                if (in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp','jfif'])) {
                    $file_type = 'image';
                } elseif (in_array($file_extension, ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'])) {
                    $file_type = 'document';
                }
                
                $files[] = [
                    'name' => $file,
                    'size' => filesize($file_path),
                    'modified' => date('Y-m-d H:i:s', filemtime($file_path)),
                    'folder' => $folder_name,
                    'extension' => $file_extension,
                    'type' => $file_type,
                    'url' => '../client/occupancy_requirements/' . $folder_name . '/' . $file,
                    'php_view_url' => 'occupancy.php?action=view_occupancy_image&image_path=client/occupancy_requirements/' . $folder_name . '/' . $file
                ];
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'files' => $files,
        'folder_path' => $folder_path,
        'application_id' => $application_id,
        'client_id' => $client_id,
        'total_files' => count($files)
    ]);
    exit();
}

// Handle direct occupancy image viewing via GET
if (isset($_GET['action']) && $_GET['action'] === 'view_occupancy_image' && isset($_GET['image_path'])) {
    $image_path = $_GET['image_path'];
    $full_path = $_SERVER['DOCUMENT_ROOT'] . '/des_ts/des_tracking/' . $image_path;
    
    if (file_exists($full_path)) {
        $image_info = getimagesize($full_path);
        if ($image_info !== false) {
            header('Content-Type: ' . $image_info['mime']);
            header('Content-Length: ' . filesize($full_path));
            readfile($full_path);
            exit();
        }
    }
    
    // Return error image if file not found
    header('Content-Type: image/svg+xml');
    echo '<svg width="400" height="300" xmlns="http://www.w3.org/2000/svg">
        <rect width="400" height="300" fill="#ddd"/>
        <text x="200" y="150" text-anchor="middle" font-size="18" fill="#666">Image not found</text>
    </svg>';
    exit();
}

// Handle occupancy form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if(isset($_POST['btn_submit'])){
        
        // Check if requirements are submitted
        if (!$has_requirements_submitted) {
            echo "<script>alert('Please submit occupancy requirements first before submitting the form.');</script>";
        } else {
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
            
            // Insert into tbl_occupancy
            $sql = "INSERT INTO tbl_occupancy 
                (client_id, bpermit_no, bpermitno_issued_date, fsec_no, fsecno_issued_date, 
                 application_date, applicant_name, applicant_address, zipcode, contact) 
                VALUES 
                ('$client_id', '$bpermit_no', '$bpermitno_issued_date', '$fsec_no', '$fsecno_issued_date',
                 '$application_date', '$applicant_name', '$applicant_address', '$zipcode', '$contact'
                 )";

            // Get the latest application_id for this client to update
            $get_latest_application = "SELECT application_id FROM tbl_application 
                                      WHERE client_id = '$client_id' 
                                      ORDER BY application_date DESC, application_id DESC 
                                      LIMIT 1";
            $result_latest = mysqli_query($conn, $get_latest_application);
            
            if ($result_latest && mysqli_num_rows($result_latest) > 0) {
                $row_latest = mysqli_fetch_assoc($result_latest);
                $latest_application_id = $row_latest['application_id'];
                
                // Update the specific application record
                $sqls = "UPDATE tbl_application SET 
                        project_status = 'project clear', 
                        application_status = 'done', 
                        unified_status = 'done' 
                        WHERE application_id = '$latest_application_id'";
                
                if (mysqli_query($conn, $sql) && mysqli_query($conn, $sqls)) {
                    echo "<script>alert('Certificate of Occupancy submitted successfully! Project status updated.'); window.location.href ='../client/transaction.php';</script>";
                    exit();
                } else {
                    echo "<script>alert('Error: " . mysqli_error($conn) . "');</script>";
                }
            } else {
                echo "<script>alert('Error: No application found for this client.');</script>";
            }
        }
    }
}

// FIXED: Get ACTUAL dates from database or use current date
if (empty($bpermitno_issued_date)) $bpermitno_issued_date = date('Y-m-d');
if (empty($fsecno_issued_date)) $fsecno_issued_date = date('Y-m-d');
if (empty($application_date)) $application_date = date('Y-m-d');

// Get client information for auto-fill
if(isset($_SESSION['client_id'])) {
    $client_id = $_SESSION['client_id'];
    $client_sql = "SELECT firstname, lastname, address, contact FROM user_accounts WHERE client_id = '$client_id'";
    $client_result = mysqli_query($conn, $client_sql);
    if($client_result && mysqli_num_rows($client_result) > 0) {
        $client_data = mysqli_fetch_assoc($client_result);
        if(empty($applicant_name)) {
            $applicant_name = $client_data['firstname'] . ' ' . $client_data['lastname'];
        }
        if(empty($applicant_address)) {
            $applicant_address = $client_data['address'];
        }
        if(empty($contact)) {
            $contact = $client_data['contact'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Unified Application Form for Certificate of Occupancy</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
  <style>
    body {
      font-size: 11px;
      padding: 20px;
      background-color: #f8f9fa;
    }

    .form-box {
      background: #fff;
      padding: 20px;
      border: 1px solid #dee2e6;
      border-radius: 5px;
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

    .form-number {
      position: absolute;
      top: 20px;
      right: 20px;
      font-size: 10px;
      color: #666;
    }

    .selected-images-container {
      max-height: 200px;
      overflow-y: auto;
      border: 1px solid #dee2e6;
      border-radius: 5px;
      padding: 10px;
      background-color: #f8f9fa;
      margin-top: 15px;
    }

    .selected-images-row {
      display: flex;
      flex-wrap: nowrap;
      gap: 8px;
      overflow-x: auto;
      padding: 5px 0;
    }

    .selected-image-item {
      position: relative;
      border: 1px solid #dee2e6;
      border-radius: 5px;
      overflow: hidden;
      height: 80px;
      width: 80px;
      flex-shrink: 0;
    }

    .selected-image-item img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .remove-image-btn {
      position: absolute;
      top: 3px;
      right: 3px;
      background: rgba(255, 255, 255, 0.9);
      border: none;
      border-radius: 50%;
      width: 20px;
      height: 20px;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      font-size: 12px;
      color: #dc3545;
    }

    .image-upload-area {
      border: 2px dashed #007bff;
      border-radius: 10px;
      padding: 20px;
      text-align: center;
      background-color: #f8f9fa;
      cursor: pointer;
      transition: all 0.3s ease;
      margin-top: 15px;
    }

    .image-upload-area:hover {
      background-color: #e9ecef;
      border-color: #0056b3;
    }

    .upload-status {
      padding: 10px;
      border-radius: 5px;
      margin-top: 10px;
    }

    .upload-status.success {
      background-color: #d4edda;
      border: 1px solid #c3e6cb;
      color: #155724;
    }

    .upload-status.error {
      background-color: #f8d7da;
      border: 1px solid #f5c6cb;
      color: #721c24;
    }

    .requirements-container-compact {
      max-height: 300px;
      overflow-y: auto;
      padding: 10px;
      border: 1px solid #e3e6f0;
      border-radius: 5px;
      background: #f8f9fc;
    }

    .no-files {
      text-align: center;
      color: #6c757d;
      font-style: italic;
      padding: 20px;
    }

    .form-submit-btn:disabled {
      opacity: 0.6;
      cursor: not-allowed;
    }

    .folder-created {
      background-color: #d4edda;
      border: 1px solid #c3e6cb;
      border-radius: 5px;
      padding: 10px;
      margin-top: 10px;
    }

    .application-option {
      border: 1px solid #dee2e6;
      border-radius: 5px;
      padding: 10px;
      margin-bottom: 10px;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .application-option:hover {
      background-color: #f8f9fa;
      border-color: #007bff;
    }

    .application-option.selected {
      background-color: #e3f2fd;
      border-color: #007bff;
    }

    .selected-count {
      background-color: #007bff;
      color: white;
      border-radius: 50%;
      width: 24px;
      height: 24px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 12px;
      margin-left: 8px;
    }
  </style>
</head>
<body>

<form action="" method="post">
<div class="container form-box">
    <span class="form-number">OBO-066-0</span>
  
  <!-- HEADER -->
  <div class="form-title">
    Republic of the Philippines<br>
    Province of Eastern Samar<br>
    Municipality of ___________<br>
    <input class="form-check-input" type="checkbox" id="req3">
    <label class="form-check-label" for="req3">FULL</label>
    <input class="form-check-input" type="checkbox" id="req4">
    <label class="form-check-label" for="req4">PARTIAL</label>
    <h5 class="mt-3">Unified Application Form for Certificate of Occupancy</h5>
    <small>This also applies for: <input class="form-check-input" type="checkbox" id="req5">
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
      <input type="date" class="form-control form-control-sm" name="bpermitno_issued_date" value="<?php echo $bpermitno_issued_date; ?>" required>
    </div>
    <div class="col-md-3">
      <label>FSEC No.</label>
      <input type="text" class="form-control form-control-sm" name="fsec_no" value="<?php echo htmlspecialchars($fsec_no); ?>">
    </div>
    <div class="col-md-3">
      <label>Date Issued</label>
      <input type="date" class="form-control form-control-sm" name="fsecno_issued_date" value="<?php echo $fsecno_issued_date; ?>" required>
    </div>
  </div>

  <div class="row">
    <div class="col-md-3 offset-md-9">
      <label>Application Date</label>
      <input type="date" class="form-control form-control-sm" name="application_date" value="<?php echo $application_date; ?>" required>
    </div>
  </div>

  <div class="row mb-2">
    <div class="col-md-6">
      <label>Name of Applicant/Owner</label>
      <input type="text" class="form-control form-control-sm" name="applicant_name" value="<?php echo htmlspecialchars($applicant_name); ?>" placeholder="Last Name, First Name, Initial" required>
    </div>
    <div class="col-md-6">
      <label>Address</label>
      <input type="text" class="form-control form-control-sm" name="applicant_address" value="<?php echo htmlspecialchars($applicant_address); ?>" required>
    </div>
  </div>

  <div class="row mb-2">
    <div class="col-md-3">
      <label>Zip Code</label>
      <input type="text" class="form-control form-control-sm" name="zipcode" value="<?php echo htmlspecialchars($zipcode); ?>">
    </div>
    <div class="col-md-3">
      <label>Contact No.</label>
      <input type="text" class="form-control form-control-sm" name="contact" value="<?php echo htmlspecialchars($contact); ?>" required>
    </div>
  </div>

  <!-- Requirements Submission Section -->
  <div class="card mt-4">
    <div class="card-header">
      <h6 class="mb-0">Occupancy Requirements Submission</h6>
    </div>
    <div class="card-body">
      <?php if (!empty($application_data)): ?>
        <div class="alert alert-info">
          <p><strong>Client ID:</strong> <?php echo htmlspecialchars($_SESSION['client_id']); ?></p>
          <p><strong>Latest Application ID:</strong> <?php echo htmlspecialchars($application_data['application_id']); ?></p>
          <p><strong>Building Permit:</strong> <?php echo htmlspecialchars($application_data['bpermit_no']); ?></p>
          <p><strong>Client:</strong> <?php echo htmlspecialchars($application_data['firstname'] . ' ' . $application_data['lastname']); ?></p>
          <p><strong>Current Folder Status:</strong> 
            <?php echo $has_requirements_submitted ? 
                  '<span class="badge bg-success">Folder: ' . htmlspecialchars($current_occupancy_folder) . '</span>' : 
                  '<span class="badge bg-warning">No folder created</span>'; ?>
          </p>
        </div>
        
        <?php if ($has_requirements_submitted): ?>
          <div class="alert alert-success">
            <i class="bi bi-check-circle"></i> Occupancy requirements already submitted!
            <button type="button" class="btn btn-info btn-sm ms-3" data-bs-toggle="modal" data-bs-target="#viewOccupancyRequirementsModal">
              View Requirements
            </button>
            <button type="button" class="btn btn-primary btn-sm ms-2" id="openRequirementsModalBtn" data-bs-toggle="modal" data-bs-target="#occupancyRequirementsModal">
              <i class="fas fa-plus"></i> Add More Requirements
            </button>
          </div>
        <?php else: ?>
          <button type="button" class="btn btn-primary" id="openRequirementsModalBtn" data-bs-toggle="modal" data-bs-target="#occupancyRequirementsModal">
            Submit Occupancy Requirements
          </button>
        <?php endif; ?>
      <?php else: ?>
        <div class="alert alert-warning">
          No application found. Please complete your application first.
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Important Notice -->
  <div class="alert alert-info mt-3" role="alert">
    <small><strong>Note:</strong> Submitting this form will mark your latest application as completed and update the project status to "Project Clear".</small>
  </div>

  <!-- BUTTONS -->
  <div class="d-flex gap-3 no-print mt-3">
    <button onclick="window.print()" class="btn btn-outline-primary btn-sm">🖨️ Print Form</button>
    <button type="button" onclick="window.location.href='../client/transaction.php';" class="btn btn-outline-secondary btn-sm">⬅️ Back</button>
    <button class="btn btn-primary btn-sm form-submit-btn" type="submit" name="btn_submit" id="submitFormBtn" <?php echo !$has_requirements_submitted ? 'disabled' : ''; ?>>
      ✅ Submit Certificate of Occupancy
    </button>
  </div>

</div>
</form>

<!-- Occupancy Requirements Modal -->
<div class="modal fade" id="occupancyRequirementsModal" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Submit Occupancy Requirements</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <!-- Step 1: Client Information -->
        <div id="clientInfoSection">
          <div class="alert alert-info">
            <h6>Submit Occupancy Requirements</h6>
            <p>Based on your latest application. Click "Create Folder Now" to create a folder for your requirements.</p>
          </div>
          
          <div class="alert alert-primary">
            <p><strong>Client ID:</strong> <?php echo htmlspecialchars($_SESSION['client_id']); ?></p>
            <?php if (!empty($application_data)): ?>
              <p><strong>Latest Application ID:</strong> <?php echo htmlspecialchars($application_data['application_id']); ?></p>
              <p><strong>Building Permit:</strong> <?php echo htmlspecialchars($application_data['bpermit_no']); ?></p>
              <p><strong>Client Name:</strong> <?php echo htmlspecialchars($application_data['firstname'] . ' ' . $application_data['lastname']); ?></p>
            <?php endif; ?>
          </div>
          
          <?php if (!$has_requirements_submitted): ?>
          <div class="mb-3">
            <button type="button" id="createFolderBtn" class="btn btn-success w-100">
              Create Folder Now
            </button>
          </div>
          <?php endif; ?>
          
          <div id="folderCreatedStatus" class="folder-created mt-3" style="display: none;">
             <div class="section-title">Requirements Submitted:</div>
  <div class="form-check">
    <input class="form-check-input" type="checkbox" id="req1" name="req1" <?php echo isset($_POST['req1']) ? 'checked' : ''; ?>>
    <label class="form-check-label" for="req1">3 copies of Certificate of Completion, duly notarized</label>
  </div>
            <div class="section-title">Requirements Submitted:</div>
  <div class="form-check">
   
    <label class="form-check-label" for="req1">3 copies of Certificate of Completion, duly notarized</label>
  </div>
  <div class="form-check">
   
    <label class="form-check-label" for="req2">Construction Logbook, signed and sealed by the Owner's Architect or Civil Engineer who undertook full-time inspection and supervision</label>
  </div>
    <div class="form-check">
   
    <label class="form-check-label" for="req6">As-Built Plans, signed and sealed by the Owner's Architect or Civil Engineer who undertook full-time inspection and supervision</label>
  </div>
  <div class="form-check">
    
    <label class="form-check-label" for="req3">1 Photocopy of valid licenses of all involved professionals</label>
  </div>
  <div class="form-check mb-1">
   
    <label class="form-check-label" for="req4">Captioned Photographs of Site and Completed Building/Structure and showing front, sides and rear areas,</label>
  </div>

   <div class="form-check mb-2">
    
    <label class="form-check-label" for="req7">Yellow Card issued by the Electrical Service Provider</label>
  </div>
          </div>
          
          <div id="folderStatus" class="mt-2"></div>
          
          <button type="button" id="nextToUploadBtn" class="btn btn-primary mt-3" style="display: <?php echo $has_requirements_submitted ? 'block' : 'none'; ?>;">Next → Upload Images</button>
        </div>

        <!-- Step 2: Image Upload Section -->
        <div id="uploadSection" style="display: <?php echo $has_requirements_submitted ? 'block' : 'none'; ?>;">
          <div class="alert alert-success">
            <h6>Upload Requirements</h6>
            <p>Folder is ready! Now select your requirement images to upload.</p>
          </div>
          
          <div class="alert alert-info">
           <div class="section-title">Requirements Submitted:</div>
  <div class="form-check">
   
    <label class="form-check-label" for="req1">3 copies of Certificate of Completion, duly notarized</label>
  </div>
  <div class="form-check">
   
    <label class="form-check-label" for="req2">Construction Logbook, signed and sealed by the Owner's Architect or Civil Engineer who undertook full-time inspection and supervision</label>
  </div>
    <div class="form-check">
   
    <label class="form-check-label" for="req6">As-Built Plans, signed and sealed by the Owner's Architect or Civil Engineer who undertook full-time inspection and supervision</label>
  </div>
  <div class="form-check">
    
    <label class="form-check-label" for="req3">1 Photocopy of valid licenses of all involved professionals</label>
  </div>
  <div class="form-check mb-1">
   
    <label class="form-check-label" for="req4">Captioned Photographs of Site and Completed Building/Structure and showing front, sides and rear areas,</label>
  </div>

   <div class="form-check mb-2">
    
    <label class="form-check-label" for="req7">Yellow Card issued by the Electrical Service Provider</label>
  </div>
          </div>

          <!-- Image Upload Area -->
          <div class="image-upload-area" onclick="document.getElementById('submitImagesInput').click()">
            <i class="fas fa-cloud-upload-alt"></i>
            <h5>Click to Select Images <span id="selectedCountBadge" class="selected-count" style="display: none;">0</span></h5>
            <p class="text-muted">Select multiple scanned photos of requirements (JPG, PNG, GIF, WebP, BMP, JFIF)</p>
            <p class="text-muted">Maximum file size: 10MB per image</p>
            <p class="text-info"><small><i class="fas fa-info-circle"></i> You can select multiple files in multiple selections</small></p>
          </div>
          
          <input type="file" id="submitImagesInput" multiple accept="image/*" style="display: none;">
          
          <!-- Selected Images Preview -->
          <div id="selectedImagesContainer" class="selected-images-container" style="display: none;">
            <h6>Selected Images: <span id="selectedCount" class="badge bg-primary">0</span></h6>
            <div id="selectedImagesRow" class="selected-images-row"></div>
            <div class="mt-2">
              <button type="button" class="btn btn-outline-danger btn-sm" onclick="clearAllSelectedImages()">
                <i class="fas fa-trash"></i> Clear All
              </button>
            </div>
          </div>
          
          <!-- Upload Status -->
          <div id="uploadStatus" class="upload-status mt-3" style="display: none;"></div>
          
          <div class="d-flex gap-2 mt-3">
            <button type="button" id="backToFolderBtn" class="btn btn-secondary">← Back</button>
            <button type="button" id="uploadImagesBtn" class="btn btn-success flex-grow-1" disabled>
              <i class="fas fa-upload"></i> Upload Selected Images (<span id="uploadCount">0</span>)
            </button>
          </div>
          
          <!-- Uploaded Files Preview -->
          <div id="uploadedFilesSection" class="mt-4">
            <h6>Uploaded Files:</h6>
            <div id="uploadedFilesList" class="requirements-container-compact">
              <!-- Uploaded files will be displayed here -->
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="button" id="completeRequirementsBtn" class="btn btn-primary" style="display: <?php echo $has_requirements_submitted ? 'block' : 'none'; ?>;">
          Complete Requirements Submission
        </button>
      </div>
    </div>
  </div>
</div>

<!-- View Occupancy Requirements Modal -->
<div class="modal fade" id="viewOccupancyRequirementsModal" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">View Occupancy Requirements</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-info">
          <p><strong>Client ID:</strong> <?php echo htmlspecialchars($_SESSION['client_id']); ?></p>
          <p><strong>Application ID:</strong> <?php echo htmlspecialchars($application_data['application_id']); ?></p>
          <p><strong>Building Permit:</strong> <?php echo htmlspecialchars($application_data['bpermit_no']); ?></p>
          <p><strong>Folder:</strong> <?php echo htmlspecialchars($current_occupancy_folder); ?></p>
        </div>
        
        <div id="requirementsFilesList" class="requirements-container-compact">
          <div class="text-center">
            <div class="spinner-border" role="status">
              <span class="visually-hidden">Loading requirements...</span>
            </div>
            <p>Loading requirements files...</p>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#occupancyRequirementsModal">
          <i class="fas fa-plus"></i> Add More Requirements
        </button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Global variables
let selectedFiles = [];
let currentFolderName = '<?php echo $current_occupancy_folder; ?>';

// DOM Content Loaded
document.addEventListener('DOMContentLoaded', function() {
  // Check if requirements are already submitted
  const hasRequirementsSubmitted = <?php echo $has_requirements_submitted ? 'true' : 'false'; ?>;
  
  if (hasRequirementsSubmitted) {
    document.getElementById('submitFormBtn').disabled = false;
    
    // If folder already exists, show upload section directly
    if (currentFolderName) {
      document.getElementById('clientInfoSection').style.display = 'none';
      document.getElementById('uploadSection').style.display = 'block';
      document.getElementById('completeRequirementsBtn').style.display = 'block';
      loadUploadedFiles();
    }
  }

  // Modal Elements
  const openRequirementsModalBtn = document.getElementById('openRequirementsModalBtn');
  const createFolderBtn = document.getElementById('createFolderBtn');
  const nextToUploadBtn = document.getElementById('nextToUploadBtn');
  const backToFolderBtn = document.getElementById('backToFolderBtn');
  const uploadImagesBtn = document.getElementById('uploadImagesBtn');
  const completeRequirementsBtn = document.getElementById('completeRequirementsBtn');
  const submitImagesInput = document.getElementById('submitImagesInput');
  
  // Event Listeners
  if (openRequirementsModalBtn) {
    openRequirementsModalBtn.addEventListener('click', openRequirementsModal);
  }
  
  if (createFolderBtn) {
    createFolderBtn.addEventListener('click', createOccupancyFolder);
  }
  
  if (nextToUploadBtn) {
    nextToUploadBtn.addEventListener('click', showUploadSection);
  }
  
  if (backToFolderBtn) {
    backToFolderBtn.addEventListener('click', showFolderSection);
  }
  
  if (uploadImagesBtn) {
    uploadImagesBtn.addEventListener('click', uploadOccupancyImages);
  }
  
  if (completeRequirementsBtn) {
    completeRequirementsBtn.addEventListener('click', completeRequirementsSubmission);
  }
  
  if (submitImagesInput) {
    submitImagesInput.addEventListener('change', handleImageSelection);
  }
  
  // View Requirements Modal
  const viewRequirementsModal = document.getElementById('viewOccupancyRequirementsModal');
  if (viewRequirementsModal) {
    viewRequirementsModal.addEventListener('show.bs.modal', loadOccupancyRequirementsFiles);
  }
});

// Open Requirements Modal
function openRequirementsModal() {
  const modal = new bootstrap.Modal(document.getElementById('occupancyRequirementsModal'));
  modal.show();
  
  // If folder already exists, load uploaded files
  if (currentFolderName) {
    loadUploadedFiles();
  }
}

// Create Occupancy Folder
function createOccupancyFolder() {
  const createFolderBtn = document.getElementById('createFolderBtn');
  const folderStatus = document.getElementById('folderStatus');
  
  createFolderBtn.disabled = true;
  createFolderBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> Creating Folder...';
  folderStatus.innerHTML = '';
  
  fetch('', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: 'action=create_occupancy_folder'
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      // Update UI with created folder info
      document.getElementById('createdClientId').textContent = data.client_id;
      document.getElementById('createdAppId').textContent = data.application_id;
      document.getElementById('createdBpermitNo').textContent = data.bpermit_no || 'Not Available';
      document.getElementById('createdFolderName').textContent = data.folder_name;
      
      // Store folder name globally
      currentFolderName = data.folder_name;
      
      // Update upload section info
      document.getElementById('uploadClientId').textContent = data.client_id;
      document.getElementById('uploadAppId').textContent = data.application_id;
      document.getElementById('uploadBpermitNo').textContent = data.bpermit_no || 'Not Available';
      document.getElementById('uploadFolderName').textContent = data.folder_name;
      
      // Show success message
      document.getElementById('folderCreatedStatus').style.display = 'block';
      document.getElementById('nextToUploadBtn').style.display = 'block';
      createFolderBtn.style.display = 'none';
      
      folderStatus.innerHTML = '<div class="alert alert-success mt-2">Folder created successfully!</div>';
    } else {
      folderStatus.innerHTML = `<div class="alert alert-danger mt-2">${data.message}</div>`;
      createFolderBtn.disabled = false;
      createFolderBtn.innerHTML = 'Create Folder Now';
    }
  })
  .catch(error => {
    console.error('Error:', error);
    folderStatus.innerHTML = '<div class="alert alert-danger mt-2">Network error occurred. Please try again.</div>';
    createFolderBtn.disabled = false;
    createFolderBtn.innerHTML = 'Create Folder Now';
  });
}

// Show Upload Section
function showUploadSection() {
  document.getElementById('clientInfoSection').style.display = 'none';
  document.getElementById('uploadSection').style.display = 'block';
  document.getElementById('completeRequirementsBtn').style.display = 'block';
  
  // Load existing files if any
  loadUploadedFiles();
}

// Show Folder Section
function showFolderSection() {
  document.getElementById('uploadSection').style.display = 'none';
  document.getElementById('clientInfoSection').style.display = 'block';
  document.getElementById('completeRequirementsBtn').style.display = 'none';
}

// Handle Image Selection - UPDATED: Accumulate files instead of replacing
function handleImageSelection(event) {
  const files = event.target.files;
  const container = document.getElementById('selectedImagesContainer');
  const row = document.getElementById('selectedImagesRow');
  const uploadBtn = document.getElementById('uploadImagesBtn');
  
  // DON'T Clear previous selection - Accumulate instead
  if (files.length > 0) {
    let newFilesAdded = 0;
    
    for (let i = 0; i < files.length; i++) {
      const file = files[i];
      
      // Validate file type
      if (!file.type.startsWith('image/')) {
        alert(`File "${file.name}" is not an image. Please select image files only.`);
        continue;
      }
      
      // Validate file size (10MB)
      if (file.size > 10485760) {
        alert(`File "${file.name}" is too large. Maximum size is 10MB.`);
        continue;
      }
      
      // Check if file already exists in selectedFiles
      const isDuplicate = selectedFiles.some(selectedFile => 
        selectedFile.name === file.name && selectedFile.size === file.size
      );
      
      if (!isDuplicate) {
        selectedFiles.push(file);
        newFilesAdded++;
        
        // Create preview
        const reader = new FileReader();
        reader.onload = function(e) {
          const imageItem = document.createElement('div');
          imageItem.className = 'selected-image-item';
          imageItem.innerHTML = `
            <img src="${e.target.result}" alt="${file.name}">
            <button type="button" class="remove-image-btn" onclick="removeSelectedImage(${selectedFiles.length - 1})">
              <i class="fas fa-times"></i>
            </button>
          `;
          row.appendChild(imageItem);
        };
        reader.readAsDataURL(file);
      }
    }
    
    if (newFilesAdded > 0) {
      container.style.display = 'block';
      updateSelectedCount();
      uploadBtn.disabled = false;
      
      // Show success message for new files
      if (newFilesAdded < files.length) {
        const duplicates = files.length - newFilesAdded;
        showTempMessage(`${newFilesAdded} new file(s) added. ${duplicates} duplicate(s) skipped.`, 'info');
      } else {
        showTempMessage(`${newFilesAdded} new file(s) added to selection.`, 'success');
      }
    }
    
    // Clear the input to allow selecting the same files again
    event.target.value = '';
  }
  
  // Update upload button state
  uploadBtn.disabled = selectedFiles.length === 0;
}

// Remove Selected Image
function removeSelectedImage(index) {
  if (index >= 0 && index < selectedFiles.length) {
    selectedFiles.splice(index, 1);
    refreshSelectedImagesPreview();
  }
}

// Clear All Selected Images
function clearAllSelectedImages() {
  if (selectedFiles.length > 0) {
    if (confirm(`Are you sure you want to remove all ${selectedFiles.length} selected files?`)) {
      selectedFiles = [];
      refreshSelectedImagesPreview();
      showTempMessage('All files removed from selection.', 'info');
    }
  }
}

// Refresh the selected images preview
function refreshSelectedImagesPreview() {
  const container = document.getElementById('selectedImagesContainer');
  const row = document.getElementById('selectedImagesRow');
  const uploadBtn = document.getElementById('uploadImagesBtn');
  
  // Clear current preview
  row.innerHTML = '';
  
  // Recreate preview for all selected files
  selectedFiles.forEach((file, index) => {
    const reader = new FileReader();
    reader.onload = function(e) {
      const imageItem = document.createElement('div');
      imageItem.className = 'selected-image-item';
      imageItem.innerHTML = `
        <img src="${e.target.result}" alt="${file.name}">
        <button type="button" class="remove-image-btn" onclick="removeSelectedImage(${index})">
          <i class="fas fa-times"></i>
        </button>
      `;
      row.appendChild(imageItem);
    };
    reader.readAsDataURL(file);
  });
  
  // Update counts
  updateSelectedCount();
  
  // Show/hide container based on whether there are files
  if (selectedFiles.length > 0) {
    container.style.display = 'block';
    uploadBtn.disabled = false;
  } else {
    container.style.display = 'none';
    uploadBtn.disabled = true;
  }
}

// Update selected files count
function updateSelectedCount() {
  const selectedCount = document.getElementById('selectedCount');
  const selectedCountBadge = document.getElementById('selectedCountBadge');
  const uploadCount = document.getElementById('uploadCount');
  
  if (selectedCount) selectedCount.textContent = selectedFiles.length;
  if (uploadCount) uploadCount.textContent = selectedFiles.length;
  
  if (selectedCountBadge) {
    if (selectedFiles.length > 0) {
      selectedCountBadge.textContent = selectedFiles.length;
      selectedCountBadge.style.display = 'inline-flex';
    } else {
      selectedCountBadge.style.display = 'none';
    }
  }
}

// Show temporary message
function showTempMessage(message, type = 'info') {
  const uploadStatus = document.getElementById('uploadStatus');
  const alertClass = type === 'info' ? 'alert-info' : type === 'success' ? 'alert-success' : 'alert-warning';
  
  uploadStatus.innerHTML = `<div class="alert ${alertClass}">${message}</div>`;
  uploadStatus.style.display = 'block';
  
  // Auto hide after 3 seconds
  setTimeout(() => {
    uploadStatus.style.display = 'none';
  }, 3000);
}

// Upload Occupancy Images
function uploadOccupancyImages() {
  if (selectedFiles.length === 0) {
    alert('Please select images to upload.');
    return;
  }
  
  const uploadBtn = document.getElementById('uploadImagesBtn');
  const uploadStatus = document.getElementById('uploadStatus');
  
  uploadBtn.disabled = true;
  uploadBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> Uploading...';
  uploadStatus.style.display = 'none';
  
  const formData = new FormData();
  formData.append('action', 'upload_occupancy_images');
  
  for (let i = 0; i < selectedFiles.length; i++) {
    formData.append('images[]', selectedFiles[i]);
  }
  
  fetch('', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      uploadStatus.innerHTML = `
        <div class="alert alert-success">
          <i class="fas fa-check-circle"></i> ${data.message}
          <br><strong>Uploaded ${data.image_count} images successfully!</strong>
        </div>
      `;
      
      // Clear selection ONLY after successful upload
      selectedFiles = [];
      refreshSelectedImagesPreview();
      document.getElementById('submitImagesInput').value = '';
      
      // Refresh uploaded files list
      loadUploadedFiles();
    } else {
      uploadStatus.innerHTML = `
        <div class="alert alert-danger">
          <i class="fas fa-exclamation-circle"></i> ${data.message}
          ${data.error_messages ? '<br>Errors: ' + data.error_messages.join(', ') : ''}
        </div>
      `;
    }
    uploadStatus.style.display = 'block';
    uploadBtn.disabled = false;
    uploadBtn.innerHTML = '<i class="fas fa-upload"></i> Upload Selected Images (<span id="uploadCount">0</span>)';
  })
  .catch(error => {
    console.error('Error:', error);
    uploadStatus.innerHTML = `
      <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> Network error occurred. Please try again.
      </div>
    `;
    uploadStatus.style.display = 'block';
    uploadBtn.disabled = false;
    uploadBtn.innerHTML = '<i class="fas fa-upload"></i> Upload Selected Images (<span id="uploadCount">0</span>)';
  });
}

// Load Uploaded Files
function loadUploadedFiles() {
  fetch('', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: 'action=get_occupancy_requirements_files'
  })
  .then(response => response.json())
  .then(data => {
    const filesList = document.getElementById('uploadedFilesList');
    const uploadedSection = document.getElementById('uploadedFilesSection');
    
    if (data.success && data.files.length > 0) {
      let html = '<div class="row g-2">';
      
      data.files.forEach(file => {
        const fileSize = (file.size / 1024).toFixed(2);
        const fileIcon = file.type === 'image' ? 'fa-image' : 
                        file.type === 'document' ? 'fa-file' : 'fa-file';
        
        html += `
          <div class="col-md-4 col-sm-6">
            <div class="card h-100">
              <div class="card-body p-2">
                ${file.type === 'image' ? `
                  <img src="${file.php_view_url}" class="card-img-top" alt="${file.name}" 
                       style="height: 120px; object-fit: cover; cursor: pointer;" 
                       onclick="viewImage('${file.php_view_url}')">
                ` : `
                  <div class="text-center py-3">
                    <i class="fas ${fileIcon} fa-3x text-secondary"></i>
                  </div>
                `}
                <div class="mt-2">
                  <h6 class="card-title small text-truncate" title="${file.name}">${file.name}</h6>
                  <p class="card-text small text-muted mb-1">
                    <i class="fas fa-hdd"></i> ${fileSize} KB<br>
                    <i class="fas fa-calendar"></i> ${file.modified}
                  </p>
                </div>
              </div>
            </div>
          </div>
        `;
      });
      
      html += '</div>';
      filesList.innerHTML = html;
      uploadedSection.style.display = 'block';
    } else {
      filesList.innerHTML = `
        <div class="no-files">
          <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
          <p>No files uploaded yet.</p>
        </div>
      `;
      uploadedSection.style.display = 'block';
    }
  })
  .catch(error => {
    console.error('Error loading files:', error);
    document.getElementById('uploadedFilesList').innerHTML = `
      <div class="alert alert-danger">Error loading files. Please try again.</div>
    `;
  });
}

// Load Occupancy Requirements Files for View Modal
function loadOccupancyRequirementsFiles() {
  fetch('', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: 'action=get_occupancy_requirements_files'
  })
  .then(response => response.json())
  .then(data => {
    const requirementsList = document.getElementById('requirementsFilesList');
    
    if (data.success && data.files.length > 0) {
      let html = '<div class="row g-3">';
      
      data.files.forEach(file => {
        const fileSize = (file.size / 1024).toFixed(2);
        const fileIcon = file.type === 'image' ? 'fa-image' : 
                        file.type === 'document' ? 'fa-file-pdf' : 'fa-file';
        
        html += `
          <div class="col-lg-3 col-md-4 col-sm-6">
            <div class="card h-100">
              ${file.type === 'image' ? `
                <img src="${file.php_view_url}" class="card-img-top" alt="${file.name}" 
                     style="height: 150px; object-fit: cover; cursor: pointer;" 
                     onclick="viewImage('${file.php_view_url}')">
              ` : `
                <div class="text-center py-4">
                  <i class="fas ${fileIcon} fa-4x text-primary"></i>
                </div>
              `}
              <div class="card-body">
                <h6 class="card-title small text-truncate" title="${file.name}">${file.name}</h6>
                <p class="card-text small text-muted">
                  <i class="fas fa-hdd"></i> ${fileSize} KB<br>
                  <i class="fas fa-calendar"></i> ${file.modified.split(' ')[0]}<br>
                  <span class="badge bg-secondary">${file.extension.toUpperCase()}</span>
                </p>
                <div class="d-grid gap-1">
                  ${file.type === 'image' ? `
                    <button class="btn btn-sm btn-outline-primary" onclick="viewImage('${file.php_view_url}')">
                      <i class="fas fa-eye"></i> View
                    </button>
                  ` : `
                    <button class="btn btn-sm btn-outline-primary" onclick="downloadFile('${file.url}')">
                      <i class="fas fa-download"></i> Download
                    </button>
                  `}
                </div>
              </div>
            </div>
          </div>
        `;
      });
      
      html += '</div>';
      requirementsList.innerHTML = html;
    } else {
      requirementsList.innerHTML = `
        <div class="no-files">
          <i class="fas fa-folder-open fa-3x text-muted mb-3"></i>
          <p>No requirements files found.</p>
          ${data.message ? `<p class="text-muted">${data.message}</p>` : ''}
        </div>
      `;
    }
  })
  .catch(error => {
    console.error('Error loading requirements:', error);
    document.getElementById('requirementsFilesList').innerHTML = `
      <div class="alert alert-danger">Error loading requirements. Please try again.</div>
    `;
  });
}

// View Image in Full Screen
function viewImage(imageUrl) {
  window.open(imageUrl, '_blank');
}

// Download File
function downloadFile(fileUrl) {
  const link = document.createElement('a');
  link.href = fileUrl;
  link.download = fileUrl.split('/').pop();
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
}

// Complete Requirements Submission
function completeRequirementsSubmission() {
  // Enable the main form submit button
  document.getElementById('submitFormBtn').disabled = false;
  
  // Show success message and close modal
  alert('Occupancy requirements submitted successfully! You can now submit the Certificate of Occupancy form.');
  
  const modal = bootstrap.Modal.getInstance(document.getElementById('occupancyRequirementsModal'));
  modal.hide();
  
  // Refresh page to update status
  location.reload();
}
</script>
</body>
</html>