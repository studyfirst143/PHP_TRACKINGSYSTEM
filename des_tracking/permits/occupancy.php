<?php
session_start();
include '../../database/dbcon.php';

if (!isset($_SESSION['client_id'])) {
    header("Location:../../index.php ");
    exit();
}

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
    
    // Get the latest application with building permit number for requirements
    $application_query = "SELECT application_id, application_no, bpermit_no, firstname, lastname 
                         FROM tbl_application 
                         WHERE client_id = '$client_id' AND bpermit_no IS NOT NULL AND bpermit_no != ''
                         ORDER BY application_date DESC 
                         LIMIT 1";
    $application_result = mysqli_query($conn, $application_query);
    
    if ($application_result && mysqli_num_rows($application_result) > 0) {
        $application_data = mysqli_fetch_assoc($application_result);
        $latest_application_id = $application_data['application_id'];
        
        // Check if occupancy requirements folder exists
        $check_occupancy_sql = "SELECT occupancy_requirements FROM tbl_application WHERE application_id = '$latest_application_id'";
        $check_result = mysqli_query($conn, $check_occupancy_sql);
        
        if ($check_result && mysqli_num_rows($check_result) > 0) {
            $row = mysqli_fetch_assoc($check_result);
            $current_occupancy_folder = $row['occupancy_requirements'];
            $has_requirements_submitted = !empty($current_occupancy_folder);
            
            // Check if folder actually exists in file system
            if ($has_requirements_submitted) {
                $base_dir = $_SERVER['DOCUMENT_ROOT'] . "/des_ts/des_tracking/client/occupancy_requirements/";
                $target_dir = $base_dir . $current_occupancy_folder . "/";
                if (!is_dir($target_dir)) {
                    // Folder doesn't exist in file system, reset database entry
                    $reset_sql = "UPDATE tbl_application SET occupancy_requirements = NULL WHERE application_id = '$latest_application_id'";
                    mysqli_query($conn, $reset_sql);
                    $has_requirements_submitted = false;
                    $current_occupancy_folder = '';
                }
            }
        }
    }
}

// Handle AJAX occupancy folder creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_occupancy_folder') {
    $application_id = mysqli_real_escape_string($conn, $_POST['application_id']);
    $folder_name = mysqli_real_escape_string($conn, $_POST['folder_name']);
    
    // Check if application exists and get current occupancy_requirements
    $check_sql = "SELECT occupancy_requirements FROM tbl_application WHERE application_id = '$application_id'";
    $check_result = mysqli_query($conn, $check_sql);
    
    if (!$check_result || mysqli_num_rows($check_result) == 0) {
        echo json_encode(['success' => false, 'message' => 'Application not found.']);
        exit();
    }
    
    $existing_data = mysqli_fetch_assoc($check_result);
    $existing_folder = $existing_data['occupancy_requirements'];
    
    // Determine folder name
    if (!empty($existing_folder)) {
        $folder_name = $existing_folder;
        $folder_exists = true;
    } else {
        if (empty($folder_name)) {
            $timestamp = date('Ymd_His');
            $folder_name = 'occupancy_' . $application_id . '_' . $timestamp;
        }
        
        // Sanitize folder name
        $folder_name = preg_replace('/[^a-zA-Z0-9_-]/', '_', $folder_name);
        $folder_exists = false;
    }
    
    // Setup paths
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
    if (!is_dir($target_dir)) {
        if (mkdir($target_dir, 0755, true)) {
            // Test if folder was really created
            if (is_dir($target_dir)) {
                // Create a test file to verify write permissions
                $test_file = $target_dir . 'test_write.txt';
                if (file_put_contents($test_file, 'Folder created successfully at: ' . date('Y-m-d H:i:s')) !== false) {
                    unlink($test_file); // Remove test file
                    
                    // Update database if new folder - UPDATE THE occupancy_requirements COLUMN
                    if (!$folder_exists) {
                        $update_sql = "UPDATE tbl_application SET occupancy_requirements = '$folder_name' WHERE application_id = '$application_id'";
                        if (!mysqli_query($conn, $update_sql)) {
                            echo json_encode(['success' => false, 'message' => 'Folder created but database update failed: ' . mysqli_error($conn)]);
                            exit();
                        }
                    }
                    
                    echo json_encode([
                        'success' => true, 
                        'message' => 'Occupancy folder created successfully!',
                        'folder_name' => $folder_name,
                        'application_id' => $application_id,
                        'folder_exists' => $folder_exists
                    ]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Folder created but no write permissions.']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Folder creation failed.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Cannot create folder. Please check permissions.']);
        }
    } else {
        echo json_encode([
            'success' => true, 
            'message' => 'Folder already exists.',
            'folder_name' => $folder_name,
            'application_id' => $application_id,
            'folder_exists' => true
        ]);
    }
    exit();
}

// Handle AJAX occupancy image upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_occupancy_images') {
    $application_id = mysqli_real_escape_string($conn, $_POST['application_id']);
    $folder_name = mysqli_real_escape_string($conn, $_POST['folder_name']);
    
    // Get folder name from database
    $check_sql = "SELECT occupancy_requirements FROM tbl_application WHERE application_id = '$application_id'";
    $check_result = mysqli_query($conn, $check_sql);
    
    if (!$check_result || mysqli_num_rows($check_result) == 0) {
        echo json_encode(['success' => false, 'message' => 'Application not found.']);
        exit();
    }
    
    $existing_data = mysqli_fetch_assoc($check_result);
    $folder_name = $existing_data['occupancy_requirements'];
    
    if (empty($folder_name)) {
        echo json_encode(['success' => false, 'message' => 'Occupancy folder not created. Please generate folder first.']);
        exit();
    }
    
    // Setup paths
    $base_dir = $_SERVER['DOCUMENT_ROOT'] . "/des_ts/des_tracking/client/occupancy_requirements/";
    $target_dir = $base_dir . $folder_name . "/";
    
    // Check if folder exists
    if (!is_dir($target_dir)) {
        echo json_encode(['success' => false, 'message' => 'Occupancy folder does not exist. Please generate folder first.']);
        exit();
    }
    
    // UPLOAD IMAGES ONLY - FILES WILL BE APPENDED, NOT REPLACED
    $upload_success = true;
    $uploaded_images = [];
    $error_messages = [];
    $success_messages = [];
    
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
                    $success_messages[] = "Image '" . htmlspecialchars($name) . "' uploaded successfully as '" . $clean_name . "'";
                } else {
                    $upload_error = "Failed to upload image: " . htmlspecialchars($name);
                    $error_messages[] = $upload_error;
                    $upload_success = false;
                }
            } else {
                // Handle specific upload errors
                $error_code = $images['error'][$key];
                $error_message = "Upload error for image '" . htmlspecialchars($name) . "': ";
                
                switch ($error_code) {
                    case UPLOAD_ERR_INI_SIZE:
                    case UPLOAD_ERR_FORM_SIZE:
                        $error_message .= "Image too large";
                        break;
                    case UPLOAD_ERR_PARTIAL:
                        $error_message .= "Image only partially uploaded";
                        break;
                    case UPLOAD_ERR_NO_FILE:
                        $error_message .= "No image was uploaded";
                        break;
                    case UPLOAD_ERR_NO_TMP_DIR:
                        $error_message .= "Missing temporary folder";
                        break;
                    case UPLOAD_ERR_CANT_WRITE:
                        $error_message .= "Failed to write image to disk";
                        break;
                    case UPLOAD_ERR_EXTENSION:
                        $error_message .= "Image upload stopped by extension";
                        break;
                    default:
                        $error_message .= "Unknown error (Code: " . $error_code . ")";
                        break;
                }
                
                $error_messages[] = $error_message;
            }
        }
    } else {
        $error_messages[] = "No images selected for upload.";
        $upload_success = false;
    }
    
    // Return JSON response
    if ($upload_success && !empty($uploaded_images)) {
        echo json_encode([
            'success' => true,
            'message' => 'Occupancy images uploaded successfully! They have been added to your existing requirements.',
            'uploaded_images' => $uploaded_images,
            'success_messages' => $success_messages,
            'error_messages' => $error_messages,
            'folder_name' => $folder_name,
            'application_id' => $application_id,
            'image_count' => count($uploaded_images)
        ]);
    } else if (!empty($uploaded_images) && !empty($error_messages)) {
        echo json_encode([
            'success' => true,
            'message' => 'Partial upload completed - some images were added successfully.',
            'uploaded_images' => $uploaded_images,
            'success_messages' => $success_messages,
            'error_messages' => $error_messages,
            'folder_name' => $folder_name,
            'application_id' => $application_id,
            'image_count' => count($uploaded_images)
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Upload failed',
            'error_messages' => $error_messages
        ]);
    }
    exit();
}

// Handle AJAX request for occupancy requirements files
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'get_occupancy_requirements_files') {
    $application_id = mysqli_real_escape_string($conn, $_POST['application_id']);
    $folder_name = mysqli_real_escape_string($conn, $_POST['folder_name']);
    
    // Validate inputs
    if (empty($folder_name)) {
        echo json_encode(['success' => false, 'message' => 'No folder specified']);
        exit();
    }
    
    // Setup path to occupancy requirements folder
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
            // Check if user has pending application before allowing new submission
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

// Auto-generate if empty (on GET or if not provided in POST)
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

// Get client information for auto-fill
if(isset($_SESSION['client_id'])) {
    $client_id = $_SESSION['client_id'];
    $client_sql = "SELECT firstname, lastname, address, contact FROM user_accounts WHERE client_id = '$client_id'";
    $client_result = mysqli_query($conn, $client_sql);
    if($client_result && mysqli_num_rows($client_result) > 0) {
        $client_data = mysqli_fetch_assoc($client_result);
        // Auto-fill applicant name and address if empty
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

    .notification {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 15px 20px;
      background-color: #ff6b6b;
      color: white;
      border-radius: 5px;
      box-shadow: 0 4px 6px rgba(0,0,0,0.1);
      z-index: 1000;
      max-width: 300px;
      transition: opacity 0.5s ease;
    }

    .notification.hidden {
      opacity: 0;
      pointer-events: none;
    }

    @media print {
      .no-print {
        display: none !important;
      }

      body {
        margin: 0;
        width: 8.5in;
        height: 13in;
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
    
    .form-number {
      position: absolute;
      top: 20px;
      right: 20px;
      font-size: 10px;
      color: #666;
    }

    /* Requirements Section Styles */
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

    .requirements-checklist {
      max-height: 200px;
      overflow-y: auto;
      border: 1px solid #dee2e6;
      border-radius: 5px;
      padding: 15px;
      background-color: #f8f9fa;
      margin-top: 15px;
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

    .progress-bar {
      width: 100%;
      height: 20px;
      background-color: #f0f0f0;
      border-radius: 10px;
      margin: 10px 0;
      overflow: hidden;
    }

    .progress-fill {
      height: 100%;
      background-color: #007bff;
      transition: width 0.3s ease;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 12px;
    }

    .file-list-compact {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin-bottom: 10px;
    }

    .file-item-compact {
      display: flex;
      align-items: center;
      padding: 6px 10px;
      border: 1px solid #ddd;
      border-radius: 4px;
      background: #f8f9fa;
      font-size: 12px;
      min-width: 0;
      flex: 0 1 auto;
      max-width: 200px;
    }

    .file-icon-compact {
      font-size: 14px;
      margin-right: 6px;
      width: 16px;
      text-align: center;
      flex-shrink: 0;
    }

    .file-info-compact {
      flex-grow: 1;
      min-width: 0;
      overflow: hidden;
    }

    .file-name-compact {
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      font-weight: 500;
      margin-bottom: 2px;
    }

    .file-meta-compact {
      font-size: 10px;
      color: #6c757d;
    }

    .file-actions-compact {
      margin-left: 6px;
      display: flex;
      gap: 3px;
      flex-shrink: 0;
    }

    .btn-compact {
      padding: 2px 6px;
      font-size: 10px;
      line-height: 1.2;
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

    .requirements-btn-disabled {
      opacity: 0.6;
      cursor: not-allowed;
    }
    
    .form-submit-btn:disabled {
      opacity: 0.6;
      cursor: not-allowed;
    }

    /* Step navigation styles */
    .step-navigation {
      display: flex;
      justify-content: space-between;
      margin-bottom: 20px;
      border-bottom: 1px solid #dee2e6;
    }

    .step-item {
      flex: 1;
      text-align: center;
      padding: 10px;
      cursor: pointer;
      border-bottom: 3px solid transparent;
      transition: all 0.3s ease;
    }

    .step-item.active {
      border-bottom: 3px solid #007bff;
      font-weight: bold;
      color: #007bff;
    }

    .step-item.completed {
      color: #28a745;
    }

    .step-item:not(.active):not(.completed):hover {
      background-color: #f8f9fa;
    }

    /* Modal step content */
    .step-content {
      min-height: 400px;
    }

    /* Folder creation section */
    .folder-creation-section {
      background: #f8f9fa;
      padding: 20px;
      border-radius: 8px;
      border: 1px solid #dee2e6;
    }

    /* Upload section */
    .upload-section {
      background: #f8f9fa;
      padding: 20px;
      border-radius: 8px;
      border: 1px solid #dee2e6;
    }

    /* Alert styles */
    .alert {
      font-size: 11px;
    }
  </style>
</head>
<body>

<?php if ($notification): ?>
<div id="notification" class="notification">
  <?php echo htmlspecialchars($notification); ?>
</div>
<script>
  setTimeout(function() {
    var notification = document.getElementById('notification');
    if (notification) {
      notification.classList.add('hidden');
      setTimeout(function() {
        notification.remove();
      }, 500);
    }
  }, 5000);
</script>
<?php endif; ?>

<form action="" method="post">
<input type="hidden" name="req_folder_path" value="<?php echo htmlspecialchars($current_occupancy_folder); ?>">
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
      <input type="text" class="form-control form-control-sm" name="fsec_no" value="<?php echo htmlspecialchars($fsec_no); ?>" readonly>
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

  <!-- OCCUPANCY REQUIREMENTS SECTION -->
  <div class="step-navigation no-print">
    <div class="step-item active" data-step="1">Step 1: Requirements</div>
    <div class="step-item" data-step="2">Step 2: Form Details</div>
  </div>

  <div class="step-content">
    <!-- Step 1: Requirements -->
    <div id="step-1" class="step-pane">
      <div class="row">
        <div class="col-12">
          <h6 class="section-title">Occupancy Requirements Submission</h6>
          <p class="text-muted mb-3">Please complete the requirements submission before proceeding to form submission.</p>
          
          <!-- Folder Creation Section -->
          <div class="folder-creation-section mb-4">
            <h6 class="mb-3"><i class="bi bi-folder-plus"></i> Step 1: Generate Occupancy Folder</h6>
            <?php if ($has_requirements_submitted): ?>
              <div class="alert alert-success">
                <i class="bi bi-check-circle-fill"></i> Occupancy folder already generated: <strong><?php echo htmlspecialchars($current_occupancy_folder); ?></strong>
              </div>
            <?php else: ?>
              <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle"></i> You need to generate an occupancy folder first to submit requirements.
              </div>
              <button type="button" class="btn btn-primary btn-sm" id="generateFolderBtn" 
                      data-application-id="<?php echo htmlspecialchars($latest_application_id); ?>">
                <i class="bi bi-folder-plus"></i> Generate Occupancy Folder
              </button>
            <?php endif; ?>
          </div>

          <!-- Upload Section -->
          <div class="upload-section mb-4">
            <h6 class="mb-3"><i class="bi bi-cloud-upload"></i> Step 2: Upload Requirements</h6>
            
            <?php if ($has_requirements_submitted): ?>
              <!-- File Upload Area -->
              <div class="image-upload-area" id="imageUploadArea">
                <i class="bi bi-cloud-arrow-up" style="font-size: 2rem; color: #007bff;"></i>
                <p class="mt-2 mb-1">Click or drag images here to upload</p>
                <small class="text-muted">Supported formats: JPG, PNG, GIF, BMP, WEBP (Max 10MB each)</small>
                <input type="file" id="imageInput" multiple accept="image/*" style="display: none;">
              </div>

              <!-- Selected Images Preview -->
              <div id="selectedImagesContainer" class="selected-images-container" style="display: none;">
                <h6 class="section-title">Selected Images</h6>
                <div id="selectedImagesRow" class="selected-images-row"></div>
              </div>

              <!-- Upload Progress -->
              <div id="uploadProgress" class="progress-bar" style="display: none;">
                <div id="uploadProgressFill" class="progress-fill" style="width: 0%">0%</div>
              </div>

              <!-- Upload Status -->
              <div id="uploadStatus"></div>

              <!-- Upload Button -->
              <button type="button" class="btn btn-success btn-sm mt-3" id="uploadImagesBtn" style="display: none;">
                <i class="bi bi-upload"></i> Upload Selected Images
              </button>

              <!-- Current Requirements Files -->
              <div class="mt-4">
                <h6 class="section-title">Current Requirements Files</h6>
                <div id="currentRequirementsFiles" class="requirements-container-compact">
                  <div class="no-files">Loading current requirements...</div>
                </div>
              </div>

            <?php else: ?>
              <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> Please generate an occupancy folder first to upload requirements.
              </div>
            <?php endif; ?>
          </div>

          <!-- Requirements Checklist -->
          <div class="requirements-checklist">
            <h6 class="section-title">Required Documents Checklist</h6>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="req1">
              <label class="form-check-label" for="req1">Five (5) sets of signed and sealed architectural, structural, electrical, sanitary/plumbing, mechanical, and electronics plans</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="req2">
              <label class="form-check-label" for="req2">Five (5) sets of signed and sealed technical specifications</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="req3">
              <label class="form-check-label" for="req3">Bill of Materials and Cost Estimates</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="req4">
              <label class="form-check-label" for="req4">Soil Analysis and Test Borings</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="req5">
              <label class="form-check-label" for="req5">Duly notarized Affidavit of Undertaking</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="req6">
              <label class="form-check-label" for="req6">Duly notarized Engineer's/Architect's Undertaking</label>
            </div>
          </div>

          <!-- Navigation Buttons -->
          <div class="d-flex justify-content-between mt-4 no-print">
            <button type="button" class="btn btn-secondary btn-sm" disabled>Previous</button>
            <button type="button" class="btn btn-primary btn-sm" id="nextToStep2" 
                    <?php echo !$has_requirements_submitted ? 'disabled' : ''; ?>>
              Next: Form Details <i class="bi bi-arrow-right"></i>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Step 2: Form Details -->
    <div id="step-2" class="step-pane" style="display: none;">
      <div class="row">
        <div class="col-12">
          <h6 class="section-title">Project Information</h6>
          
          <div class="row mb-2">
            <div class="col-md-6">
              <label>Project Name</label>
              <input type="text" class="form-control form-control-sm">
            </div>
            <div class="col-md-6">
              <label>Type of Construction/Building</label>
              <input type="text" class="form-control form-control-sm">
            </div>
          </div>

          <div class="row mb-2">
            <div class="col-md-12">
              <label>Location of Construction</label>
              <input type="text" class="form-control form-control-sm">
            </div>
          </div>

          <div class="row mb-2">
            <div class="col-md-4">
              <label>Total Floor Area (sq.m.)</label>
              <input type="number" class="form-control form-control-sm" step="0.01">
            </div>
            <div class="col-md-4">
              <label>Number of Storeys</label>
              <input type="number" class="form-control form-control-sm">
            </div>
            <div class="col-md-4">
              <label>Estimated Cost</label>
              <input type="number" class="form-control form-control-sm" step="0.01">
            </div>
          </div>

          <h6 class="section-title mt-4">Declaration</h6>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="declaration">
            <label class="form-check-label" for="declaration">
              I hereby certify that the information provided in this application is true and correct to the best of my knowledge. I understand that any false statement may result in the denial of this application.
            </label>
          </div>

          <!-- Navigation Buttons -->
          <div class="d-flex justify-content-between mt-4 no-print">
            <button type="button" class="btn btn-secondary btn-sm" id="backToStep1">
              <i class="bi bi-arrow-left"></i> Previous
            </button>
            <button type="submit" name="btn_submit" class="btn btn-success btn-sm form-submit-btn"
                    <?php echo !$has_requirements_submitted ? 'disabled' : ''; ?>>
              <i class="bi bi-check-circle"></i> Submit Application
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- SIGNATURES -->
  <div class="row mt-4">
    <div class="col-md-6 text-center">
      <div class="signature-line"></div>
      <label>Signature of Applicant/Owner</label>
    </div>
    <div class="col-md-6 text-center">
      <div class="signature-line"></div>
      <label>Received By</label>
    </div>
  </div>

  <div class="row mt-4 no-print">
    <div class="col-12 text-center">
      <button type="button" class="btn btn-primary" onclick="window.print()">
        <i class="bi bi-printer"></i> Print Form
      </button>
      <a href="../client/transaction.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Back to Transactions
      </a>
    </div>
  </div>
</div>
</form>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Step Navigation
document.querySelectorAll('.step-item').forEach(item => {
  item.addEventListener('click', function() {
    const step = this.getAttribute('data-step');
    navigateToStep(step);
  });
});

document.getElementById('nextToStep2').addEventListener('click', function() {
  navigateToStep(2);
});

document.getElementById('backToStep1').addEventListener('click', function() {
  navigateToStep(1);
});

function navigateToStep(step) {
  // Hide all step panes
  document.querySelectorAll('.step-pane').forEach(pane => {
    pane.style.display = 'none';
  });
  
  // Show selected step pane
  document.getElementById(`step-${step}`).style.display = 'block';
  
  // Update step navigation
  document.querySelectorAll('.step-item').forEach(item => {
    item.classList.remove('active');
    if (item.getAttribute('data-step') === step.toString()) {
      item.classList.add('active');
    }
  });
}

// Folder Generation
document.getElementById('generateFolderBtn')?.addEventListener('click', function() {
  const applicationId = this.getAttribute('data-application-id');
  const folderName = 'occupancy_' + applicationId + '_' + Date.now();
  
  generateOccupancyFolder(applicationId, folderName);
});

function generateOccupancyFolder(applicationId, folderName) {
  const btn = document.getElementById('generateFolderBtn');
  const originalText = btn.innerHTML;
  
  btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Generating Folder...';
  btn.disabled = true;
  
  fetch('', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: `action=create_occupancy_folder&application_id=${applicationId}&folder_name=${folderName}`
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      showUploadStatus('Folder created successfully! You can now upload requirements.', 'success');
      setTimeout(() => {
        location.reload();
      }, 2000);
    } else {
      showUploadStatus('Error: ' + data.message, 'error');
      btn.innerHTML = originalText;
      btn.disabled = false;
    }
  })
  .catch(error => {
    showUploadStatus('Network error: ' + error, 'error');
    btn.innerHTML = originalText;
    btn.disabled = false;
  });
}

// Image Upload Functionality
let selectedImages = [];

document.getElementById('imageUploadArea')?.addEventListener('click', function() {
  document.getElementById('imageInput').click();
});

document.getElementById('imageInput')?.addEventListener('change', function(e) {
  handleImageSelection(e.target.files);
});

// Drag and drop functionality
document.getElementById('imageUploadArea')?.addEventListener('dragover', function(e) {
  e.preventDefault();
  this.style.borderColor = '#0056b3';
  this.style.backgroundColor = '#e9ecef';
});

document.getElementById('imageUploadArea')?.addEventListener('dragleave', function(e) {
  e.preventDefault();
  this.style.borderColor = '#007bff';
  this.style.backgroundColor = '#f8f9fa';
});

document.getElementById('imageUploadArea')?.addEventListener('drop', function(e) {
  e.preventDefault();
  this.style.borderColor = '#007bff';
  this.style.backgroundColor = '#f8f9fa';
  
  const files = e.dataTransfer.files;
  handleImageSelection(files);
});

function handleImageSelection(files) {
  const imageFiles = Array.from(files).filter(file => file.type.startsWith('image/'));
  
  if (imageFiles.length === 0) {
    showUploadStatus('Please select only image files.', 'error');
    return;
  }
  
  // Check file sizes
  const oversizedFiles = imageFiles.filter(file => file.size > 10 * 1024 * 1024);
  if (oversizedFiles.length > 0) {
    showUploadStatus('Some files exceed 10MB limit and were not selected.', 'error');
  }
  
  // Add valid files to selection
  const validFiles = imageFiles.filter(file => file.size <= 10 * 1024 * 1024);
  selectedImages = [...selectedImages, ...validFiles];
  
  updateSelectedImagesPreview();
  updateUploadButton();
  
  if (validFiles.length > 0) {
    showUploadStatus(`Added ${validFiles.length} image(s) to selection.`, 'success');
  }
}

function updateSelectedImagesPreview() {
  const container = document.getElementById('selectedImagesContainer');
  const row = document.getElementById('selectedImagesRow');
  
  if (selectedImages.length === 0) {
    container.style.display = 'none';
    return;
  }
  
  container.style.display = 'block';
  row.innerHTML = '';
  
  selectedImages.forEach((file, index) => {
    const reader = new FileReader();
    reader.onload = function(e) {
      const imageItem = document.createElement('div');
      imageItem.className = 'selected-image-item';
      imageItem.innerHTML = `
        <img src="${e.target.result}" alt="${file.name}">
        <button type="button" class="remove-image-btn" onclick="removeSelectedImage(${index})">
          <i class="bi bi-x"></i>
        </button>
      `;
      row.appendChild(imageItem);
    };
    reader.readAsDataURL(file);
  });
}

function removeSelectedImage(index) {
  selectedImages.splice(index, 1);
  updateSelectedImagesPreview();
  updateUploadButton();
}

function updateUploadButton() {
  const uploadBtn = document.getElementById('uploadImagesBtn');
  if (selectedImages.length > 0) {
    uploadBtn.style.display = 'block';
  } else {
    uploadBtn.style.display = 'none';
  }
}

document.getElementById('uploadImagesBtn')?.addEventListener('click', function() {
  uploadSelectedImages();
});

function uploadSelectedImages() {
  if (selectedImages.length === 0) {
    showUploadStatus('No images selected for upload.', 'error');
    return;
  }
  
  const applicationId = '<?php echo $latest_application_id; ?>';
  const folderName = '<?php echo $current_occupancy_folder; ?>';
  
  const formData = new FormData();
  formData.append('action', 'upload_occupancy_images');
  formData.append('application_id', applicationId);
  formData.append('folder_name', folderName);
  
  // Append all selected images
  selectedImages.forEach((file, index) => {
    formData.append('images[]', file);
  });
  
  const uploadBtn = document.getElementById('uploadImagesBtn');
  const progressBar = document.getElementById('uploadProgress');
  const progressFill = document.getElementById('uploadProgressFill');
  
  uploadBtn.disabled = true;
  uploadBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Uploading...';
  progressBar.style.display = 'block';
  progressFill.style.width = '0%';
  progressFill.textContent = '0%';
  
  // Simulate progress (actual progress would need XMLHttpRequest for real progress events)
  let progress = 0;
  const progressInterval = setInterval(() => {
    progress += 5;
    if (progress <= 90) {
      progressFill.style.width = progress + '%';
      progressFill.textContent = progress + '%';
    }
  }, 200);
  
  fetch('', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    clearInterval(progressInterval);
    progressFill.style.width = '100%';
    progressFill.textContent = '100%';
    
    if (data.success) {
      showUploadStatus(data.message, 'success');
      
      // Show success messages
      if (data.success_messages && data.success_messages.length > 0) {
        data.success_messages.forEach(msg => {
          showUploadStatus(msg, 'success');
        });
      }
      
      // Show error messages if any
      if (data.error_messages && data.error_messages.length > 0) {
        data.error_messages.forEach(msg => {
          showUploadStatus(msg, 'error');
        });
      }
      
      // Clear selection
      selectedImages = [];
      updateSelectedImagesPreview();
      updateUploadButton();
      
      // Reload current files
      loadCurrentRequirementsFiles();
      
      setTimeout(() => {
        progressBar.style.display = 'none';
        uploadBtn.disabled = false;
        uploadBtn.innerHTML = '<i class="bi bi-upload"></i> Upload Selected Images';
      }, 2000);
    } else {
      showUploadStatus(data.message, 'error');
      uploadBtn.disabled = false;
      uploadBtn.innerHTML = '<i class="bi bi-upload"></i> Upload Selected Images';
      progressBar.style.display = 'none';
    }
  })
  .catch(error => {
    clearInterval(progressInterval);
    showUploadStatus('Upload failed: ' + error, 'error');
    uploadBtn.disabled = false;
    uploadBtn.innerHTML = '<i class="bi bi-upload"></i> Upload Selected Images';
    progressBar.style.display = 'none';
  });
}

function showUploadStatus(message, type) {
  const statusDiv = document.getElementById('uploadStatus');
  statusDiv.innerHTML = `
    <div class="upload-status ${type}">
      <i class="bi bi-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}"></i>
      ${message}
    </div>
  `;
  
  // Auto-hide success messages after 5 seconds
  if (type === 'success') {
    setTimeout(() => {
      statusDiv.innerHTML = '';
    }, 5000);
  }
}

// Load current requirements files
function loadCurrentRequirementsFiles() {
  const applicationId = '<?php echo $latest_application_id; ?>';
  const folderName = '<?php echo $current_occupancy_folder; ?>';
  
  if (!applicationId || !folderName) return;
  
  fetch('', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: `action=get_occupancy_requirements_files&application_id=${applicationId}&folder_name=${folderName}`
  })
  .then(response => response.json())
  .then(data => {
    const container = document.getElementById('currentRequirementsFiles');
    
    if (data.success && data.files.length > 0) {
      container.innerHTML = '';
      
      data.files.forEach(file => {
        const fileItem = document.createElement('div');
        fileItem.className = 'file-item-compact';
        
        const fileIcon = getFileIcon(file.type, file.extension);
        const fileSize = formatFileSize(file.size);
        
        fileItem.innerHTML = `
          <div class="file-icon-compact">${fileIcon}</div>
          <div class="file-info-compact">
            <div class="file-name-compact" title="${file.name}">${file.name}</div>
            <div class="file-meta-compact">${fileSize} • ${file.modified}</div>
          </div>
          <div class="file-actions-compact">
            <button class="btn btn-sm btn-outline-primary btn-compact" onclick="viewFile('${file.php_view_url}')" title="View">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        `;
        
        container.appendChild(fileItem);
      });
    } else {
      container.innerHTML = '<div class="no-files">No requirements submitted yet</div>';
    }
  })
  .catch(error => {
    console.error('Error loading requirements files:', error);
    document.getElementById('currentRequirementsFiles').innerHTML = 
      '<div class="no-files">Error loading files</div>';
  });
}

function getFileIcon(type, extension) {
  if (type === 'image') {
    return '<i class="bi bi-image"></i>';
  } else if (type === 'document') {
    if (extension === 'pdf') return '<i class="bi bi-file-pdf"></i>';
    if (['doc', 'docx'].includes(extension)) return '<i class="bi bi-file-word"></i>';
    if (['xls', 'xlsx'].includes(extension)) return '<i class="bi bi-file-excel"></i>';
    if (['ppt', 'pptx'].includes(extension)) return '<i class="bi bi-file-ppt"></i>';
    return '<i class="bi bi-file-text"></i>';
  }
  return '<i class="bi bi-file"></i>';
}

function formatFileSize(bytes) {
  if (bytes === 0) return '0 Bytes';
  const k = 1024;
  const sizes = ['Bytes', 'KB', 'MB', 'GB'];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function viewFile(url) {
  window.open(url, '_blank');
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
  <?php if ($has_requirements_submitted): ?>
    loadCurrentRequirementsFiles();
  <?php endif; ?>
});
</script>
</body>
</html>