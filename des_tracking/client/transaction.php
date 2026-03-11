<?php
session_start();
include '../../database/dbcon.php';

if (!isset($_SESSION['client_id'])) {
    header("Location:../../index.php ");
    exit();
}

// Get client_id from session
$client_id = isset($_SESSION['client_id']) ? $_SESSION['client_id'] : null;

// Fetch applications based on client_id
$applications = [];
$has_pending_occupancy = false;
$has_no_occupancy = false;
$has_no_application = false;
$permit_status_messages = [];

// NEW: Check unified_status for submit requirements button
$can_submit_requirements = false;
$latest_unified_status = '';

// NEW: Check project_status for occupancy form button  
$enable_occupancy_form = false;
$latest_project_status = '';

// NEW: Check application_status for excavation and electrical permits
$enable_excavation_permit = false;
$enable_electrical_permit = false;
$latest_application_status = '';

if ($client_id) {
    // Check if user has any application record in tbl_application
    $application_check = "SELECT * FROM tbl_application WHERE client_id = '$client_id'";
    $application_result = mysqli_query($conn, $application_check);
    $has_no_application = mysqli_num_rows($application_result) == 0;

    // Check if user has any occupancy record in tbl_occupancy
    $occupancy_check = "SELECT * FROM tbl_occupancy WHERE client_id = '$client_id'";
    $occupancy_result = mysqli_query($conn, $occupancy_check);
    $has_no_occupancy = mysqli_num_rows($occupancy_result) == 0;

    // Check if user has pending occupancy application in tbl_application
    // $pending_check = "SELECT * FROM tbl_application WHERE client_id = '$client_id' AND occupancy_status = 'pending' ORDER BY application_date DESC LIMIT 1";
    // $pending_result = mysqli_query($conn, $pending_check);
    // $has_pending_occupancy = mysqli_num_rows($pending_result) > 0;

    // NEW: Get latest unified_status for submit requirements button
    $unified_status_query = "SELECT unified_status FROM tbl_application 
                            WHERE client_id = '$client_id' 
                            ORDER BY application_date DESC LIMIT 1";
    $unified_status_result = mysqli_query($conn, $unified_status_query);
    
    if ($unified_status_result && mysqli_num_rows($unified_status_result) > 0) {
        $unified_row = mysqli_fetch_assoc($unified_status_result);
        $latest_unified_status = $unified_row['unified_status'];
        
        // Enable submit requirements button ONLY if unified_status is 'approved'
        $can_submit_requirements = ($latest_unified_status == 'approved');
    }

    // NEW: Get latest project_status for occupancy form button
    $project_status_query = "SELECT project_status FROM tbl_application 
                            WHERE client_id = '$client_id' 
                            ORDER BY application_date DESC LIMIT 1";
    $project_status_result = mysqli_query($conn, $project_status_query);
    
    if ($project_status_result && mysqli_num_rows($project_status_result) > 0) {
        $project_row = mysqli_fetch_assoc($project_status_result);
        $latest_project_status = $project_row['project_status'];
        
        // Enable occupancy form button ONLY if project_status is 'done'
        $enable_occupancy_form = ($latest_project_status == 'done');
    }

    // NEW: Get latest application_status for excavation and electrical permits
    $application_status_query = "SELECT application_status FROM tbl_application 
                                WHERE client_id = '$client_id' 
                                ORDER BY application_date DESC LIMIT 1";
    $application_status_result = mysqli_query($conn, $application_status_query);
    
    if ($application_status_result && mysqli_num_rows($application_status_result) > 0) {
        $application_row = mysqli_fetch_assoc($application_status_result);
        $latest_application_status = $application_row['application_status'];
        
        // Enable excavation and electrical permits ONLY if application_status is 'approved'
        $enable_excavation_permit = ($latest_application_status == 'approved');
        $enable_electrical_permit = ($latest_application_status == 'approved');
    }

    // Fetch all applications with permit_name
    $sql = "SELECT application_id, application_no, bpermit_no, permit_name, occupancy_status, permit_status, visit_schedule, message, application_date, requirements, unified_status, project_status, application_status
            FROM tbl_application 
            WHERE client_id = '$client_id' 
            ORDER BY application_date DESC";
    $result = mysqli_query($conn, $sql);
    
    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $applications[] = $row;
            
            // Check permit status for each application
            if (!empty($row['bpermit_no'])) {
                $bpermit_no = $row['bpermit_no'];
                $permit_check = "SELECT * FROM tbl_pendingpermits WHERE bpermit_no = '$bpermit_no'";
                $permit_result = mysqli_query($conn, $permit_check);
                
                if (mysqli_num_rows($permit_result) == 0) {
                    $permit_status_messages[$row['application_id']] = "You have not submitted yet";
                }
            }
        }
    }
}

// Determine if permits should be disabled - NOW ONLY FOR EXCAVATION AND ELECTRICAL
$disable_excavation = !$enable_excavation_permit;
$disable_electrical = !$enable_electrical_permit;

// Handle AJAX folder creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_folder') {
    $application_id = mysqli_real_escape_string($conn, $_POST['application_id']);
    $folder_name = mysqli_real_escape_string($conn, $_POST['folder_name']);
    
    // Check if application exists and get current requirements
    $check_sql = "SELECT requirements FROM tbl_application WHERE application_id = '$application_id'";
    $check_result = mysqli_query($conn, $check_sql);
    
    if (!$check_result || mysqli_num_rows($check_result) == 0) {
        echo json_encode(['success' => false, 'message' => 'Application not found.']);
        exit();
    }
    
    $existing_data = mysqli_fetch_assoc($check_result);
    $existing_folder = $existing_data['requirements'];
    
    // Determine folder name
    if (!empty($existing_folder)) {
        $folder_name = $existing_folder;
        $folder_exists = true;
    } else {
        if (empty($folder_name)) {
            $timestamp = date('Ymd_His');
            $folder_name = 'requirements_' . $application_id . '_' . $timestamp;
        }
        
        // Sanitize folder name
        $folder_name = preg_replace('/[^a-zA-Z0-9_-]/', '_', $folder_name);
        $folder_exists = false;
    }
    
    // Setup paths
    $base_dir = $_SERVER['DOCUMENT_ROOT'] . "/des_ts/des_tracking/client/requirements_uploads/";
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
                    
                    // Update database if new folder
                    if (!$folder_exists) {
                        $update_sql = "UPDATE tbl_application SET requirements = '$folder_name' WHERE application_id = '$application_id'";
                        mysqli_query($conn, $update_sql);
                    }
                    
                    echo json_encode([
                        'success' => true, 
                        'message' => 'Folder created successfully!',
                        'folder_name' => $folder_name,
                        'folder_path' => $target_dir,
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
            'folder_path' => $target_dir,
            'folder_exists' => true
        ]);
    }
    exit();
}

// Handle AJAX image upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_images') {
    $application_id = mysqli_real_escape_string($conn, $_POST['application_id']);
    $folder_name = mysqli_real_escape_string($conn, $_POST['folder_name']);
    
    // Get folder name from database
    $check_sql = "SELECT requirements FROM tbl_application WHERE application_id = '$application_id'";
    $check_result = mysqli_query($conn, $check_sql);
    
    if (!$check_result || mysqli_num_rows($check_result) == 0) {
        echo json_encode(['success' => false, 'message' => 'Application not found.']);
        exit();
    }
    
    $existing_data = mysqli_fetch_assoc($check_result);
    $folder_name = $existing_data['requirements'];
    
   
    
    // Setup paths
    $base_dir = $_SERVER['DOCUMENT_ROOT'] . "/des_ts/des_tracking/client/requirements_uploads/";
    $target_dir = $base_dir . $folder_name . "/";
    
    // Check if folder exists
    if (!is_dir($target_dir)) {
        echo json_encode(['success' => false, 'message' => 'Folder does not exist. Please generate folder first.']);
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
            'message' => 'Images uploaded successfully! They have been added to your existing requirements.',
            'uploaded_images' => $uploaded_images,
            'success_messages' => $success_messages,
            'error_messages' => $error_messages,
            'folder_name' => $folder_name,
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

// Handle AJAX request for requirements files
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'get_requirements_files') {
    $application_id = mysqli_real_escape_string($conn, $_POST['application_id']);
    $folder_name = mysqli_real_escape_string($conn, $_POST['folder_name']);
    
    // Validate inputs
    if (empty($folder_name)) {
        echo json_encode(['success' => false, 'message' => 'No folder specified']);
        exit();
    }
    
    // Setup path to requirements folder
    $base_path = $_SERVER['DOCUMENT_ROOT'] . '/des_ts/des_tracking/client/requirements_uploads/';
    $folder_path = $base_path . $folder_name . '/';
    
    // Check if folder exists
    if (!is_dir($folder_path)) {
        echo json_encode(['success' => false, 'message' => 'Requirements folder not found']);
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
                    'url' => '../client/requirements_uploads/' . $folder_name . '/' . $file,
                    'php_view_url' => 'transaction.php?action=view_image&image_path=client/requirements_uploads/' . $folder_name . '/' . $file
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

// Handle direct image viewing via GET
if (isset($_GET['action']) && $_GET['action'] === 'view_image' && isset($_GET['image_path'])) {
    $image_path = mysqli_real_escape_string($conn, $_GET['image_path']);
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

// Handle individual file download
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'download_file') {
    $file_path = mysqli_real_escape_string($conn, $_POST['file_path']);
    $file_name = mysqli_real_escape_string($conn, $_POST['file_name']);
    
    $full_path = $_SERVER['DOCUMENT_ROOT'] . '/des_ts/des_tracking/' . $file_path;
    
    if (file_exists($full_path)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $file_name . '"');
        header('Content-Length: ' . filesize($full_path));
        readfile($full_path);
        exit();
    } else {
        echo "File not found.";
    }
    exit();
}

// NEW: Handle AJAX request for occupancy requirements files
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'get_occupancy_requirements_files') {
    
    if(!isset($_SESSION['client_id'])) {
        echo json_encode(['success' => false, 'message' => 'User not logged in.']);
        exit();
    }
    
    $client_id = $_SESSION['client_id'];
    $application_id = mysqli_real_escape_string($conn, $_POST['application_id']);
    
    // GET APPLICATION BASED ON APPLICATION_ID
    $application_sql = "SELECT application_id, occupancy_requirements 
                       FROM tbl_application 
                       WHERE client_id = '$client_id' AND application_id = '$application_id'
                       LIMIT 1";
    $application_result = mysqli_query($conn, $application_sql);
    
    if (!$application_result || mysqli_num_rows($application_result) == 0) {
        echo json_encode(['success' => false, 'message' => 'No application found for this client.']);
        exit();
    }
    
    $app_data = mysqli_fetch_assoc($application_result);
    $folder_name = $app_data['occupancy_requirements'];
    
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
                    'php_view_url' => 'transaction.php?action=view_occupancy_image&image_path=client/occupancy_requirements/' . $folder_name . '/' . $file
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

// NEW: Handle direct occupancy image viewing via GET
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
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Tracking System</title>
  <meta name="description" content="">
  <meta name="keywords" content="">

  <!-- Favicons -->
  <link href="../assets/img/favicon.png" rel="icon">
  <link href="../assets/img/apple-touch-icon.png" rel="apple-touch-icon">

  <!-- Fonts -->
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Raleway:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
  <link href="../assets/vendor/aos/aos.css" rel="stylesheet">
  <link href="../assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">
  <link href="../assets/vendor/swiper/swiper-bundle.min.css" rel="stylesheet">
  <!-- Add jQuery CDN -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

  <!-- Main CSS File -->
  <link href="../assets/css/main.css" rel="stylesheet">

  <style>
    /* SMALL IMAGE PREVIEW STYLES - 200px height fixed */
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

    .remove-image-btn:hover {
      background: rgba(255, 255, 255, 1);
    }

    /* Requirements List Styles */
    .requirements-checklist {
      max-height: 200px;
      overflow-y: auto;
      border: 1px solid #dee2e6;
      border-radius: 5px;
      padding: 15px;
      background-color: #f8f9fa;
      margin-top: 15px;
    }

    .requirement-item {
      display: flex;
      align-items: center;
      padding: 8px 0;
      border-bottom: 1px solid #e9ecef;
    }

    .requirement-item:last-child {
      border-bottom: none;
    }

    .requirement-checkbox {
      margin-right: 10px;
    }

    .requirement-label {
      font-size: 14px;
      color: #495057;
    }

    .requirement-status {
      margin-left: auto;
      font-size: 12px;
      padding: 2px 8px;
      border-radius: 3px;
    }

    .status-completed {
      background-color: #d4edda;
      color: #155724;
    }

    .status-pending {
      background-color: #fff3cd;
      color: #856404;
    }

    /* Other existing styles remain the same */
    .image-preview-container {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      margin-top: 15px;
    }

    .image-preview {
      position: relative;
      width: 120px;
      height: 120px;
      border: 1px solid #ccc;
      overflow: hidden;
      border-radius: 5px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      background-color: #f8f9fa;
    }

    .image-preview img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .image-preview .image-info {
      text-align: center;
      font-size: 12px;
      padding: 5px;
      word-break: break-word;
    }

    .image-preview i {
      font-size: 40px;
      color: #6c757d;
      margin-bottom: 5px;
    }

    /* Guidelines Accordion Styles */
    .guidelines-section {
      margin-bottom: 20px;
    }

    .guidelines-section .accordion-button {
      font-weight: bold;
    }

    .guidelines-section .accordion-body ul {
      list-style-type: disc;
      padding-left: 20px;
    }

    /* Badge styles */
    .badge {
      font-size: 0.75em;
    }

    .status-approved {
      background-color: #28a745;
    }

    .status-pending {
      background-color: #ffc107;
      color: #000;
    }

    .status-ignored {
      background-color: #dc3545;
    }

    .status-processing {
      background-color: #17a2b8;
    }

    /* Notification styles */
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

    /* Disabled card styles */
    .card-disabled {
      opacity: 0.6;
      pointer-events: none;
    }

    /* Application selection styles */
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

    /* Folder preview styles */
    .folder-preview {
      background-color: #e9ecef;
      border: 1px dashed #6c757d;
      border-radius: 5px;
      padding: 10px;
      margin-top: 10px;
    }

    .existing-folder-notice {
      background-color: #d4edda;
      border: 1px solid #c3e6cb;
      border-radius: 5px;
      padding: 10px;
      margin-top: 10px;
    }

    .debug-info {
      background-color: #f8f9fa;
      border: 1px solid #dee2e6;
      border-radius: 5px;
      padding: 10px;
      margin-top: 10px;
      font-size: 12px;
    }

    .folder-created {
      background-color: #d4edda;
      border: 1px solid #c3e6cb;
      border-radius: 5px;
      padding: 10px;
      margin-top: 10px;
    }
    
    .skip-folder-section {
      background-color: #e7f3ff;
      border: 1px solid #b3d9ff;
      border-radius: 5px;
      padding: 15px;
      margin-top: 10px;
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

    .upload-status.warning {
      background-color: #fff3cd;
      border: 1px solid #ffeaa7;
      color: #856404;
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

    /* Requirements button disabled state */
    .requirements-btn-disabled {
      opacity: 0.6;
      cursor: not-allowed;
    }

    .requirements-btn-disabled:hover {
      background-color: #6c757d !important;
      border-color: #6c757d !important;
    }

    /* Permit status indicator */
    .permit-status-indicator {
      font-size: 0.8rem;
      margin-top: 5px;
    }

    /* COMPACT FILE LIST STYLES */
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
    
    /* Image Viewer Modal Styles */
    .image-viewer-modal .modal-dialog {
      max-width: 90%;
      max-height: 90vh;
    }
    .image-viewer-modal .modal-content {
      background: rgba(0,0,0,0.9);
    }
    .image-viewer-modal .modal-body {
      padding: 0;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 70vh;
    }
    .image-viewer-modal img {
      max-width: 100%;
      max-height: 80vh;
      object-fit: contain;
      cursor: zoom-in;
      transition: transform 0.3s ease;
    }
    .image-viewer-modal img.zoomed {
      transform: scale(1.5);
      cursor: zoom-out;
    }
    .image-viewer-modal .modal-header {
      border-bottom: 1px solid #444;
      background: rgba(0,0,0,0.8);
    }
    .image-viewer-modal .modal-title {
      color: white;
    }
    .image-viewer-modal .close {
      color: white;
      opacity: 0.8;
    }
    .image-viewer-modal .close:hover {
      opacity: 1;
    }
    
    /* Image preview in file list */
    .image-preview-compact {
      width: 60px;
      height: 45px;
      object-fit: cover;
      border-radius: 3px;
      margin: 3px 0;
      border: 1px solid #dee2e6;
      cursor: pointer;
      flex-shrink: 0;
    }
    
    /* Action buttons in table */
    .btn-icon {
      width: 35px;
      height: 35px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      margin: 2px;
      border-radius: 5px;
    }
    .btn-icon-disabled {
      opacity: 0.6;
      cursor: not-allowed;
    }

    /* Table action buttons container */
    .action-buttons {
      display: flex;
      flex-wrap: wrap;
      gap: 5px;
      justify-content: center;
    }

    /* Image upload area */
    .image-upload-area {
      border: 2px dashed #007bff;
      border-radius: 10px;
      padding: 20px;
      text-align: center;
      background-color: #f8f9fa;
      cursor: pointer;
      transition: all 0.3s ease;
    }

    .image-upload-area:hover {
      background-color: #e9ecef;
      border-color: #0056b3;
    }

    .image-upload-area i {
      font-size: 48px;
      color: #007bff;
      margin-bottom: 10px;
    }

    /* Text buttons in table */
    .btn-text {
      padding: 4px 8px;
      font-size: 12px;
      margin: 1px;
      border-radius: 3px;
    }

    /* Message display in update modal */
    .admin-message {
      background-color: #e7f3ff;
      border: 1px solid #b3d9ff;
      border-radius: 5px;
      padding: 15px;
      margin-bottom: 15px;
    }

    .admin-message h6 {
      color: #0066cc;
      margin-bottom: 8px;
    }

    .admin-message p {
      color: #333;
      margin-bottom: 0;
      white-space: pre-wrap;
    }

    /* NEW: Selected count badge */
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


    .downAndfill{
      display: flex;
    }


  </style>
</head>

<body class="index-page">

  <header id="header" class="header sticky-top">
    <div class="topbar d-flex align-items-center">
      <div class="container d-flex justify-content-center justify-content-md-between">
        <div class="contact-info d-flex align-items-center">
          <i class="bi bi-envelope d-flex align-items-center"><a href="mailto:contact@example.com">contact@example.com</a></i>
          <i class="bi bi-phone d-flex align-items-center ms-4"><span>+1 5589 55488 55</span></i>
        </div>
        <div class="social-links d-none d-md-flex align-items-center">
          <a href="#" class="twitter"><i class="bi bi-twitter-x"></i></a>
          <a href="#" class="facebook"><i class="bi bi-facebook"></i></a>
          <a href="#" class="instagram"><i class="bi bi-instagram"></i></a>
          <a href="#" class="linkedin"><i class="bi bi-linkedin"></i></a>
        </div>
      </div>
    </div>

    <div class="branding d-flex align-items-cente">
      <div class="container position-relative d-flex align-items-center justify-content-between">
        <a href="index.html" class="logo d-flex align-items-center">
          <h4 class="sitename" ><b>Tracking System</b></h4>
        </a>
        <nav id="navmenu" class="navmenu">
          <ul>
            <li><a href="../../index.php" class="active"><- BACK TO HOME</a></li>
            <li><a href="#permits">Permits</a></li>
            <li><a href="#record">Notifications</a></li>
            <li><a href="../../logout.php">Logout</a></li>
          </ul>
          <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
        </nav>
      </div>
    </div>
  </header>

  <main class="main">

    <section id="permits" class="py-5 bg-light">
      
      <div class="container">

      

        <!-- Dynamic Reminder Message -->
        <div class="alert alert-warning text-center shadow-lg rounded-4" role="alert" data-aos="fade-down">
          <strong>Reminder:</strong> 
          <?php if ($has_no_application): ?>
            Please start by filling out the <span class="text-primary">Certificate of Unified Permit</span> to begin your application process.
          <?php elseif ($has_no_occupancy): ?>
            Please complete the <span class="text-primary">Certificate of Unified Permit</span> first before accessing other permit forms.
          <?php elseif ($has_pending_occupancy): ?>
            Your <span class="text-primary">Certificate of Unified Permit</span> is still pending approval. Please wait for it to be approved before applying for other permits.
          <?php else: ?>
            Please fill out the <span class="text-primary">Certificate of Unified Permit
          <?php endif; ?>
        </div>

        
        <!-- Permit Choices -->
        <div class="container my-5">
          <div class="row g-4">

            <!-- Unified Application Form -->
            <div class="col-12 col-md-6 col-lg-4">
              <div class="card h-100 border-0 shadow-lg rounded-4 text-center">
                <div class="card-body d-flex flex-column">
                  <i class="fas fa-file-signature fa-3x text-primary mb-3"></i>
                  <h5 class="fw-bold">Unified Application Form For Building Permit</h5>
                  <p class="text-muted flex-grow-1">
                    Required before applying for any other permits.
                  </p>
                  <a href="../occupancy/unified_permit.php"
                    class="btn btn-primary rounded-pill mt-auto">
                    Fill Out Form
                  </a>
                </div>
              </div>
            </div>

            <!-- Certificate of Occupancy -->
            <div class="col-12 col-md-6 col-lg-4">
              <div class="card h-100 border-0 shadow-lg rounded-4 text-center <?php echo !$enable_occupancy_form ? 'card-disabled' : ''; ?>">
                <div class="card-body d-flex flex-column">
                  <i class="fas fa-file-signature fa-3x text-primary mb-3"></i>
                  <h5 class="fw-bold">Certificate of Occupancy</h5>
                  <p class="text-muted flex-grow-1">
                    Required before applying for any other permits.
                  </p>

                  <?php if ($enable_occupancy_form): ?>
                    <a href="../occupancy/occupancy.php"
                      class="btn btn-primary rounded-pill mt-auto">
                      Fill Out Form
                    </a>
                  <?php else: ?>
                    <button class="btn btn-secondary rounded-pill mt-auto" disabled>
                      Fill Out Form
                    </button>
                    <small class="text-muted mt-2">
                      Available when latest project status is "Done"
                    </small>
                  <?php endif; ?>
                </div>
              </div>
            </div>


            <!-- Excavation Permit -->
            <div class="col-12 col-md-6 col-lg-4">
              <div class="card h-100 border-0 shadow-lg rounded-4 text-center <?php echo !$enable_excavation_permit ? 'card-disabled' : ''; ?>">
                <div class="card-body d-flex flex-column">
                  <i class="fas fa-hard-hat fa-3x text-success mb-3"></i>
                  <h5 class="fw-bold">Available Permit Downloads</h5>
                  <p class="text-muted flex-grow-1">
                    Your permits are available. You may now download them.
                  </p>

                  <!-- Buttons Container -->
                  <div class="d-flex gap-2 mt-auto">
                    <!-- Fill Out Form Button (Left) -->
                    <a href="../permits/excavation.php" class="btn btn-primary rounded-pill flex-grow-1">
                      <i class="fas fa-edit me-2"></i> Fill Out Form
                    </a>

                    <!-- Download PDFs Dropdown (Right) -->
                    <div class="dropdown flex-grow-1">
                      <button class="btn btn-outline-success dropdown-toggle w-100 rounded-pill" 
                              type="button" 
                              data-bs-toggle="dropdown">
                        <i class="fas fa-bars me-2"></i> Download PDFs
                      </button>
                        <ul class="dropdown-menu w-100 shadow"
                            style="max-height:300px; overflow-y:auto;">

                          <!-- Excavation -->
                          <li>
                            <form action="download.php" method="POST">
                              <input type="hidden" name="downloadPdf" value="Excavation">
                              <button name="excavation" type="submit" class="dropdown-item">
                                Excavation Permit
                              </button>
                            </form>
                          </li>

                          <!-- Building -->
                          <li>
                            <form action="download.php" method="POST">
                              <input type="hidden" name="downloadPdf" value="Building">
                              <button name="building" type="submit" class="dropdown-item">
                                Building Permit
                              </button>
                            </form>
                          </li>

                          <!-- Architectural -->
                          <li>
                            <form action="download.php" method="POST">
                              <input type="hidden" name="downloadPdf" value="Architectural">
                              <button type="submit" class="dropdown-item">
                                Architectural Permit
                              </button>
                            </form>
                          </li>

                          <!-- Certificate of Completion -->
                          <li>
                            <form action="download.php" method="POST">
                              <input type="hidden" name="downloadPdf" value="Completion">
                              <button type="submit" class="dropdown-item">
                                Certificate of Completion
                              </button>
                            </form>
                          </li>

                          <!-- Civil Structural -->
                          <li>
                            <form action="download.php" method="POST">
                              <input type="hidden" name="downloadPdf" value="Civil">
                              <button type="submit" class="dropdown-item">
                                Civil Structural Permit
                              </button>
                            </form>
                          </li>

                          <!-- Demolition -->
                          <li>
                            <form action="download.php" method="POST">
                              <input type="hidden" name="downloadPdf" value="Demolition">
                              <button type="submit" class="dropdown-item">
                                Demolition Form
                              </button>
                            </form>
                          </li>

                          <!-- Electrical -->
                          <li>
                            <form action="download.php" method="POST">
                              <input type="hidden" name="downloadPdf" value="Electrical">
                              <button type="submit" class="dropdown-item">
                                Electrical Permit Application Form
                              </button>
                            </form>
                          </li>

                          <!-- Fencing -->
                          <li>
                            <form action="download.php" method="POST">
                              <input type="hidden" name="downloadPdf" value="Fencing">
                              <button type="submit" class="dropdown-item">
                                Fencing Permit
                              </button>
                            </form>
                          </li>

                          <!-- Mechanical -->
                          <li>
                            <form action="download.php" method="POST">
                              <input type="hidden" name="downloadPdf" value="Mechanical">
                              <button type="submit" class="dropdown-item">
                                Mechanical Permit
                              </button>
                            </form>
                          </li>

                          <!-- Plumbing -->
                          <li>
                            <form action="download.php" method="POST">
                              <input type="hidden" name="downloadPdf" value="Plumbing">
                              <button type="submit" class="dropdown-item">
                                Plumbing Permit
                              </button>
                            </form>
                          </li>

                          <!-- Sign -->
                          <li>
                            <form action="download.php" method="POST">
                              <input type="hidden" name="downloadPdf" value="Sign">
                              <button type="submit" class="dropdown-item">
                                Sign Form
                              </button>
                            </form>
                          </li>

                          <!-- Temporary Sidewalk -->
                          <li>
                            <form action="download.php" method="POST">
                              <input type="hidden" name="downloadPdf" value="Temporary">
                              <button type="submit" class="dropdown-item">
                                Temporary Sidewalk Enclosure and Occupancy Permit
                              </button>
                            </form>
                          </li>

                          <!-- Unified Application -->
                          <li>
                            <form action="download.php" method="POST">
                              <input type="hidden" name="downloadPdf" value="Unified">
                              <button type="submit" class="dropdown-item">
                                Unified Application Form
                              </button>
                            </form>
                          </li>

                        </ul>
                    </div>
                  </div>
                  <!-- End Buttons Container -->

                </div>
              </div>
            </div>





          </div>
        </div>






 
      <h2 style="margin-top: 160px" class="mb-4">Building Permit Applications</h2>

      <!-- Submit Requirements Button -->
      <?php if ($can_submit_requirements): ?>
        <button class="btn btn-success mt-3 mb-3" data-bs-toggle="modal" data-bs-target="#requirementsModal">
          Submit Requirements
        </button>
        <div class="alert alert-success mt-2">
          <small>
            <i class="bi bi-check-circle"></i> Requirements submission is available because your latest Unified Status is "Approved"
          </small>
        </div>
      <?php else: ?>
        <button class="btn btn-secondary mt-3 mb-3 requirements-btn-disabled" disabled 
                title="Requirements submission is only available when latest unified status is approved">
          Submit Requirements
        </button>
        <div class="alert alert-info mt-2">
          <small>
            <i class="bi bi-info-circle"></i> Requirements submission is only available when:
            <ul class="mb-0 mt-1">
              <li>Latest Unified Status is "Approved"</li>
              <?php if (!empty($latest_unified_status)): ?>
                <li>Current Status: <strong><?php echo ucfirst($latest_unified_status); ?></strong></li>
              <?php else: ?>
                <li>Current Status: <strong>No application found</strong></li>
              <?php endif; ?>
            </ul>
          </small>
        </div>
      <?php endif; ?>
      
      <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">
          <thead class="table-dark">
            <tr>
              <th>Application ID</th>
              <th>Application Date</th>
              <th>Unified Status</th>
         
              <th>Project Status</th>
              <th>Application Status</th>
              <th>Permit Status</th>
              <th>Visit Schedule</th>
              <th>Requirements</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($applications)): ?>
              <tr>
                <td colspan="10" class="text-center">No applications found. Please start by filling out the Unified Application Form For Building Permit.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($applications as $app): ?>
                <tr>
                  <td><?php echo htmlspecialchars($app['application_id']); ?></td>
                  <td><?php echo htmlspecialchars($app['application_date']); ?></td>

                  <td>
                    <?php 
                      $status_class = '';
                      switch($app['unified_status']) {
                        case 'approved':
                          $status_class = 'bg-success';
                          break;
                        case 'pending':
                          $status_class = 'bg-warning';
                          break;
                        case 'ignored':
                          $status_class = 'bg-danger';
                          break;
                        case 'processing':
                          $status_class = 'bg-info';
                          break;
                        default:
                          $status_class = 'bg-secondary';
                      }
                      ?>
                      <span class="badge <?php echo $status_class; ?>">
                        <?php echo ucfirst(htmlspecialchars($app['unified_status'])); ?>
                      </span>
                  </td>

                  

                  <td>
                    <?php 
                    $status_class = '';
                    switch($app['project_status']) {
                      case 'done':
                        $status_class = 'bg-success';
                        break;
                      case 'for_review':
                        $status_class = 'bg-warning';
                        break;
                      case 'in_progress':
                        $status_class = 'bg-info';
                        break;
                      default:
                        $status_class = 'bg-secondary';
                    }
                    ?>
                    <span class="badge <?php echo $status_class; ?>">
                      <?php echo ucfirst(htmlspecialchars($app['project_status'])); ?>
                    </span>
                  </td>

                  <td>
                    <?php 
                    $status_class = '';
                    switch($app['application_status']) {
                      case 'approved':
                        $status_class = 'bg-success';
                        break;
                      case 'pending':
                        $status_class = 'bg-warning';
                        break;
                      case 'rejected':
                        $status_class = 'bg-danger';
                        break;
                      case 'processing':
                        $status_class = 'bg-info';
                        break;
                      default:
                        $status_class = 'bg-secondary';
                    }
                    ?>
                    <span class="badge <?php echo $status_class; ?>">
                      <?php echo ucfirst(htmlspecialchars($app['application_status'])); ?>
                    </span>
                  </td>

                  <td>
                    <?php 
                    // Check if there's a custom permit status message
                    if (isset($permit_status_messages[$app['application_id']])) {
                        echo '<span class="badge bg-secondary">' . htmlspecialchars($permit_status_messages[$app['application_id']]) . '</span>';
                    } else {
                        $permit_status_class = '';
                        switch($app['permit_status']) {
                          case 'approved':
                            $permit_status_class = 'bg-success';
                            break;
                          case 'pending':
                            $permit_status_class = 'bg-warning';
                            break;
                          case 'rejected':
                            $permit_status_class = 'bg-danger';
                            break;
                          case 'processing':
                            $permit_status_class = 'bg-info';
                            break;
                          default:
                            $permit_status_class = 'bg-secondary';
                        }
                        ?>
                        <span class="badge <?php echo $permit_status_class; ?>">
                          <?php echo ucfirst(htmlspecialchars($app['permit_status'])); ?>
                        </span>
                    <?php } ?>
                  </td>
                  <td>
                    <?php 
                    if ($app['visit_schedule'] && $app['visit_schedule'] != '0000-00-00') {
                      echo htmlspecialchars($app['visit_schedule']);
                    } else {
                      echo '<span class="text-muted">Not scheduled</span>';
                    }
                    ?>
                  </td>
                  <td>
                    <?php 
                    if (!empty($app['requirements'])) {
                      echo '<span class="badge bg-success">Submitted</span><br>';
                      echo '<small>Folder: ' . htmlspecialchars($app['requirements']) . '</small>';
                    } else {
                      echo '<span class="badge bg-warning">Pending</span>';
                    }
                    ?>
                  </td>
                  <td>
                    <div class="action-buttons">
                      <!-- Unified Permit Button -->
                      <?php if (!empty($app['application_no'])): ?>
                        <a href="../../dashboard_des/forms/forclient_unified.php?application_no=<?php echo urlencode($app['application_no']); ?>" class="btn btn-primary btn-text" title="Unified Building Permit Form">
                          Unified
                        </a>
                      <?php else: ?>
                        <button class="btn btn-primary btn-text" disabled title="No Application Number">
                          Unified
                        </button>
                      <?php endif; ?>

                      <!-- Specific Permit Form Button -->
                      <?php 
                      // Check if permit_name is valid (not empty, not "No Permit")
                      $has_valid_permit = !empty($app['permit_name']) && 
                                         strtolower($app['permit_name']) !== 'pending' &&
                                         strtolower($app['permit_name']) !== 'no permit';
                      ?>
                      
                      <?php if ($has_valid_permit): ?>
                        <?php 
                        // Determine the permit form path based on permit_name
                        $permit_path = '';
                        switch(strtolower($app['permit_name'])) {
                          case 'excavation':
                            $permit_path = '../../des_tracking/forms/client_excavation.php';
                            break;
                          case 'electrical':
                            $permit_path = '../../dashboard_des/forms/Electrical.php';
                            break;
                          default:
                            $permit_path = '../../des_tracking/forms/' . htmlspecialchars($app['permit_name']) . '.php';
                        }
                        ?>
                        <a href="<?php echo $permit_path; ?>?application_no=<?php echo urlencode($app['application_no']); ?>" class="btn btn-success btn-text" title="Permit Form: <?php echo htmlspecialchars($app['permit_name']); ?>">
                          Permit
                        </a>
                      <?php else: ?>
                        <button class="btn btn-success btn-text" disabled 
                                title="No Permit Applied - Cannot access permit form">
                          Permit
                        </button>
                      <?php endif; ?>
                      
                      <!-- Occupancy Form Button -->
                      <?php if (!empty($app['bpermit_no'])): ?>
                        <a href="../../des_tracking/forms/occupancy.php?bpermit_no=<?php echo urlencode($app['bpermit_no']); ?>" class="btn btn-info btn-text" title="Occupancy Form">
                          Occupancy
                        </a>
                      <?php else: ?>
                        <button class="btn btn-info btn-text" disabled title="No Building Permit Number">
                          Occupancy
                        </button>
                      <?php endif; ?>

                      <!-- NEW: View Requirements Button -->
                     <!-- NEW: View Requirements Button -->
                      <?php if (!empty($app['requirements'])): ?>
                          <button class="btn btn-warning btn-text" 
                                  onclick="console.log('View clicked:', '<?php echo $app['application_id']; ?>', '<?php echo htmlspecialchars($app['requirements']); ?>'); viewRequirements('<?php echo $app['application_id']; ?>', '<?php echo htmlspecialchars($app['requirements']); ?>')"
                                  title="View Requirements">
                              View Req
                          </button>
                      <?php endif; ?>



                      <?php if (!empty($app['message'])): ?>
                        <button class="btn btn-dark btn-text" data-bs-toggle="modal" data-bs-target="#messageModal" 
                                onclick="showMessage('<?php echo addslashes($app['message']); ?>')" title="View Message">
                          Message
                        </button>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Submit Requirements Modal -->
    <div class="modal fade" id="requirementsModal" tabindex="-1" aria-labelledby="requirementsModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-xl">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="requirementsModalLabel">Submit Requirements</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>

          <div class="modal-body">
            <!-- Step 1: Select Application -->
            <div id="selectApplicationSection">
              <div class="alert alert-info">
                <h6>Step 1: Select Application</h6>
                <p>Choose which application you want to submit requirements for.</p>
              </div>
              <div class="mb-3">
                <label class="form-label">Select Application:</label>
                <div id="applicationList">
                  <?php if (empty($applications)): ?>
                    <div class="alert alert-warning">No applications found. Please submit an application first.</div>
                  <?php else: ?>
                    <?php foreach ($applications as $app): ?>
                      <?php if ($app['unified_status'] == 'approved'): ?>
                        <div class="application-option" data-app-id="<?php echo $app['application_id']; ?>" data-existing-folder="<?php echo !empty($app['requirements']) ? htmlspecialchars($app['requirements']) : ''; ?>">
                          <div class="form-check">
                            <input class="form-check-input" type="radio" name="application_id" value="<?php echo $app['application_id']; ?>" id="app_<?php echo $app['application_id']; ?>" required>
                            <label class="form-check-label" for="app_<?php echo $app['application_id']; ?>">
                              <strong>Application ID:</strong> <?php echo htmlspecialchars($app['application_id']); ?> | 
                              <strong>Date:</strong> <?php echo htmlspecialchars($app['application_date']); ?> | 
                              <strong>Unified Status:</strong> <span class="badge bg-success">Approved</span>
                              <?php if (!empty($app['requirements'])): ?>
                                <span class="badge bg-info ms-2">Has Existing Folder: <?php echo htmlspecialchars($app['requirements']); ?></span>
                              <?php endif; ?>
                            </label>
                          </div>
                        </div>
                      <?php endif; ?>
                    <?php endforeach; ?>
                    <?php 
                      $eligible_apps = array_filter($applications, function($app) {
                        return $app['unified_status'] == 'approved';
                      });
                      if (empty($eligible_apps)): 
                    ?>
                      <div class="alert alert-warning">
                        No eligible applications found for requirements submission. 
                        Requirements can only be submitted when Unified Status is "Approved".
                      </div>
                    <?php endif; ?>
                  <?php endif; ?>
                </div>
              </div>
              <button type="button" id="nextToFolderBtn" class="btn btn-primary" <?php echo empty($eligible_apps) ? 'disabled' : ''; ?>>Next →</button>
            </div>

            <!-- Step 2: Create Folder Section -->
            <div id="createFolderSection" class="mb-4" style="display: none;">
              <div class="alert alert-info">
                <h6>Step 2: Folder Setup</h6>
                <p id="folderInstructions">Click "Create Folder Now" to create the folder immediately.</p>
              </div>
              
              <!-- Existing Folder Notice -->
              <div id="existingFolderNotice" class="existing-folder-notice" style="display: none;">
                <h6><i class="bi bi-info-circle"></i> Existing Folder Found</h6>
                <p>This application already has a folder. You can add more files to the existing folder.</p>
                <p><strong>Existing Folder:</strong> <span id="existingFolderName"></span></p>
              </div>
              
              <!-- Skip Folder Creation Section -->
              <div id="skipFolderSection" class="skip-folder-section" style="display: none;">
                <h6><i class="bi bi-check-circle text-success"></i> Folder Already Exists</h6>
                <p>This application already has a folder. You can proceed directly to file upload.</p>
                <p><strong>Existing Folder:</strong> <span id="skipFolderName"></span></p>
                <button type="button" id="skipToUploadBtn" class="btn btn-success mt-2">Proceed to Upload →</button>
              </div>
              
              <!-- Folder Creation Inputs (Hidden when existing folder) -->
              <div id="folderCreationInputs">
                <div class="row">
                  <div class="col-md-8">
                    <label for="folderName" class="form-label">Folder Name (Optional - Auto-generated if empty)</label>
                    <input type="text" class="form-control" id="folderName" name="folder_name" placeholder="e.g., Project_Alpha_Requirements" maxlength="50">
                    <small class="text-muted">Leave empty for auto-generation (e.g., requirements_[application_id]_[timestamp]).</small>
                  </div>
                  <div class="col-md-4 d-flex align-items-end">
                    <button type="button" id="createFolderBtn" class="btn btn-success w-100">Create Folder Now</button>
                  </div>
                </div>
              </div>
              
              <!-- Folder Created Status -->
              <div id="folderCreatedStatus" class="folder-created mt-3" style="display: none;">
                <h6><i class="bi bi-check-circle text-success"></i> Folder Created Successfully!</h6>
                <p><strong>Folder Name:</strong> <span id="createdFolderName"></span></p>
                <p><strong>Server Path:</strong> <code id="createdFolderPath"></code></p>
                <p class="text-success"><strong>Folder is ready for file upload!</strong></p>
              </div>
              
              <div id="folderStatus" class="mt-2"></div>
              
              <button type="button" id="nextToUploadBtn" class="btn btn-primary mt-3" style="display: none;">Next →</button>
            </div>

            <!-- Step 3: Image Upload Section -->
            <div id="uploadSection" class="mb-3" style="display: none;">
              <div class="alert alert-success">
                <h6>Step 3: Upload Requirements - Images Only</h6>
                <p id="uploadInstructions">Folder is ready! Now select your requirement images to upload.</p>
              </div>
              
              <!-- Application Information -->
              <div class="alert alert-info">
                <p><strong>Application ID:</strong> <span id="uploadAppId">-</span></p>
                <p><strong>Folder:</strong> <span id="uploadFolderName">-</span></p>
              </div>

              <!-- Requirements Checklist -->
              <div class="requirements-checklist">
                <h5>Required Documents (Scanned Photos Only):</h5>
                <h5>A.LEGAL DOCUMENTS(5 copies):</h5>
            <ol>
              <li>Certificate of true copy of otc/tct, on file with the registry of deeds</li>
               <li>Real Property Tax Declaration, and lacking</li>
                <li>Current Real Property Tax Receipt/s</li>

           <h5>If the LOT/PROPERTY is not the name of the applicant:</h5>

           <li>Deed of Absolute Sale/Award Notice And/or lease  Contracrt/Deed of Assignment or Donation </li>

          <h5>If the LOT/PROPERTY is owned by Coporation:</h5>
            <li>Corporate Secretary's Ceftifaction authorizing the Signatory</li>
            <li>Notarized Authorization Letter & Contact No. (for applicant's Rep) and applicant's ID Copy</li>

            <h5>CLEARANCE:(5 Copies)</h5>
            <li>Barangay Clearance(for Bldg & Electrical Permit)</li>
            <li>Location/ Zoning Clearance</li>
            <li>Other Clearances.</li>


            </ol>
             
               
                 
                </div>
               
              <!-- Image Upload Area -->
              <div class="image-upload-area" onclick="document.getElementById('submitImagesInput').click()">
                <i class="fas fa-cloud-upload-alt"></i>
                <h5>Click to Select Images <span id="selectedCountBadge" class="selected-count" style="display: none;">0</span></h5>
                <p class="text-muted">Select multiple scanned photos of requirements (JPG, PNG, GIF, WebP, BMP, JFIF)</p>
                <p class="text-muted">Maximum file size: 10MB per image</p>
                <p class="text-muted"><strong>Note:</strong> You can select images multiple times - they will be added to the existing selection</p>
              </div>
              
              <input type="file" id="submitImagesInput" name="images[]" multiple accept="image/*" style="display: none;" onchange="handleSubmitImageSelection(this.files)">

              <!-- Selected Images Preview -->
              <div id="submitSelectedImagesContainer" class="selected-images-container" style="display: none;">
                <h6 class="w-100">Selected Images: <span id="selectedCount" class="badge bg-primary">0</span></h6>
                <div id="submitSelectedImagesList" class="selected-images-row"></div>
                <div class="mt-2">
                  <button type="button" class="btn btn-outline-danger btn-sm" onclick="clearAllSelectedImages()">
                    <i class="fas fa-trash"></i> Clear All
                  </button>
                </div>
              </div>

              <!-- Upload Status -->
              <div id="submitImagesStatus" class="upload-status mt-3" style="display: none;"></div>

              <!-- Progress Bar -->
              <div id="submitImagesProgress" class="progress-bar mt-3" style="display: none;">
                <div id="submitImagesProgressFill" class="progress-fill" style="width: 0%">0%</div>
              </div>
            </div>

          </div>

          <div class="modal-footer">
            <button type="button" id="backToAppBtn" class="btn btn-outline-secondary" style="display: none;" onclick="backToApplication()">← Back to Application</button>
            <button type="button" id="backToFolderBtn" class="btn btn-outline-secondary" style="display: none;" onclick="backToFolder()">← Back to Folder</button>
            <button type="button" id="submitBtn" class="btn btn-primary" style="display: none;" onclick="uploadSubmitSelectedImages()">Submit Requirements</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          </div>
        </div>
      </div>
    </div>

    <!-- NEW: View Requirements Modal -->
  <!-- NEW: View Requirements Modal -->
<div class="modal fade" id="viewRequirementsModal" tabindex="-1" aria-labelledby="viewRequirementsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewRequirementsModalLabel">View Requirements</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <p><strong>Application ID:</strong> <span id="viewAppId">-</span></p>
                    <p><strong>Folder:</strong> <span id="viewFolderName">-</span></p>
                </div>
                
                <div id="viewRequirementsList" class="requirements-container-compact">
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
                <button type="button" class="btn btn-primary" onclick="openAddMoreRequirements()">
                    <i class="fas fa-plus"></i> Add More Requirements
                </button>
            </div>
        </div>
    </div>
</div>

<!-- NEW: Add More Requirements Modal -->
<div class="modal fade" id="addMoreRequirementsModal" tabindex="-1" aria-labelledby="addMoreRequirementsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addMoreRequirementsModalLabel">Add More Requirements</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-success">
                    <h6>Add More Requirements</h6>
                    <p>Select additional images to add to your existing requirements.</p>
                </div>
                
                <div class="alert alert-info">
                    <p><strong>Application ID:</strong> <span id="addMoreAppId">-</span></p>
                    <p><strong>Folder:</strong> <span id="addMoreFolderName">-</span></p>
                </div>

                <!-- Image Upload Area -->
                <div class="image-upload-area" onclick="document.getElementById('addMoreImagesInput').click()">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <h5>Click to Select Additional Images <span id="addMoreSelectedCountBadge" class="selected-count" style="display: none;">0</span></h5>
                    <p class="text-muted">Select multiple scanned photos of requirements (JPG, PNG, GIF, WebP, BMP, JFIF)</p>
                    <p class="text-muted">Maximum file size: 10MB per image</p>
                    <p class="text-muted"><strong>Note:</strong> New images will be added to existing requirements</p>
                </div>
                
                <input type="file" id="addMoreImagesInput" multiple accept="image/*" style="display: none;">

                <!-- Selected Images Preview -->
                <div id="addMoreSelectedImagesContainer" class="selected-images-container" style="display: none;">
                    <h6>Selected Images to Add: <span id="addMoreSelectedCount" class="badge bg-primary">0</span></h6>
                    <div id="addMoreSelectedImagesList" class="selected-images-row"></div>
                    <div class="mt-2">
                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="clearAllAddMoreSelectedImages()">
                            <i class="fas fa-trash"></i> Clear All
                        </button>
                    </div>
                </div>

                <!-- Upload Status -->
                <div id="addMoreUploadStatus" class="upload-status mt-3" style="display: none;"></div>

                <!-- Progress Bar -->
                <div id="addMoreProgress" class="progress-bar mt-3" style="display: none;">
                    <div id="addMoreProgressFill" class="progress-fill" style="width: 0%">0%</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" id="addMoreUploadBtn" class="btn btn-primary" disabled onclick="uploadAddMoreImages()">
                    <i class="fas fa-upload"></i> Add Images (<span id="addMoreUploadCount">0</span>)
                </button>
            </div>
        </div>
    </div>
</div>

    <!-- NEW: Add More Requirements Modal -->
    <div class="modal fade" id="addMoreRequirementsModal" tabindex="-1" aria-labelledby="addMoreRequirementsModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-xl">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="addMoreRequirementsModalLabel">Add More Requirements</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="alert alert-success">
              <h6>Add More Requirements</h6>
              <p>Select additional images to add to your existing requirements.</p>
            </div>
            
            <div class="alert alert-info">
              <p><strong>Application ID:</strong> <span id="addMoreAppId">-</span></p>
              <p><strong>Folder:</strong> <span id="addMoreFolderName">-</span></p>
            </div>

            <!-- Image Upload Area -->
            <div class="image-upload-area" onclick="document.getElementById('addMoreImagesInput').click()">
              <i class="fas fa-cloud-upload-alt"></i>
              <h5>Click to Select Additional Images <span id="addMoreSelectedCountBadge" class="selected-count" style="display: none;">0</span></h5>
              <p class="text-muted">Select multiple scanned photos of requirements (JPG, PNG, GIF, WebP, BMP, JFIF)</p>
              <p class="text-muted">Maximum file size: 10MB per image</p>
              <p class="text-muted"><strong>Note:</strong> New images will be added to existing requirements</p>
            </div>
            
            <input type="file" id="addMoreImagesInput" multiple accept="image/*" style="display: none;">

            <!-- Selected Images Preview -->
            <div id="addMoreSelectedImagesContainer" class="selected-images-container" style="display: none;">
              <h6>Selected Images to Add: <span id="addMoreSelectedCount" class="badge bg-primary">0</span></h6>
              <div id="addMoreSelectedImagesList" class="selected-images-row"></div>
              <div class="mt-2">
                <button type="button" class="btn btn-outline-danger btn-sm" onclick="clearAllAddMoreSelectedImages()">
                  <i class="fas fa-trash"></i> Clear All
                </button>
              </div>
            </div>

            <!-- Upload Status -->
            <div id="addMoreUploadStatus" class="upload-status mt-3" style="display: none;"></div>

            <!-- Progress Bar -->
            <div id="addMoreProgress" class="progress-bar mt-3" style="display: none;">
              <div id="addMoreProgressFill" class="progress-fill" style="width: 0%">0%</div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="button" id="addMoreUploadBtn" class="btn btn-primary" disabled onclick="uploadAddMoreImages()">
              <i class="fas fa-upload"></i> Add Images (<span id="addMoreUploadCount">0</span>)
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Update Requirements Modal -->
    <div class="modal fade" id="updateRequirementsModal" tabindex="-1" aria-labelledby="updateRequirementsModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="updateRequirementsModalLabel">Update Requirements</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>

          <div class="modal-body">
            <!-- Application Information -->
            <div class="alert alert-info">
              <h6>Application Information</h6>
              <p><strong>Application ID:</strong> <span id="updateAppId">-</span></p>
              <p><strong>Folder:</strong> <span id="updateFolderName">-</span></p>
            </div>

            <!-- Admin Message -->
            <div id="adminMessageContainer" class="admin-message" style="display: none;">
              <h6><i class="fas fa-exclamation-circle"></i> Message from Administrator:</h6>
              <p id="adminMessageContent"></p>
            </div>

            <!-- View Current Requirements -->
            <div class="mb-4">
              <h6>Current Requirements</h6>
              <div class="requirements-container-compact">
                <div id="updateRequirementsList" class="file-list-compact">
                  <div class="no-files">Loading files...</div>
                </div>
              </div>
            </div>

            <!-- Image Upload Area -->
            <div class="image-upload-area" onclick="document.getElementById('updateImagesInput').click()">
              <i class="fas fa-cloud-upload-alt"></i>
              <h5>Click to Select Additional Images</h5>
              <p class="text-muted">Select multiple scanned photos of requirements (JPG, PNG, GIF, WebP, BMP, JFIF)</p>
              <p class="text-muted">Maximum file size: 10MB per image</p>
              <p class="text-muted"><strong>Note:</strong> New images will be added to existing requirements</p>
            </div>
            
            <input type="file" id="updateImagesInput" name="images[]" multiple accept="image/*" style="display: none;" onchange="handleUpdateImageSelection(this.files)">

            <!-- Selected Images Preview -->
            <div id="updateSelectedImagesContainer" class="selected-images-container" style="display: none;">
              <h6 class="w-100">Selected Images to Add:</h6>
              <div id="updateSelectedImagesList" class="selected-images-row"></div>
            </div>

            <!-- Upload Status -->
            <div id="updateImagesStatus" class="upload-status mt-3" style="display: none;"></div>

            <!-- Progress Bar -->
            <div id="updateImagesProgress" class="progress-bar mt-3" style="display: none;">
              <div id="updateImagesProgressFill" class="progress-fill" style="width: 0%">0%</div>
            </div>
          </div>

          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="button" id="updateImagesBtn" class="btn btn-primary" disabled onclick="uploadUpdateSelectedImages()">
              Add Images
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Image Viewer Modal -->
    <div class="modal fade image-viewer-modal" id="imageViewerModal" tabindex="-1" role="dialog" aria-hidden="true">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="imageViewerTitle">Image Viewer</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body text-center">
            <img id="modalImageView" src="" alt="Image Viewer" class="img-fluid">
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary btn-sm" onclick="zoomImage()">Zoom In/Out</button>
            <a href="#" class="btn btn-primary btn-sm" id="downloadImageBtn">Download This Image</a>
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Message Modal -->
    <div class="modal fade" id="messageModal" tabindex="-1" aria-labelledby="messageModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="messageModalLabel">Message from Administrator</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="alert alert-info">
              <p id="messageContent" style="white-space: pre-wrap;"></p>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          </div>
        </div>
      </div>
    </div>

  </main>

  <footer id="footer" class="footer light-background">
    <div class="container copyright text-center mt-4">
      <p>© <span>Copyright</span> <strong class="px-1 sitename">ESSU CAN-AVID</strong> <span>All Rights Reserved</span></p>
      <div class="credits">
        Designed by <a href="https://bootstrapmade.com/"></a>  <a href="https://themewagon.com" target="_blank">Kimji Morfe Group</a>
      </div>
    </div>
  </footer>

  <!-- Scroll Top -->
  <a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>

  <!-- Preloader -->
  <div id="preloader"></div>

  <!-- Vendor JS Files -->
  <script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="../assets/vendor/php-email-form/validate.js"></script>
  <script src="../assets/vendor/aos/aos.js"></script>
  <script src="../assets/vendor/glightbox/js/glightbox.min.js"></script>
  <script src="../assets/vendor/purecounter/purecounter_vanilla.js"></script>
  <script src="../assets/vendor/imagesloaded/imagesloaded.pkgd.min.js"></script>
  <script src="../assets/vendor/isotope-layout/isotope.pkgd.min.js"></script>
  <script src="../assets/vendor/swiper/swiper-bundle.min.js"></script>

  <!-- Main JS File -->
  <script src="../assets/js/main.js"></script>

  <script>
    // Global variables
    let currentFolderName = '';
    let currentImageUrl = '';
    let currentUnifiedStatus = '';
    let submitSelectedImages = [];
    let updateSelectedImages = [];
    let addMoreSelectedImages = [];
    let currentUpdateAppId = '';
    let currentUpdateFolderName = '';
    let currentSubmitAppId = '';
    let currentSubmitFolderName = '';
    let currentViewAppId = '';
    let currentViewFolderName = '';
    let currentAddMoreAppId = '';
    let currentAddMoreFolderName = '';

    // NEW: Function to view requirements
   // NEW: Function to view requirements - FIXED VERSION
function viewRequirements(appId, folderName) {
    console.log('View Requirements clicked:', appId, folderName);
    
    currentViewAppId = appId;
    currentViewFolderName = folderName;
    
    document.getElementById('viewAppId').textContent = appId;
    document.getElementById('viewFolderName').textContent = folderName;
    
    // Load requirements files
    loadViewRequirementsFiles(appId, folderName);
    
    // Show modal
    var viewModal = new bootstrap.Modal(document.getElementById('viewRequirementsModal'));
    viewModal.show();
}

// NEW: Function to add more requirements - FIXED VERSION
function addMoreRequirements(appId, folderName) {
    console.log('Add More Requirements clicked:', appId, folderName);
    
    currentAddMoreAppId = appId;
    currentAddMoreFolderName = folderName;
    
    document.getElementById('addMoreAppId').textContent = appId;
    document.getElementById('addMoreFolderName').textContent = folderName;
    
    // Reset form
    document.getElementById('addMoreImagesInput').value = '';
    document.getElementById('addMoreSelectedImagesContainer').style.display = 'none';
    document.getElementById('addMoreSelectedImagesList').innerHTML = '';
    document.getElementById('addMoreUploadStatus').style.display = 'none';
    document.getElementById('addMoreProgress').style.display = 'none';
    document.getElementById('addMoreUploadBtn').disabled = true;
    document.getElementById('addMoreSelectedCount').textContent = '0';
    document.getElementById('addMoreSelectedCountBadge').style.display = 'none';
    document.getElementById('addMoreUploadCount').textContent = '0';
    addMoreSelectedImages = [];
    
    // Show modal
    var addMoreModal = new bootstrap.Modal(document.getElementById('addMoreRequirementsModal'));
    addMoreModal.show();
}

    // NEW: Function to load view requirements files
    function loadViewRequirementsFiles(appId, folderName) {
      $.ajax({
        url: 'transaction.php',
        type: 'POST',
        data: {
          action: 'get_requirements_files',
          application_id: appId,
          folder_name: folderName
        },
        success: function(response) {
          try {
            const data = JSON.parse(response);
            const container = document.getElementById('viewRequirementsList');
            
            if (data.success) {
              displayViewFilesCompact(data.files);
            } else {
              container.innerHTML = '<div class="no-files">' + data.message + '</div>';
            }
          } catch (e) {
            console.error('Error parsing response:', e);
            document.getElementById('viewRequirementsList').innerHTML = '<div class="no-files">Error loading files. Please try again.</div>';
          }
        },
        error: function(xhr, status, error) {
          console.error('AJAX Error:', error);
          document.getElementById('viewRequirementsList').innerHTML = '<div class="no-files">Error loading files. Please check console for details.</div>';
        }
      });
    }

    // NEW: Function to display files in view modal
    function displayViewFilesCompact(files) {
      const container = document.getElementById('viewRequirementsList');
      
      if (files.length === 0) {
        container.innerHTML = '<div class="no-files">No files found in the requirements folder.</div>';
        return;
      }

      let html = '<div class="row g-3">';
      files.forEach(file => {
        const fileExtension = file.extension;
        const fileIcon = getFileIcon(fileExtension);
        const fileSize = formatFileSize(file.size);
        const fileUrl = file.url;
        const phpViewUrl = file.php_view_url;
        
        html += `
          <div class="col-lg-3 col-md-4 col-sm-6">
            <div class="card h-100">
              ${file.type === 'image' ? `
                <img src="${file.php_view_url}" class="card-img-top" alt="${file.name}" 
                     style="height: 150px; object-fit: cover; cursor: pointer;" 
                     onclick="viewFile('${file.name}', '${phpViewUrl}', '${file.type}')">
              ` : `
                <div class="text-center py-4">
                  <i class="${fileIcon} fa-4x"></i>
                </div>
              `}
              <div class="card-body">
                <h6 class="card-title small text-truncate" title="${file.name}">${file.name}</h6>
                <p class="card-text small text-muted">
                  <i class="fas fa-hdd"></i> ${fileSize}<br>
                  <i class="fas fa-calendar"></i> ${file.modified.split(' ')[0]}<br>
                  <span class="badge bg-secondary">${file.extension.toUpperCase()}</span>
                </p>
                <div class="d-grid gap-1">
                  ${file.type === 'image' ? `
                    <button class="btn btn-sm btn-outline-primary" onclick="viewFile('${file.name}', '${phpViewUrl}', '${file.type}')">
                      <i class="fas fa-eye"></i> View
                    </button>
                  ` : `
                    <button class="btn btn-sm btn-outline-primary" onclick="downloadFile('${fileUrl}', '${file.name}')">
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
      
      container.innerHTML = html;
    }

    // NEW: Function to add more requirements
    function addMoreRequirements(appId, folderName) {
      currentAddMoreAppId = appId;
      currentAddMoreFolderName = folderName;
      
      document.getElementById('addMoreAppId').textContent = appId;
      document.getElementById('addMoreFolderName').textContent = folderName;
      
      // Reset form
      document.getElementById('addMoreImagesInput').value = '';
      document.getElementById('addMoreSelectedImagesContainer').style.display = 'none';
      document.getElementById('addMoreSelectedImagesList').innerHTML = '';
      document.getElementById('addMoreUploadStatus').style.display = 'none';
      document.getElementById('addMoreProgress').style.display = 'none';
      document.getElementById('addMoreUploadBtn').disabled = true;
      document.getElementById('addMoreSelectedCount').textContent = '0';
      document.getElementById('addMoreSelectedCountBadge').style.display = 'none';
      document.getElementById('addMoreUploadCount').textContent = '0';
      addMoreSelectedImages = [];
      
      // Show modal
      var addMoreModal = new bootstrap.Modal(document.getElementById('addMoreRequirementsModal'));
      addMoreModal.show();
    }

    // NEW: Function to open add more requirements from view modal
    function openAddMoreRequirements() {
      // Close view modal
      const viewModal = bootstrap.Modal.getInstance(document.getElementById('viewRequirementsModal'));
      viewModal.hide();
      
      // Open add more modal
      setTimeout(() => {
        addMoreRequirements(currentViewAppId, currentViewFolderName);
      }, 500);
    }

    // NEW: Handle add more image selection
    document.getElementById('addMoreImagesInput').addEventListener('change', function(event) {
      const files = event.target.files;
      if (files.length === 0) return;
      
      // Add new files to selected images array
      Array.from(files).forEach(file => {
        // Check if file is an image
        if (!file.type.startsWith('image/')) {
          alert(`File "${file.name}" is not an image. Please select image files only.`);
          return;
        }
        
        // Check file size
        if (file.size > 10485760) {
          alert(`Image "${file.name}" is too large. Maximum size is 10MB.`);
          return;
        }
        
        // Add to selected images if not already present
        const existingIndex = addMoreSelectedImages.findIndex(img => img.name === file.name && img.size === file.size);
        if (existingIndex === -1) {
          addMoreSelectedImages.push(file);
        }
      });
      
      // Update preview
      updateAddMoreImagePreview();
      
      // Enable upload button if there are images
      document.getElementById('addMoreUploadBtn').disabled = addMoreSelectedImages.length === 0;
      
      // Clear the input to allow selecting the same files again
      event.target.value = '';
    });

    // NEW: Function to update add more image preview
    function updateAddMoreImagePreview() {
      const container = document.getElementById('addMoreSelectedImagesList');
      container.innerHTML = '';
      
      addMoreSelectedImages.forEach((file, index) => {
        const reader = new FileReader();
        reader.onload = function(e) {
          const imageItem = document.createElement('div');
          imageItem.className = 'selected-image-item';
          imageItem.innerHTML = `
            <img src="${e.target.result}" alt="${file.name}">
            <button type="button" class="remove-image-btn" onclick="removeAddMoreSelectedImage(${index})">
              <i class="fas fa-times"></i>
            </button>
          `;
          container.appendChild(imageItem);
        };
        reader.readAsDataURL(file);
      });
      
      // Update counts
      const selectedCount = addMoreSelectedImages.length;
      document.getElementById('addMoreSelectedCount').textContent = selectedCount;
      document.getElementById('addMoreUploadCount').textContent = selectedCount;
      
      if (selectedCount > 0) {
        document.getElementById('addMoreSelectedCountBadge').textContent = selectedCount;
        document.getElementById('addMoreSelectedCountBadge').style.display = 'inline-flex';
      } else {
        document.getElementById('addMoreSelectedCountBadge').style.display = 'none';
      }
      
      // Show/hide container
      document.getElementById('addMoreSelectedImagesContainer').style.display = selectedCount > 0 ? 'block' : 'none';
    }

    // NEW: Function to remove add more selected image
    function removeAddMoreSelectedImage(index) {
      addMoreSelectedImages.splice(index, 1);
      updateAddMoreImagePreview();
      document.getElementById('addMoreUploadBtn').disabled = addMoreSelectedImages.length === 0;
    }

    // NEW: Function to clear all add more selected images
    function clearAllAddMoreSelectedImages() {
      if (addMoreSelectedImages.length > 0) {
        if (confirm(`Are you sure you want to remove all ${addMoreSelectedImages.length} selected files?`)) {
          addMoreSelectedImages = [];
          updateAddMoreImagePreview();
          document.getElementById('addMoreUploadBtn').disabled = true;
        }
      }
    }

    // NEW: Function to upload add more images
    function uploadAddMoreImages() {
      if (addMoreSelectedImages.length === 0) {
        alert('Please select at least one image to add.');
        return;
      }

      // Show loading state
      const uploadBtn = document.getElementById('addMoreUploadBtn');
      uploadBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Adding...';
      uploadBtn.disabled = true;
      
      // Show progress bar
      document.getElementById('addMoreProgress').style.display = 'block';
      document.getElementById('addMoreProgressFill').style.width = '0%';
      document.getElementById('addMoreProgressFill').textContent = '0%';
      
      // Show status
      const statusDiv = document.getElementById('addMoreUploadStatus');
      statusDiv.style.display = 'block';
      statusDiv.className = 'upload-status info';
      statusDiv.innerHTML = `<div class="alert alert-info">Adding ${addMoreSelectedImages.length} image(s) to folder: <strong>${currentAddMoreFolderName}</strong>, please wait...</div>`;

      // Create FormData for AJAX upload
      const formData = new FormData();
      formData.append('action', 'upload_images');
      formData.append('application_id', currentAddMoreAppId);
      formData.append('folder_name', currentAddMoreFolderName);
      
      // Append all images
      addMoreSelectedImages.forEach(file => {
        formData.append('images[]', file);
      });

      // Simulate progress
      let progress = 0;
      const progressInterval = setInterval(() => {
        progress += 5;
        if (progress <= 90) {
          document.getElementById('addMoreProgressFill').style.width = progress + '%';
          document.getElementById('addMoreProgressFill').textContent = progress + '%';
        }
      }, 200);

      // Send AJAX request
      fetch('transaction.php', {
          method: 'POST',
          body: formData
      })
      .then(response => response.json())
      .then(data => {
        clearInterval(progressInterval);
        document.getElementById('addMoreProgressFill').style.width = '100%';
        document.getElementById('addMoreProgressFill').textContent = '100%';
        
        setTimeout(() => {
          if (data.success) {
            statusDiv.className = 'upload-status success';
            statusDiv.innerHTML = `<div class="alert alert-success">
              <strong>Success!</strong> ${data.message}<br>
              Images added: ${data.image_count}<br>
              Folder: ${data.folder_name}
            </div>`;
            
            // Reset form after successful upload
            setTimeout(() => {
              const modal = bootstrap.Modal.getInstance(document.getElementById('addMoreRequirementsModal'));
              modal.hide();
              setTimeout(() => {
                window.location.reload();
              }, 1000);
            }, 2000);
            
          } else {
            statusDiv.className = 'upload-status error';
            let errorHtml = `<div class="alert alert-danger"><strong>Error:</strong> ${data.message}`;
            if (data.error_messages && data.error_messages.length > 0) {
              errorHtml += '<ul class="mb-0">';
              data.error_messages.forEach(error => {
                errorHtml += `<li>${error}</li>`;
              });
              errorHtml += '</ul>';
            }
            errorHtml += '</div>';
            statusDiv.innerHTML = errorHtml;
            
            // Reset button
            uploadBtn.innerHTML = '<i class="fas fa-upload"></i> Add Images (<span id="addMoreUploadCount">0</span>)';
            uploadBtn.disabled = false;
          }
        }, 500);
      })
      .catch(error => {
        clearInterval(progressInterval);
        console.error('Error:', error);
        statusDiv.className = 'upload-status error';
        statusDiv.innerHTML = `<div class="alert alert-danger">
          <strong>Network Error:</strong> Failed to add images. Please check your connection and try again.
        </div>`;
        
        // Reset button
        uploadBtn.innerHTML = '<i class="fas fa-upload"></i> Add Images (<span id="addMoreUploadCount">0</span>)';
        uploadBtn.disabled = false;
      });
    }

    // Function to show message in modal
    function showMessage(message) {
      document.getElementById('messageContent').textContent = message;
    }

    // Function to open update modal
    function openUpdateModal(appId, folderName, message) {
      document.getElementById('updateAppId').textContent = appId;
      document.getElementById('updateFolderName').textContent = folderName;
      
      // Store current application info
      currentUpdateAppId = appId;
      currentUpdateFolderName = folderName;
      
      // Show admin message if exists
      const adminMessageContainer = document.getElementById('adminMessageContainer');
      const adminMessageContent = document.getElementById('adminMessageContent');
      
      if (message && message.trim() !== '') {
        adminMessageContent.textContent = message;
        adminMessageContainer.style.display = 'block';
      } else {
        adminMessageContainer.style.display = 'none';
      }
      
      // Reset form
      document.getElementById('updateImagesInput').value = '';
      document.getElementById('updateSelectedImagesContainer').style.display = 'none';
      document.getElementById('updateSelectedImagesList').innerHTML = '';
      document.getElementById('updateImagesStatus').style.display = 'none';
      document.getElementById('updateImagesProgress').style.display = 'none';
      document.getElementById('updateImagesBtn').disabled = true;
      updateSelectedImages = [];
      
      // Load current requirements
      loadUpdateRequirementsFiles(appId, folderName);
      
      // Show modal
      var updateModal = new bootstrap.Modal(document.getElementById('updateRequirementsModal'));
      updateModal.show();
    }

    // Function to load requirements files for update modal
    function loadUpdateRequirementsFiles(appId, folderName) {
      if (!folderName) {
        document.getElementById('updateRequirementsList').innerHTML = '<div class="no-files">No requirements folder found for this application.</div>';
        return;
      }

      $.ajax({
        url: 'transaction.php',
        type: 'POST',
        data: {
          action: 'get_requirements_files',
          application_id: appId,
          folder_name: folderName
        },
        success: function(response) {
          try {
            const data = JSON.parse(response);
            
            if (data.success) {
              displayUpdateFilesCompact(data.files);
            } else {
              document.getElementById('updateRequirementsList').innerHTML = '<div class="no-files">' + data.message + '</div>';
            }
          } catch (e) {
            console.error('Error parsing response:', e);
            document.getElementById('updateRequirementsList').innerHTML = '<div class="no-files">Error loading files. Please try again.</div>';
          }
        },
        error: function(xhr, status, error) {
          console.error('AJAX Error:', error);
          document.getElementById('updateRequirementsList').innerHTML = '<div class="no-files">Error loading files. Please check console for details.</div>';
        }
      });
    }

    // Function to display files in update modal
    function displayUpdateFilesCompact(files) {
      const container = document.getElementById('updateRequirementsList');
      
      if (files.length === 0) {
        container.innerHTML = '<div class="no-files">No files found in the requirements folder.</div>';
        return;
      }

      let html = '';
      files.forEach(file => {
        const fileExtension = file.extension;
        const fileIcon = getFileIcon(fileExtension);
        const fileSize = formatFileSize(file.size);
        const fileUrl = file.url;
        const phpViewUrl = file.php_view_url;
        
        html += `
          <div class="file-item-compact">
            <div class="file-icon-compact">
              <i class="${fileIcon}"></i>
            </div>
            <div class="file-info-compact">
              <div class="file-name-compact" title="${file.name}">${file.name}</div>
              <div class="file-meta-compact">${fileSize}</div>
            </div>
            <div class="file-actions-compact">
              <button class="btn btn-info btn-compact" onclick="viewFile('${file.name}', '${phpViewUrl}', '${file.type}')" title="View File">
                <i class="fas fa-eye"></i>
              </button>
              <button class="btn btn-success btn-compact" onclick="downloadFile('${fileUrl}', '${file.name}')" title="Download File">
                <i class="fas fa-download"></i>
              </button>
            </div>
          </div>
        `;
      });
      
      container.innerHTML = html;
    }

    // Function to handle update image selection
    function handleUpdateImageSelection(files) {
      if (files.length === 0) return;
      
      // Add new files to selected images array
      Array.from(files).forEach(file => {
        // Check if file is an image
        if (!file.type.startsWith('image/')) {
          alert(`File "${file.name}" is not an image. Please select image files only.`);
          return;
        }
        
        // Check file size
        if (file.size > 10485760) {
          alert(`Image "${file.name}" is too large. Maximum size is 10MB.`);
          return;
        }
        
        // Add to selected images if not already present
        const existingIndex = updateSelectedImages.findIndex(img => img.name === file.name && img.size === file.size);
        if (existingIndex === -1) {
          updateSelectedImages.push(file);
        }
      });
      
      // Update preview
      updateUpdateImagePreview();
      
      // Enable upload button if there are images
      document.getElementById('updateImagesBtn').disabled = updateSelectedImages.length === 0;
    }

    // Function to update update image preview
    function updateUpdateImagePreview() {
      const container = document.getElementById('updateSelectedImagesList');
      container.innerHTML = '';
      
      updateSelectedImages.forEach((file, index) => {
        const reader = new FileReader();
        reader.onload = function(e) {
          const imageItem = document.createElement('div');
          imageItem.className = 'selected-image-item';
          imageItem.innerHTML = `
            <img src="${e.target.result}" alt="${file.name}">
            <button type="button" class="remove-image-btn" onclick="removeUpdateSelectedImage(${index})">
              <i class="fas fa-times"></i>
            </button>
          `;
          container.appendChild(imageItem);
        };
        reader.readAsDataURL(file);
      });
      
      // Show/hide container
      document.getElementById('updateSelectedImagesContainer').style.display = updateSelectedImages.length > 0 ? 'block' : 'none';
    }

    // Function to remove update selected image
    function removeUpdateSelectedImage(index) {
      updateSelectedImages.splice(index, 1);
      updateUpdateImagePreview();
      document.getElementById('updateImagesBtn').disabled = updateSelectedImages.length === 0;
    }

    // Function to upload update selected images
    function uploadUpdateSelectedImages() {
      if (updateSelectedImages.length === 0) {
        alert('Please select at least one image to add.');
        return;
      }

      // Show loading state
      const uploadBtn = document.getElementById('updateImagesBtn');
      uploadBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Adding...';
      uploadBtn.disabled = true;
      
      // Show progress bar
      document.getElementById('updateImagesProgress').style.display = 'block';
      document.getElementById('updateImagesProgressFill').style.width = '0%';
      document.getElementById('updateImagesProgressFill').textContent = '0%';
      
      // Show status
      const statusDiv = document.getElementById('updateImagesStatus');
      statusDiv.style.display = 'block';
      statusDiv.className = 'upload-status info';
      statusDiv.innerHTML = `<div class="alert alert-info">Adding ${updateSelectedImages.length} image(s) to folder: <strong>${currentUpdateFolderName}</strong>, please wait...</div>`;

      // Create FormData for AJAX upload
      const formData = new FormData();
      formData.append('action', 'upload_images');
      formData.append('application_id', currentUpdateAppId);
      formData.append('folder_name', currentUpdateFolderName);
      
      // Append all images
      updateSelectedImages.forEach(file => {
        formData.append('images[]', file);
      });

      // Simulate progress
      let progress = 0;
      const progressInterval = setInterval(() => {
        progress += 5;
        if (progress <= 90) {
          document.getElementById('updateImagesProgressFill').style.width = progress + '%';
          document.getElementById('updateImagesProgressFill').textContent = progress + '%';
        }
      }, 200);

      // Send AJAX request
      fetch('transaction.php', {
          method: 'POST',
          body: formData
      })
      .then(response => response.json())
      .then(data => {
        clearInterval(progressInterval);
        document.getElementById('updateImagesProgressFill').style.width = '100%';
        document.getElementById('updateImagesProgressFill').textContent = '100%';
        
        setTimeout(() => {
          if (data.success) {
            statusDiv.className = 'upload-status success';
            statusDiv.innerHTML = `<div class="alert alert-success">
              <strong>Success!</strong> ${data.message}<br>
              Images added: ${data.image_count}<br>
              Folder: ${data.folder_name}
            </div>`;
            
            // Reset form after successful upload
            setTimeout(() => {
              const modal = bootstrap.Modal.getInstance(document.getElementById('updateRequirementsModal'));
              modal.hide();
              setTimeout(() => {
                window.location.reload();
              }, 1000);
            }, 2000);
            
          } else {
            statusDiv.className = 'upload-status error';
            let errorHtml = `<div class="alert alert-danger"><strong>Error:</strong> ${data.message}`;
            if (data.error_messages && data.error_messages.length > 0) {
              errorHtml += '<ul class="mb-0">';
              data.error_messages.forEach(error => {
                errorHtml += `<li>${error}</li>`;
              });
              errorHtml += '</ul>';
            }
            errorHtml += '</div>';
            statusDiv.innerHTML = errorHtml;
            
            // Reset button
            uploadBtn.innerHTML = 'Add Images';
            uploadBtn.disabled = false;
          }
        }, 500);
      })
      .catch(error => {
        clearInterval(progressInterval);
        console.error('Error:', error);
        statusDiv.className = 'upload-status error';
        statusDiv.innerHTML = `<div class="alert alert-danger">
          <strong>Network Error:</strong> Failed to add images. Please check your connection and try again.
        </div>`;
        
        // Reset button
        uploadBtn.innerHTML = 'Add Images';
        uploadBtn.disabled = false;
      });
    }

    // Submit Requirements Modal Functionality
    const selectApplicationSection = document.getElementById('selectApplicationSection');
    const createFolderSection = document.getElementById('createFolderSection');
    const uploadSection = document.getElementById('uploadSection');
    const nextToFolderBtn = document.getElementById('nextToFolderBtn');
    const createFolderBtn = document.getElementById('createFolderBtn');
    const nextToUploadBtn = document.getElementById('nextToUploadBtn');
    const skipToUploadBtn = document.getElementById('skipToUploadBtn');
    const submitBtn = document.getElementById('submitBtn');
    const backToAppBtn = document.getElementById('backToAppBtn');
    const backToFolderBtn = document.getElementById('backToFolderBtn');
    const folderCreatedStatus = document.getElementById('folderCreatedStatus');
    const folderStatus = document.getElementById('folderStatus');
    const folderNameInput = document.getElementById('folderName');
    const existingFolderNotice = document.getElementById('existingFolderNotice');
    const skipFolderSection = document.getElementById('skipFolderSection');
    const folderCreationInputs = document.getElementById('folderCreationInputs');
    const folderInstructions = document.getElementById('folderInstructions');
    const uploadInstructions = document.getElementById('uploadInstructions');

    let selectedApplicationId = null;
    let existingFolderName = '';

    // Application selection
    document.querySelectorAll('.application-option').forEach(option => {
      option.addEventListener('click', function() {
        document.querySelectorAll('.application-option').forEach(opt => {
          opt.classList.remove('selected');
        });
        this.classList.add('selected');
        const radio = this.querySelector('input[type="radio"]');
        radio.checked = true;
        
        selectedApplicationId = this.getAttribute('data-app-id');
        existingFolderName = this.getAttribute('data-existing-folder');
        
        // Reset form state
        folderNameInput.value = '';
        folderCreatedStatus.style.display = 'none';
        nextToUploadBtn.style.display = 'none';
        skipFolderSection.style.display = 'none';
        folderCreationInputs.style.display = 'block';
        folderStatus.innerHTML = '';
        
        // Reset upload section
        document.getElementById('submitImagesInput').value = '';
        document.getElementById('submitSelectedImagesContainer').style.display = 'none';
        document.getElementById('submitSelectedImagesList').innerHTML = '';
        document.getElementById('submitImagesStatus').style.display = 'none';
        document.getElementById('submitImagesProgress').style.display = 'none';
        document.getElementById('selectedCount').textContent = '0';
        document.getElementById('selectedCountBadge').style.display = 'none';
        submitSelectedImages = [];
      });
    });

    // Next to folder creation
    nextToFolderBtn.addEventListener('click', function() {
      const selectedApp = document.querySelector('input[name="application_id"]:checked');
      if (!selectedApp) {
        alert('Please select an application first.');
        return;
      }
      
      selectApplicationSection.style.display = 'none';
      createFolderSection.style.display = 'block';
      backToAppBtn.style.display = 'inline-block';
      
      // Show existing folder notice if applicable
      if (existingFolderName) {
        existingFolderNotice.style.display = 'block';
        document.getElementById('existingFolderName').textContent = existingFolderName;
        folderInstructions.innerHTML = 'This application already has a folder. You can add more files to the existing folder.';
        folderNameInput.placeholder = 'Leave empty to use existing folder: ' + existingFolderName;
        
        // Hide folder creation inputs and show skip section
        folderCreationInputs.style.display = 'none';
        skipFolderSection.style.display = 'block';
        document.getElementById('skipFolderName').textContent = existingFolderName;
        currentFolderName = existingFolderName;
        currentSubmitAppId = selectedApp.value;
        currentSubmitFolderName = existingFolderName;
        
      } else {
        existingFolderNotice.style.display = 'none';
        skipFolderSection.style.display = 'none';
        folderCreationInputs.style.display = 'block';
        folderInstructions.innerHTML = 'Enter a folder name for your requirements. Click "Create Folder Now" to create the folder immediately.';
        folderNameInput.placeholder = 'e.g., Project_Alpha_Requirements';
      }
    });

    // Skip to upload when existing folder
    skipToUploadBtn.addEventListener('click', function() {
      createFolderSection.style.display = 'none';
      uploadSection.style.display = 'block';
      backToAppBtn.style.display = 'none';
      backToFolderBtn.style.display = 'inline-block';
      submitBtn.style.display = 'inline-block';
      
      // Set application info in upload section
      document.getElementById('uploadAppId').textContent = currentSubmitAppId;
      document.getElementById('uploadFolderName').textContent = currentSubmitFolderName;
      
      uploadInstructions.innerHTML = 'Existing folder ready! Select images to add to: <strong>' + currentSubmitFolderName + '</strong>';
    });

    // Create folder immediately
    createFolderBtn.addEventListener('click', function() {
      const selectedApp = document.querySelector('input[name="application_id"]:checked');
      if (!selectedApp) {
        alert('Please select an application first.');
        return;
      }

      const folderName = folderNameInput.value.trim();
      const applicationId = selectedApp.value;

      // Show loading state
      createFolderBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Creating...';
      createFolderBtn.disabled = true;

      // Create form data
      const formData = new FormData();
      formData.append('action', 'create_folder');
      formData.append('application_id', applicationId);
      formData.append('folder_name', folderName);

      // Send AJAX request
      fetch('transaction.php', {
          method: 'POST',
          body: formData
      })
      .then(response => response.json())
      .then(data => {
          if (data.success) {
              // Folder created successfully
              currentFolderName = data.folder_name;
              currentSubmitAppId = applicationId;
              currentSubmitFolderName = data.folder_name;
              
              // Show success status
              document.getElementById('createdFolderName').textContent = data.folder_name;
              document.getElementById('createdFolderPath').textContent = data.folder_path;
              folderCreatedStatus.style.display = 'block';
              
              // Show next button
              nextToUploadBtn.style.display = 'inline-block';
              
              folderStatus.innerHTML = `
                  <div class="alert alert-success mt-2">
                      <strong>Success!</strong> ${data.message}
                  </div>
              `;
              
              if (data.folder_exists) {
                  uploadInstructions.innerHTML = 'Existing folder found! Select images to add to the existing folder.';
              } else {
                  uploadInstructions.innerHTML = 'New folder created successfully! Select images to upload.';
              }
          } else {
              folderStatus.innerHTML = `
                  <div class="alert alert-danger mt-2">
                      <strong>Error:</strong> ${data.message}
                  </div>
              `;
          }
      })
      .catch(error => {
          folderStatus.innerHTML = `
              <div class="alert alert-danger mt-2">
                  <strong>Error:</strong> Failed to create folder. Please try again.
              </div>
          `;
          console.error('Error:', error);
      })
      .finally(() => {
          // Reset button state
          createFolderBtn.innerHTML = 'Create Folder Now';
          createFolderBtn.disabled = false;
      });
    });

    // Next to upload section
    nextToUploadBtn.addEventListener('click', function() {
      createFolderSection.style.display = 'none';
      uploadSection.style.display = 'block';
      backToAppBtn.style.display = 'none';
      backToFolderBtn.style.display = 'inline-block';
      submitBtn.style.display = 'inline-block';
      
      // Set application info in upload section
      document.getElementById('uploadAppId').textContent = currentSubmitAppId;
      document.getElementById('uploadFolderName').textContent = currentSubmitFolderName;
      
      if (existingFolderName) {
        uploadInstructions.innerHTML = 'Existing folder ready! Select images to add to: <strong>' + currentSubmitFolderName + '</strong>';
      } else {
        uploadInstructions.innerHTML = 'New folder created! Select images to upload to: <strong>' + currentSubmitFolderName + '</strong>';
      }
    });

    // Back to application selection
    function backToApplication() {
      createFolderSection.style.display = 'none';
      selectApplicationSection.style.display = 'block';
      backToAppBtn.style.display = 'none';
      uploadSection.style.display = 'none';
      submitBtn.style.display = 'none';
      folderCreatedStatus.style.display = 'none';
      nextToUploadBtn.style.display = 'none';
      skipFolderSection.style.display = 'none';
      folderCreationInputs.style.display = 'block';
      folderStatus.innerHTML = '';
      folderNameInput.value = '';
      existingFolderNotice.style.display = 'none';
      
      // Reset upload section
      document.getElementById('submitImagesInput').value = '';
      document.getElementById('submitSelectedImagesContainer').style.display = 'none';
      document.getElementById('submitSelectedImagesList').innerHTML = '';
      document.getElementById('submitImagesStatus').style.display = 'none';
      document.getElementById('submitImagesProgress').style.display = 'none';
      document.getElementById('selectedCount').textContent = '0';
      document.getElementById('selectedCountBadge').style.display = 'none';
      submitSelectedImages = [];
    }

    // Back to folder creation
    function backToFolder() {
      uploadSection.style.display = 'none';
      createFolderSection.style.display = 'block';
      backToFolderBtn.style.display = 'none';
      backToAppBtn.style.display = 'inline-block';
      submitBtn.style.display = 'none';
      
      // Reset upload section
      document.getElementById('submitImagesInput').value = '';
      document.getElementById('submitSelectedImagesContainer').style.display = 'none';
      document.getElementById('submitSelectedImagesList').innerHTML = '';
      document.getElementById('submitImagesStatus').style.display = 'none';
      document.getElementById('submitImagesProgress').style.display = 'none';
      document.getElementById('selectedCount').textContent = '0';
      document.getElementById('selectedCountBadge').style.display = 'none';
      submitSelectedImages = [];
    }

    // Function to handle submit image selection
    function handleSubmitImageSelection(files) {
      if (files.length === 0) return;
      
      // Add new files to selected images array
      Array.from(files).forEach(file => {
        // Check if file is an image
        if (!file.type.startsWith('image/')) {
          alert(`File "${file.name}" is not an image. Please select image files only.`);
          return;
        }
        
        // Check file size
        if (file.size > 10485760) {
          alert(`Image "${file.name}" is too large. Maximum size is 10MB.`);
          return;
        }
        
        // Add to selected images if not already present
        const existingIndex = submitSelectedImages.findIndex(img => img.name === file.name && img.size === file.size);
        if (existingIndex === -1) {
          submitSelectedImages.push(file);
        }
      });
      
      // Update preview
      updateSubmitImagePreview();
      
      // Enable submit button if there are images
      document.getElementById('submitBtn').disabled = submitSelectedImages.length === 0;
      
      // Clear the input to allow selecting the same files again
      document.getElementById('submitImagesInput').value = '';
    }

    // Function to update submit image preview
    function updateSubmitImagePreview() {
      const container = document.getElementById('submitSelectedImagesList');
      container.innerHTML = '';
      
      submitSelectedImages.forEach((file, index) => {
        const reader = new FileReader();
        reader.onload = function(e) {
          const imageItem = document.createElement('div');
          imageItem.className = 'selected-image-item';
          imageItem.innerHTML = `
            <img src="${e.target.result}" alt="${file.name}">
            <button type="button" class="remove-image-btn" onclick="removeSubmitSelectedImage(${index})">
              <i class="fas fa-times"></i>
            </button>
          `;
          container.appendChild(imageItem);
        };
        reader.readAsDataURL(file);
      });
      
      // Update counts
      const selectedCount = submitSelectedImages.length;
      document.getElementById('selectedCount').textContent = selectedCount;
      
      if (selectedCount > 0) {
        document.getElementById('selectedCountBadge').textContent = selectedCount;
        document.getElementById('selectedCountBadge').style.display = 'inline-flex';
      } else {
        document.getElementById('selectedCountBadge').style.display = 'none';
      }
      
      // Show/hide container
      document.getElementById('submitSelectedImagesContainer').style.display = selectedCount > 0 ? 'block' : 'none';
    }

    // Function to remove submit selected image
    function removeSubmitSelectedImage(index) {
      submitSelectedImages.splice(index, 1);
      updateSubmitImagePreview();
      document.getElementById('submitBtn').disabled = submitSelectedImages.length === 0;
    }

    // Function to clear all selected images
    function clearAllSelectedImages() {
      if (submitSelectedImages.length > 0) {
        if (confirm(`Are you sure you want to remove all ${submitSelectedImages.length} selected files?`)) {
          submitSelectedImages = [];
          updateSubmitImagePreview();
          document.getElementById('submitBtn').disabled = true;
        }
      }
    }

    // Function to upload submit selected images
    function uploadSubmitSelectedImages() {
      if (submitSelectedImages.length === 0) {
        alert('Please select at least one image to upload.');
        return;
      }

      // Show loading state
      const submitBtn = document.getElementById('submitBtn');
      submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Uploading...';
      submitBtn.disabled = true;
      backToFolderBtn.disabled = true;
      
      // Show progress bar
      document.getElementById('submitImagesProgress').style.display = 'block';
      document.getElementById('submitImagesProgressFill').style.width = '0%';
      document.getElementById('submitImagesProgressFill').textContent = '0%';
      
      // Show status
      const statusDiv = document.getElementById('submitImagesStatus');
      statusDiv.style.display = 'block';
      statusDiv.className = 'upload-status info';
      statusDiv.innerHTML = `<div class="alert alert-info">Uploading ${submitSelectedImages.length} image(s) to folder: <strong>${currentSubmitFolderName}</strong>, please wait...</div>`;

      // Create FormData for AJAX upload
      const formData = new FormData();
      formData.append('action', 'upload_images');
      formData.append('application_id', currentSubmitAppId);
      formData.append('folder_name', currentSubmitFolderName);
      
      // Append all images
      submitSelectedImages.forEach(file => {
        formData.append('images[]', file);
      });

      // Simulate progress
      let progress = 0;
      const progressInterval = setInterval(() => {
        progress += 5;
        if (progress <= 90) {
          document.getElementById('submitImagesProgressFill').style.width = progress + '%';
          document.getElementById('submitImagesProgressFill').textContent = progress + '%';
        }
      }, 200);

      // Send AJAX request
      fetch('transaction.php', {
          method: 'POST',
          body: formData
      })
      .then(response => response.json())
      .then(data => {
        clearInterval(progressInterval);
        document.getElementById('submitImagesProgressFill').style.width = '100%';
        document.getElementById('submitImagesProgressFill').textContent = '100%';
        
        setTimeout(() => {
          if (data.success) {
            statusDiv.className = 'upload-status success';
            statusDiv.innerHTML = `<div class="alert alert-success">
              <strong>Success!</strong> ${data.message}<br>
              Images uploaded: ${data.image_count}<br>
              Folder: ${data.folder_name}
            </div>`;
            
            // Reset form after successful upload
            setTimeout(() => {
              const modal = bootstrap.Modal.getInstance(document.getElementById('requirementsModal'));
              modal.hide();
              setTimeout(() => {
                window.location.reload();
              }, 1000);
            }, 2000);
            
          } else {
            statusDiv.className = 'upload-status error';
            let errorHtml = `<div class="alert alert-danger"><strong>Error:</strong> ${data.message}`;
            if (data.error_messages && data.error_messages.length > 0) {
              errorHtml += '<ul class="mb-0">';
              data.error_messages.forEach(error => {
                errorHtml += `<li>${error}</li>`;
              });
              errorHtml += '</ul>';
            }
            errorHtml += '</div>';
            statusDiv.innerHTML = errorHtml;
            
            // Reset button
            submitBtn.innerHTML = 'Submit Requirements';
            submitBtn.disabled = false;
            backToFolderBtn.disabled = false;
          }
        }, 500);
      })
      .catch(error => {
        clearInterval(progressInterval);
        console.error('Error:', error);
        statusDiv.className = 'upload-status error';
        statusDiv.innerHTML = `<div class="alert alert-danger">
          <strong>Network Error:</strong> Failed to upload images. Please check your connection and try again.
        </div>`;
        
        // Reset button
        submitBtn.innerHTML = 'Submit Requirements';
        submitBtn.disabled = false;
        backToFolderBtn.disabled = false;
      });
    }

    // Utility function to get file icon based on extension
    function getFileIcon(extension) {
      switch(extension) {
        case 'pdf':
          return 'fas fa-file-pdf text-danger';
        case 'doc':
        case 'docx':
          return 'fas fa-file-word text-primary';
        case 'xls':
        case 'xlsx':
          return 'fas fa-file-excel text-success';
        case 'ppt':
        case 'pptx':
          return 'fas fa-file-powerpoint text-warning';
        case 'jpg':
        case 'jpeg':
        case 'png':
        case 'gif':
        case 'bmp':
        case 'webp':
        case 'jfif':
          return 'fas fa-file-image text-info';
        case 'txt':
          return 'fas fa-file-alt text-secondary';
        default:
          return 'fas fa-file text-secondary';
      }
    }

    // Utility function to format file size
    function formatFileSize(bytes) {
      if (bytes === 0) return '0 Bytes';
      const k = 1024;
      const sizes = ['Bytes', 'KB', 'MB', 'GB'];
      const i = Math.floor(Math.log(bytes) / Math.log(k));
      return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    // Function to view file in modal
    function viewFile(fileName, fileUrl, fileType) {
      if (fileType === 'image') {
        // For images, use the image viewer modal
        document.getElementById('modalImageView').src = fileUrl;
        document.getElementById('imageViewerTitle').textContent = 'Viewing: ' + fileName;
        document.getElementById('downloadImageBtn').href = fileUrl;
        document.getElementById('downloadImageBtn').download = fileName;
        
        // Reset zoom state
        document.getElementById('modalImageView').classList.remove('zoomed');
        
        // Show image viewer modal
        var imageModal = new bootstrap.Modal(document.getElementById('imageViewerModal'));
        imageModal.show();
      } else {
        // For non-image files, open in new tab or download
        window.open(fileUrl, '_blank');
      }
    }

    // Function to zoom image in viewer
    function zoomImage() {
      const image = document.getElementById('modalImageView');
      image.classList.toggle('zoomed');
    }

    // Function to download file
    function downloadFile(fileUrl, fileName) {
      // Create a temporary link to trigger download
      const link = document.createElement('a');
      link.href = fileUrl;
      link.download = fileName;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
    }

    // Initialize tooltips
    document.addEventListener('DOMContentLoaded', function() {
      var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
      var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
      });
    });

    // Auto-hide notifications after 5 seconds
    document.addEventListener('DOMContentLoaded', function() {
      const notifications = document.querySelectorAll('.notification');
      notifications.forEach(notification => {
        setTimeout(() => {
          notification.classList.add('hidden');
          setTimeout(() => {
            if (notification.parentNode) {
              notification.parentNode.removeChild(notification);
            }
          }, 500);
        }, 5000);
      });
    });

    // Handle modal cleanup when closed
    document.addEventListener('hidden.bs.modal', function (event) {
      // Reset submit requirements modal
      if (event.target.id === 'requirementsModal') {
        backToApplication();
      }
      
      // Reset update requirements modal
      if (event.target.id === 'updateRequirementsModal') {
        document.getElementById('updateImagesInput').value = '';
        document.getElementById('updateSelectedImagesContainer').style.display = 'none';
        document.getElementById('updateSelectedImagesList').innerHTML = '';
        document.getElementById('updateImagesStatus').style.display = 'none';
        document.getElementById('updateImagesProgress').style.display = 'none';
        document.getElementById('updateImagesBtn').disabled = true;
        updateSelectedImages = [];
      }
      
      // Reset image viewer modal
      if (event.target.id === 'imageViewerModal') {
        document.getElementById('modalImageView').src = '';
        document.getElementById('modalImageView').classList.remove('zoomed');
      }
      
      // NEW: Reset add more requirements modal
      if (event.target.id === 'addMoreRequirementsModal') {
        document.getElementById('addMoreImagesInput').value = '';
        document.getElementById('addMoreSelectedImagesContainer').style.display = 'none';
        document.getElementById('addMoreSelectedImagesList').innerHTML = '';
        document.getElementById('addMoreUploadStatus').style.display = 'none';
        document.getElementById('addMoreProgress').style.display = 'none';
        document.getElementById('addMoreUploadBtn').disabled = true;
        document.getElementById('addMoreSelectedCount').textContent = '0';
        document.getElementById('addMoreSelectedCountBadge').style.display = 'none';
        document.getElementById('addMoreUploadCount').textContent = '0';
        addMoreSelectedImages = [];
      }
    });

    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
      // Escape key to close modals
      if (e.key === 'Escape') {
        const openModals = document.querySelectorAll('.modal.show');
        openModals.forEach(modal => {
          const modalInstance = bootstrap.Modal.getInstance(modal);
          if (modalInstance) {
            modalInstance.hide();
          }
        });
      }
    });

    // Prevent form submission on enter key in modals
    document.querySelectorAll('.modal input').forEach(input => {
      input.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
          e.preventDefault();
        }
      });
    });

    // Image viewer modal click to close
    document.getElementById('imageViewerModal').addEventListener('click', function(e) {
      if (e.target === this) {
        const modal = bootstrap.Modal.getInstance(this);
        modal.hide();
      }
    });

    // Handle window resize for image viewer
    window.addEventListener('resize', function() {
      const imageViewerModal = document.getElementById('imageViewerModal');
      if (imageViewerModal.classList.contains('show')) {
        const image = document.getElementById('modalImageView');
        image.classList.remove('zoomed');
      }
    });

    console.log('Transaction page JavaScript loaded successfully');
  </script>

</body>
</html>