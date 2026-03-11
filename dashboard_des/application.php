<?php
session_start();
include '../database/dbcon.php'; // Adjust path if needed

if (!isset($_SESSION['user_id']) ) {
    header("Location:login.php ");
    exit();
}

// DELETE FUNCTION (kapag may id sa GET, ide-delete agad)
if (isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    $sql = "DELETE FROM tbl_application WHERE application_id = $id";
    if (mysqli_query($conn, $sql)) {
        header("Location: application.php?msg=deleted");
        exit();
    } else {
        echo "Error deleting record: " . mysqli_error($conn);
    }
}

// Handle Application Approval with NEW FIELDS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_application'])) {
    $application_id = mysqli_real_escape_string($conn, $_POST['application_id']);
    $bpermit_no = mysqli_real_escape_string($conn, $_POST['bpermit_no']);
    $permit_name = mysqli_real_escape_string($conn, $_POST['permit_name']);
    $visit_schedule = mysqli_real_escape_string($conn, $_POST['visit_schedule']);

    $message = mysqli_real_escape_string($conn, $_POST['message']);
    
    // Validate required fields
    if (empty($visit_schedule) ) {
        echo "Error: All fields Visit Schedule are required.";
        exit();
    }
    
    // Check if unified_status is approved
    $check_sql = "SELECT unified_status FROM tbl_application WHERE application_id = '$application_id'";
    $result = mysqli_query($conn, $check_sql);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        
        // Check if unified_status is approved
        if ($row['unified_status'] === 'approved') {
            
            // Update application status to fully approved WITH NEW FIELDS
            $update_sql = "UPDATE tbl_application SET 
                          application_status = 'approved', 
                          visit_schedule = '$visit_schedule',
                         
                          message = '$message'
                          WHERE application_id = '$application_id'";
            
            if (mysqli_query($conn, $update_sql)) {
                // Transfer data from tbl_pendingpermits to the appropriate permit table
                // ... existing transfer code ...
                
                header("Location: application.php?msg=approved");
                exit();
            } else {
                echo "Error approving application: " . mysqli_error($conn);
            }
        } else {
            echo "Cannot approve application. Unified Status must be approved first.";
        }
    }
}

// Handle Individual File Download
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'download_file') {
    $file_path = mysqli_real_escape_string($conn, $_POST['file_path']);
    $file_name = mysqli_real_escape_string($conn, $_POST['file_name']);
    
    $full_path = $_SERVER['DOCUMENT_ROOT'] . '/des_ts/des_tracking/' . $file_path;
    
    if (file_exists($full_path)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $file_name . '"');
        header('Content-Transfer-Encoding: binary');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($full_path));
        readfile($full_path);
        exit();
    } else {
        echo json_encode(['success' => false, 'message' => 'File not found']);
        exit();
    }
}

// Handle Image Viewing via PHP - IMPROVED VERSION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'view_image') {
    $image_path = mysqli_real_escape_string($conn, $_POST['image_path']);
    
    // Remove any '../' for security
    $image_path = str_replace('../', '', $image_path);
    
    // Construct full path
    $full_path = $_SERVER['DOCUMENT_ROOT'] . '/des_ts/des_tracking/' . $image_path;
    
    // Check if file exists and is an image
    if (file_exists($full_path) && is_file($full_path)) {
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'jfif'];
        $file_extension = strtolower(pathinfo($full_path, PATHINFO_EXTENSION));
        
        if (in_array($file_extension, $allowed_types)) {
            // Get image info and output
            $image_info = getimagesize($full_path);
            if ($image_info !== false) {
                header('Content-Type: ' . $image_info['mime']);
                header('Content-Length: ' . filesize($full_path));
                readfile($full_path);
                exit();
            }
        }
    }
    
    // Return error image if file not found or invalid
    header('Content-Type: image/svg+xml');
    echo '<svg width="400" height="300" xmlns="http://www.w3.org/2000/svg">
        <rect width="400" height="300" fill="#f8f9fa"/>
        <text x="200" y="150" text-anchor="middle" font-size="16" fill="#6c757d">Image not found</text>
    </svg>';
    exit();
}

// Handle Folder Download (ZIP format for direct download)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'download_folder') {
    $folder_name = mysqli_real_escape_string($conn, $_POST['folder_name']);
    
    // Setup path to requirements folder
    $base_path = $_SERVER['DOCUMENT_ROOT'] . '/des_ts/des_tracking/client/requirements_uploads/';
    $folder_path = $base_path . $folder_name . '/';
    
    if (!is_dir($folder_path)) {
        echo json_encode(['success' => false, 'message' => 'Folder not found']);
        exit();
    }
    
    // Create zip file
    $zip = new ZipArchive();
    $zip_filename = $folder_name . '_requirements.zip';
    $zip_filepath = $base_path . $zip_filename;
    
    if ($zip->open($zip_filepath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($folder_path),
            RecursiveIteratorIterator::LEAVES_ONLY
        );
        
        foreach ($files as $name => $file) {
            if (!$file->isDir()) {
                $file_path = $file->getRealPath();
                $relative_path = substr($file_path, strlen($folder_path));
                $zip->addFile($file_path, $relative_path);
            }
        }
        
        $zip->close();
        
        // Send zip file to browser
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zip_filename . '"');
        header('Content-Length: ' . filesize($zip_filepath));
        header('Content-Transfer-Encoding: binary');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        readfile($zip_filepath);
        
        // Delete zip file after download
        unlink($zip_filepath);
        exit();
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to create zip file']);
        exit();
    }
}

// Handle AJAX request for requirements files - IMPROVED VERSION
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
                
                // Use direct URL for images instead of PHP handler
                $file_url = '../client/requirements_uploads/' . $folder_name . '/' . $file;
                $php_view_url = 'application.php?action=view_image&image_path=client/requirements_uploads/' . $folder_name . '/' . $file;
                
                $files[] = [
                    'name' => $file,
                    'size' => filesize($file_path),
                    'modified' => date('Y-m-d H:i:s', filemtime($file_path)),
                    'folder' => $folder_name,
                    'extension' => $file_extension,
                    'type' => $file_type,
                    'url' => $file_url,
                    'php_view_url' => $php_view_url,
                    'direct_url' => $file_url // Added direct URL for better image handling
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

// Handle direct image viewing via GET - IMPROVED VERSION
if (isset($_GET['action']) && $_GET['action'] === 'view_image' && isset($_GET['image_path'])) {
    $image_path = mysqli_real_escape_string($conn, $_GET['image_path']);
    
    // Remove any '../' for security
    $image_path = str_replace('../', '', $image_path);
    
    // Construct full path
    $full_path = $_SERVER['DOCUMENT_ROOT'] . '/des_ts/des_tracking/' . $image_path;
    
    // Check if file exists and is an image
    if (file_exists($full_path) && is_file($full_path)) {
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'jfif'];
        $file_extension = strtolower(pathinfo($full_path, PATHINFO_EXTENSION));
        
        if (in_array($file_extension, $allowed_types)) {
            // Get image info and output
            $image_info = getimagesize($full_path);
            if ($image_info !== false) {
                header('Content-Type: ' . $image_info['mime']);
                header('Content-Length: ' . filesize($full_path));
                header('Cache-Control: max-age=3600'); // Cache for 1 hour
                readfile($full_path);
                exit();
            }
        }
    }
    
    // Return error image if file not found or invalid
    header('Content-Type: image/svg+xml');
    echo '<svg width="400" height="300" xmlns="http://www.w3.org/2000/svg">
        <rect width="400" height="300" fill="#f8f9fa"/>
        <text x="200" y="150" text-anchor="middle" font-size="16" fill="#6c757d">Image not found</text>
    </svg>';
    exit();
}

// MODIFIED: Fetch data from tbl_application - exclude records where permit_status is approved
$sql = "SELECT application_id, application_no, bpermit_no, permit_name, occupancy_status, permit_status, application_status, 
               visit_schedule, message, firstname,lastname, mi, application_date, requirements, unified_status
        FROM tbl_application 
        WHERE (occupancy_status = 'pending' OR permit_status = 'pending' OR application_status = 'pending')
        AND permit_status != 'approved'  -- ADDED: Exclude records where permit_status is approved
        ORDER BY application_id DESC";
$result = mysqli_query($conn, $sql);
$application_data = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $application_data[] = $row;
    }
} else {
    echo "Error: " . mysqli_error($conn);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>SB Admin 2 - Tables</title>

    <!-- Custom fonts for this template -->
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
        rel="stylesheet">

    <!-- Custom styles for this template -->
    <link href="css/sb-admin-2.min.css" rel="stylesheet">

    <!-- Custom styles for this page -->
    <link href="vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">
    
    <style>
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
            transition: all 0.2s ease;
        }
        .file-item-compact:hover {
            background: #e9ecef;
            border-color: #007bff;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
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
            transition: all 0.2s ease;
        }
        .file-actions-compact .btn-compact:hover {
            transform: scale(1.1);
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
        
        /* IMPROVED: Image Viewer Modal Styles */
        .image-viewer-modal .modal-dialog {
            max-width: 95%;
            max-height: 95vh;
            margin: 1rem auto;
        }
        .image-viewer-modal .modal-content {
            background: rgba(0,0,0,0.95);
            border: none;
            border-radius: 8px;
        }
        .image-viewer-modal .modal-body {
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 60vh;
            max-height: 70vh;
            overflow: hidden;
            position: relative;
        }
        .image-viewer-modal img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            cursor: zoom-in;
            transition: transform 0.3s ease;
            border-radius: 4px;
        }
        .image-viewer-modal img.zoomed {
            transform: scale(1.8);
            cursor: zoom-out;
        }
        .image-viewer-modal img.loading {
            opacity: 0.5;
        }
        .image-viewer-modal .modal-header {
            border-bottom: 1px solid #444;
            background: rgba(0,0,0,0.9);
            padding: 1rem;
        }
        .image-viewer-modal .modal-title {
            color: white;
            font-size: 1.1rem;
        }
        .image-viewer-modal .close {
            color: white;
            opacity: 0.8;
            font-size: 1.5rem;
        }
        .image-viewer-modal .close:hover {
            opacity: 1;
            color: #fff;
        }
        .image-viewer-modal .modal-footer {
            border-top: 1px solid #444;
            background: rgba(0,0,0,0.9);
            padding: 0.75rem 1rem;
        }
        
        /* Zoom Controls */
        .zoom-controls {
            position: absolute;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
            display: flex;
            gap: 10px;
        }
        .zoom-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(0,0,0,0.7);
            color: white;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .zoom-btn:hover {
            background: rgba(0,0,0,0.9);
            transform: scale(1.1);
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
        
        /* Download folder button */
        .download-folder-btn {
            margin-bottom: 10px;
        }
        
        /* Approve button */
        .approve-btn {
            margin-top: 10px;
        }
        .status-badge {
            font-size: 0.7em;
            margin: 1px;
        }
        .approve-disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        /* Icon buttons */
        .btn-icon {
            width: 35px;
            height: 35px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 2px;
            transition: all 0.2s ease;
        }
        .btn-icon:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        .btn-icon-disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        /* Legend styles */
        .legend-container {
            background: #f8f9fa;
            border: 1px solid #e3e6f0;
            border-radius: 5px;
            padding: 10px;
            margin-bottom: 15px;
        }
        .legend-item {
            display: inline-flex;
            align-items: center;
            margin-right: 15px;
            margin-bottom: 5px;
        }
        .legend-color {
            width: 20px;
            height: 20px;
            border-radius: 3px;
            margin-right: 5px;
            display: inline-block;
        }
        
        /* Compact modal adjustments */
        .compact-modal .modal-body {
            padding: 10px;
        }
        .compact-modal .form-group {
            margin-bottom: 10px;
        }

        /* Status info styles */
        .status-info {
            font-size: 0.8rem;
            margin-top: 5px;
        }
        
        /* Tooltip styles */
        .tooltip-inner {
            max-width: 200px;
            padding: 8px 12px;
            text-align: center;
        }

        /* Loading animation */
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .loading-spinner {
            animation: spin 1s linear infinite;
        }

        /* Better table styles */
        .table-responsive {
            border-radius: 8px;
        }
        .table th {
            background: #f8f9fa;
            font-weight: 600;
        }

        /* Required field indicator */
        .required-field::after {
            content: " *";
            color: red;
        }
    </style>
</head>

<body id="page-top">

    <!-- Page Wrapper -->
    <div id="wrapper">

        <!-- Sidebar -->
        <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
            <a class="sidebar-brand d-flex align-items-center justify-content-center" href="index.html">
                <div class="sidebar-brand-icon rotate-n-15">
                    <i class="fas fa-laugh-wink"></i>
                </div>
                <div class="sidebar-brand-text mx-1">Welcome Admin</div>
            </a>
            <hr class="sidebar-divider my-0">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php"><i class="fas fa-fw fa-tachometer-alt"></i><span>Dashboard</span></a>
            </li>
            <li class="nav-item active">
                <a class="nav-link" href="application.php"><i class="fas fa-fw fa-file-alt"></i><span>Application Requests</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="monitoring.php"><i class="fas fa-fw fa-project-diagram"></i><span>Projects Monitoring</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="history.php"><i class="fas fa-fw fa-users"></i><span>Clients History</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="accounts.php"><i class="fas fa-fw fa-user-cog"></i><span>Accounts</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="reports.php"><i class="fas fa-fw fa-chart-bar"></i><span>Reports</span></a>
            </li>
            <hr class="sidebar-divider d-none d-md-block">
            <div class="text-center d-none d-md-inline">
                <button class="rounded-circle border-0" id="sidebarToggle"></button>
            </div>
        </ul>
        <!-- End of Sidebar -->

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <!-- Topbar -->
                <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
                    <form class="form-inline">
                        <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3"><i class="fa fa-bars"></i></button>
                    </form>
                    <ul class="navbar-nav ml-auto">
                        <li class="nav-item dropdown no-arrow">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="mr-2 d-none d-lg-inline text-gray-600 small">  <?php echo htmlspecialchars($_SESSION['fullname']); ?></span>
                                <img class="img-profile rounded-circle" src="img/undraw_profile.svg">
                            </a>
                            <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in" aria-labelledby="userDropdown">
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="#" data-toggle="modal" data-target="#logoutModal">
                                    <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>Logout
                                </a>
                            </div>
                        </li>
                    </ul>
                </nav>
                <!-- End of Topbar -->

                <!-- Begin Page Content -->
                <div class="container-fluid">

                    <!-- DataTales Example -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Application Request Records</h6>
                        </div>
                        <div class="card-body">
                            <!-- Legend -->
                            <div class="legend-container">
                                <h6 class="font-weight-bold mb-2">Action Buttons Legend:</h6>
                                <div class="legend-item">
                                    <span class="legend-color bg-info"></span>
                                    <small>Occupancy Form</small>
                                </div>
                                <div class="legend-item">
                                    <span class="legend-color bg-primary"></span>
                                    <small>Unified Permit Form</small>
                                </div>
                                <div class="legend-item">
                                    <span class="legend-color bg-success"></span>
                                    <small>Permit Form</small>
                                </div>
                                <div class="legend-item">
                                    <span class="legend-color bg-secondary"></span>
                                    <small>View Requirements & Set Schedule</small>
                                </div>
                                <div class="legend-item">
                                    <span class="legend-color bg-danger"></span>
                                    <small>Delete Application</small>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>Application ID</th>
                                            <th>Building Permit No.</th>
                                            <th>Permit Name</th>
                                            <th>Fullname</th>
                                            <th>Application Date</th>
                                            <!-- REMOVED: Occupancy Status column -->
                                            <th>Permit Status</th>
                                            <th>Application Status</th>
                                            <th>Unified Status</th>
                                            <th>Visit Schedule</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($application_data)): ?>
                                            <?php foreach ($application_data as $row): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($row['application_id']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['bpermit_no']); ?></td>
                                                    <td>
                                                        <?php if (!empty($row['permit_name']) && strtolower($row['permit_name']) !== 'no permit'): ?>
                                                            <span class="badge badge-info"><?php echo htmlspecialchars($row['permit_name']); ?></span>
                                                        <?php else: ?>
                                                            <span class="text-muted">No Permit</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($row['firstname']." ".$row['mi'].". ".$row['lastname']); ?></td>
                                                    <td><?php echo date('Y/m/d', strtotime($row['application_date'])); ?></td>
                                                    <!-- REMOVED: Occupancy Status display -->
                                                    <td>
                                                        <?php 
                                                        $permit_status_class = '';
                                                        switch($row['permit_status']) {
                                                            case 'approved':
                                                                $permit_status_class = 'badge-success';
                                                                break;
                                                            case 'pending':
                                                                $permit_status_class = 'badge-warning';
                                                                break;
                                                            case 'rejected':
                                                                $permit_status_class = 'badge-danger';
                                                                break;
                                                            case 'processing':
                                                                $permit_status_class = 'badge-info';
                                                                break;
                                                            default:
                                                                $permit_status_class = 'badge-secondary';
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $permit_status_class; ?>">
                                                            <?php echo ucfirst(htmlspecialchars($row['permit_status'])); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php 
                                                        $application_status_class = '';
                                                        switch($row['application_status']) {
                                                            case 'approved':
                                                                $application_status_class = 'badge-success';
                                                                break;
                                                            case 'pending':
                                                                $application_status_class = 'badge-warning';
                                                                break;
                                                            case 'rejected':
                                                                $application_status_class = 'badge-danger';
                                                                break;
                                                            case 'processing':
                                                                $application_status_class = 'badge-info';
                                                                break;
                                                            default:
                                                                $application_status_class = 'badge-secondary';
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $application_status_class; ?>">
                                                            <?php echo ucfirst(htmlspecialchars($row['application_status'])); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php 
                                                        $unified_status_class = '';
                                                        switch($row['unified_status']) {
                                                            case 'approved':
                                                                $unified_status_class = 'badge-success';
                                                                break;
                                                            case 'pending':
                                                                $unified_status_class = 'badge-warning';
                                                                break;
                                                            case 'rejected':
                                                                $unified_status_class = 'badge-danger';
                                                                break;
                                                            case 'processing':
                                                                $unified_status_class = 'badge-info';
                                                                break;
                                                            default:
                                                                $unified_status_class = 'badge-secondary';
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $unified_status_class; ?>">
                                                            <?php echo ucfirst(htmlspecialchars($row['unified_status'] ?: 'pending')); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php 
                                                        if ($row['visit_schedule'] && $row['visit_schedule'] != '0000-00-00') {
                                                            echo htmlspecialchars($row['visit_schedule']);
                                                        } else {
                                                            echo '<span class="text-muted">Not scheduled</span>';
                                                        }
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex justify-content-center">
                                                            <!-- Occupancy Form Button -->
                                                            <?php if (!empty($row['bpermit_no'])): ?>
                                                                <a href="forms/occupancy.php?bpermit_no=<?php echo urlencode($row['bpermit_no']); ?>" class="btn btn-info btn-icon" title="Occupancy Form">
                                                                    <i class="fas fa-home"></i>
                                                                </a>
                                                            <?php else: ?>
                                                                <button class="btn btn-info btn-icon btn-icon-disabled" disabled title="No Building Permit Number">
                                                                    <i class="fas fa-home"></i>
                                                                </button>
                                                            <?php endif; ?>

                                                            <!-- Unified Permit Form Button -->
                                                            <?php if (!empty($row['application_no'])): ?>
                                                                <a href="forms/cunified_permit.php?application_no=<?php echo urlencode($row['application_no']); ?>" class="btn btn-primary btn-icon" title="Unified Building Permit Form">
                                                                    <i class="fas fa-file-contract"></i>
                                                                </a>
                                                            <?php else: ?>
                                                                <button class="btn btn-primary btn-icon btn-icon-disabled" disabled title="No Application Number">
                                                                    <i class="fas fa-file-contract"></i>
                                                                </button>
                                                            <?php endif; ?>
                                                            
                                                            <!-- Specific Permit Form Button -->
                                                            <?php 
                                                            // Check if permit_name is valid (not empty, not "No Permit")
                                                            $has_valid_permit = !empty($row['permit_name']) && 
                                                                               strtolower($row['permit_name']) !== 'pending' ;
                                                            ?>
                                                            
                                                            <?php if ($has_valid_permit): ?>
                                                                <?php 
                                                                // Determine the permit form path based on permit_name
                                                                $permit_path = '';
                                                                switch(strtolower($row['permit_name'])) {
                                                                    case 'excavation':
                                                                        $permit_path = 'forms/Excavation.php';
                                                                        break;
                                                                    case 'electrical':
                                                                        $permit_path = 'forms/Electrical.php';
                                                                        break;
                                                                    default:
                                                                        $permit_path = 'forms/' . htmlspecialchars($row['permit_name']) . '.php';
                                                                }
                                                                ?>
                                                                <a href="<?php echo $permit_path; ?>?application_no=<?php echo urlencode($row['application_no']); ?>" class="btn btn-success btn-icon" title="Permit Form: <?php echo htmlspecialchars($row['permit_name']); ?>">
                                                                    <i class="fas fa-file-alt"></i>
                                                                </a>
                                                            <?php else: ?>
                                                                <button class="btn btn-success btn-icon btn-icon-disabled" disabled 
                                                                        title="No Permit Applied - Cannot access permit form">
                                                                    <i class="fas fa-file-alt"></i>
                                                                </button>
                                                            <?php endif; ?>
                                                            
                                                            <!-- MODIFIED: Single Button for View Requirements & Set Schedule -->
                                                            <button class="btn btn-secondary btn-icon" onclick="viewRequirements(<?php echo $row['application_id']; ?>, '<?php echo $row['requirements']; ?>', '<?php echo $row['bpermit_no']; ?>', '<?php echo $row['permit_name']; ?>', '<?php echo $row['permit_status']; ?>', '<?php echo $row['application_status']; ?>', '<?php echo $row['unified_status']; ?>')" title="View Requirements & Set Schedule">
                                                                <i class="fas fa-folder-open"></i>
                                                            </button>
                                                            
                                                            <!-- Delete Button -->
                                                            <button class="btn btn-danger btn-icon" data-toggle="modal" data-target="#deleteModal" data-id="<?php echo $row['application_id']; ?>" title="Delete Application">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="10" class="text-center">No pending application requests found.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
                <!-- /.container-fluid -->

            </div>
            <!-- End of Main Content -->

            <!-- Footer -->
            <footer class="sticky-footer bg-white">
                <div class="container my-auto">
                    <div class="copyright text-center my-auto">
                        <span>Copyright &copy; ESSU CAN-AVID</span>
                    </div>
                </div>
            </footer>
        </div>
    </div>
    <!-- End of Page Wrapper -->

    <!-- Scroll to Top Button-->
    <a class="scroll-to-top rounded" href="#page-top"><i class="fas fa-angle-up"></i></a>

    <!-- Logout Modal-->
    <div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title" id="exampleModalLabel">Ready to Leave?</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
                </div>
                <div class="modal-body">Select "Logout" below if you are ready to end your current session.</div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
                    <a class="btn btn-primary" href="logout.php">Logout</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Modal-->
    <div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form method="GET" action="application.php">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deleteModalLabel">Confirm Delete</h5>
                        <button class="close" type="button" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
                    </div>
                    <div class="modal-body">
                        Are you sure you want to delete this record?
                        <input type="hidden" name="delete_id" id="delete_id">
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
                        <button class="btn btn-danger" type="submit">Delete</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- MODIFIED: Requirements Modal - Combined with Schedule and Approval -->
    <div class="modal fade compact-modal" id="requirementsModal" tabindex="-1" role="dialog" aria-labelledby="requirementsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="requirementsModalLabel">View Requirements & Set Schedule</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Application Information</h6>
                            <table class="table table-bordered table-sm">
                                <tr>
                                    <th width="40%">Application ID:</th>
                                    <td id="reqAppId">-</td>
                                </tr>
                                <tr>
                                    <th>Building Permit No:</th>
                                    <td id="reqBpermitNo">-</td>
                                </tr>
                                <tr>
                                    <th>Permit Name:</th>
                                    <td id="reqPermitName">-</td>
                                </tr>
                                <tr>
                                    <th>Folder Name:</th>
                                    <td id="reqFolderName">-</td>
                                </tr>
                                <tr>
                                    <th>Total Files:</th>
                                    <td id="reqTotalFiles">-</td>
                                </tr>
                                <tr>
                                    <th>Current Status:</th>
                                    <td id="reqCurrentStatus">
                                        <!-- REMOVED: Occupancy Status Badge -->
                                        <span class="badge badge-warning status-badge" id="permitStatusBadge">-</span>
                                        <span class="badge badge-warning status-badge" id="applicationStatusBadge">-</span>
                                        <span class="badge badge-warning status-badge" id="unifiedStatusBadge">-</span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6>Application Approval</h6>
                            <!-- MODIFIED: Combined form for schedule and approval -->
                            <form id="approveForm" method="POST" action="application.php" class="approve-btn">
                                <input type="hidden" name="application_id" id="approveAppId">
                                <input type="hidden" name="bpermit_no" id="approveBpermitNo">
                                <input type="hidden" name="permit_name" id="approvePermitName">
                                
                                <div class="form-group">
                                    <label for="visit_schedule" class="required-field">Visit Schedule:</label>
                                    <input type="date" class="form-control form-control-sm" id="visit_schedule" name="visit_schedule" required>
                                    <small class="form-text text-muted">Required field</small>
                                </div>
                                
                                
                                
                                <div class="form-group">
                                    <label for="message" class="required-field">Message:</label>
                                    <textarea class="form-control form-control-sm" id="message" name="message" rows="3" placeholder="Enter message for the client..."></textarea>
                                    <small class="form-text text-muted">Required field</small>
                                </div>
                                
                                <button type="submit" name="approve_application" class="btn btn-success btn-sm btn-block" id="approveButton">
                                    <i class="fas fa-check"></i> Approve Application
                                </button>
                                <div id="approveStatusInfo" class="status-info"></div>
                            </form>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <h6>Uploaded Requirements (Image Format Only)</h6>
                    <button class="btn btn-success btn-sm download-folder-btn" id="downloadFolderBtn" style="display: none; background:white; border:none;">
                       
                    </button>
                    <div class="requirements-container-compact">
                        <div id="requirementsList" class="file-list-compact">
                            <div class="no-files">Select an application to view requirements</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary btn-sm" type="button" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Image Viewer Modal with Zoom Controls -->
    <div class="modal fade image-viewer-modal" id="imageViewerModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="imageViewerTitle">Image Viewer</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body text-center">
                    <img id="modalImageView" src="" alt="Image Viewer" class="img-fluid">
                    <div class="zoom-controls">
                        <button class="zoom-btn" onclick="zoomOut()" title="Zoom Out">
                            <i class="fas fa-search-minus"></i>
                        </button>
                        <button class="zoom-btn" onclick="zoomIn()" title="Zoom In">
                            <i class="fas fa-search-plus"></i>
                        </button>
                        <button class="zoom-btn" onclick="resetZoom()" title="Reset Zoom">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="#" class="btn btn-primary btn-sm" id="downloadImageBtn">Download This Image</a>
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
    <script src="js/sb-admin-2.min.js"></script>
    <script src="vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="vendor/datatables/dataTables.bootstrap4.min.js"></script>
    <script src="js/demo/datatables-demo.js"></script>

    <script>
        // Global variables
        let currentFolderName = '';
        let currentImageUrl = '';
        let currentUnifiedStatus = '';
        let currentZoomLevel = 1;

        // Pass ID to delete modal
        $('#deleteModal').on('show.bs.modal', function (event) {
            var button = $(event.relatedTarget) 
            var id = button.data('id') 
            var modal = $(this)
            modal.find('#delete_id').val(id)
        })

        // MODIFIED: Function to view requirements - removed occupancy_status parameter
        function viewRequirements(appId, folderName, bpermitNo, permitName, permitStatus, applicationStatus, unifiedStatus) {
            currentFolderName = folderName;
            currentUnifiedStatus = unifiedStatus;
            
            // Set basic information in the modal
            document.getElementById('reqAppId').textContent = appId;
            document.getElementById('reqBpermitNo').textContent = bpermitNo || 'N/A';
            document.getElementById('reqPermitName').textContent = permitName || 'N/A';
            document.getElementById('reqFolderName').textContent = folderName || 'No folder created';
            
            // Set values for approve form
            document.getElementById('approveAppId').value = appId;
            document.getElementById('approveBpermitNo').value = bpermitNo || '';
            document.getElementById('approvePermitName').value = permitName || '';
            
            // Set status badges - REMOVED: occupancy status badge
            setStatusBadge('permitStatusBadge', permitStatus, 'Permit');
            setStatusBadge('applicationStatusBadge', applicationStatus, 'Application');
            setStatusBadge('unifiedStatusBadge', unifiedStatus, 'Unified');
            
            // Update Approve Application button based on unified_status
            updateApproveButton(unifiedStatus);
            
            // Show/hide download button
            const downloadBtn = document.getElementById('downloadFolderBtn');
            if (folderName) {
                downloadBtn.style.display = 'block';
            } else {
                downloadBtn.style.display = 'none';
            }
            
            // Show loading state
            document.getElementById('requirementsList').innerHTML = '<div class="no-files">Loading files...</div>';
            document.getElementById('reqTotalFiles').textContent = 'Loading...';
            
            // Show the modal
            $('#requirementsModal').modal('show');
            
            // Load files via AJAX
            loadRequirementsFiles(appId, folderName);
        }

        // Function to update Approve Application button based on unified_status
        function updateApproveButton(unifiedStatus) {
            const approveBtn = document.getElementById('approveButton');
            const statusInfo = document.getElementById('approveStatusInfo');
            
            if (unifiedStatus === 'approved') {
                // Enable button if unified_status is approved
                approveBtn.disabled = false;
                approveBtn.classList.remove('approve-disabled');
                statusInfo.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> Application can be approved (Unified Status: Approved)</span>';
            } else {
                // Disable button if unified_status is not approved
                approveBtn.disabled = true;
                approveBtn.classList.add('approve-disabled');
                statusInfo.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle"></i> Application approval is only available when Unified Status is "Approved" (Current: ' + (unifiedStatus || 'Pending') + ')</span>';
            }
        }

        // Function to set status badge
        function setStatusBadge(elementId, status, label) {
            const badge = document.getElementById(elementId);
            let badgeClass = 'badge-secondary';
            let statusText = status || 'unknown';
            
            switch(status) {
                case 'approved':
                    badgeClass = 'badge-success';
                    break;
                case 'pending':
                    badgeClass = 'badge-warning';
                    break;
                case 'rejected':
                case 'ignored':
                    badgeClass = 'badge-danger';
                    break;
                case 'processing':
                    badgeClass = 'badge-info';
                    break;
            }
            
            badge.className = `badge ${badgeClass} status-badge`;
            badge.textContent = `${label}: ${statusText}`;
        }

        // Function to load requirements files via AJAX
        function loadRequirementsFiles(appId, folderName) {
            if (!folderName) {
                document.getElementById('requirementsList').innerHTML = '<div class="no-files">No requirements folder found for this application.</div>';
                document.getElementById('reqTotalFiles').textContent = '0';
                return;
            }

            $.ajax({
                url: 'application.php',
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
                            displayFilesCompact(data.files);
                            document.getElementById('reqTotalFiles').textContent = data.files.length;
                        } else {
                            document.getElementById('requirementsList').innerHTML = '<div class="no-files">' + data.message + '</div>';
                            document.getElementById('reqTotalFiles').textContent = '0';
                        }
                    } catch (e) {
                        console.error('Error parsing response:', e);
                        document.getElementById('requirementsList').innerHTML = '<div class="no-files">Error loading files. Please try again.</div>';
                        document.getElementById('reqTotalFiles').textContent = '0';
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    document.getElementById('requirementsList').innerHTML = '<div class="no-files">Error loading files. Please check console for details.</div>';
                    document.getElementById('reqTotalFiles').textContent = '0';
                }
            });
        }

        // IMPROVED: Function to display files in COMPACT ROW FORMAT
        function displayFilesCompact(files) {
            const container = document.getElementById('requirementsList');
            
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
                const directUrl = file.direct_url;
                
                // Only show image files
                if (file.type === 'image') {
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
                                <button class="btn btn-info btn-compact" onclick="viewFile('${file.name}', '${fileUrl}', '${file.type}', '${directUrl}')" title="View File">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn btn-success btn-compact" onclick="downloadFile('${fileUrl}', '${file.name}')" title="Download File">
                                    <i class="fas fa-download"></i>
                                </button>
                            </div>
                        </div>
                    `;
                }
            });
            
            if (html === '') {
                container.innerHTML = '<div class="no-files">No image files found in the requirements folder.</div>';
            } else {
                container.innerHTML = html;
            }
        }

        // IMPROVED: Function to view files with better image handling
        function viewFile(fileName, fileUrl, fileType, directUrl = null) {
            if (fileType === 'image') {
                // Use direct URL if available, otherwise use PHP handler
                const imageUrl = directUrl || fileUrl;
                openImageViewer(fileName, imageUrl);
            } else {
                // For other file types, open in new tab
                window.open(fileUrl, '_blank');
            }
        }

        // Function to get appropriate file icon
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
                case 'jpg':
                case 'jpeg':
                case 'png':
                case 'gif':
                case 'bmp':
                case 'webp':
                case 'jfif':
                    return 'fas fa-file-image text-warning';
                case 'zip':
                case 'rar':
                case '7z':
                    return 'fas fa-file-archive text-secondary';
                default:
                    return 'fas fa-file text-secondary';
            }
        }

        // Function to format file size
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        // MODIFIED: Handle approve form submission with validation
        document.getElementById('approveForm').addEventListener('submit', function(e) {
            const approveButton = document.getElementById('approveButton');
            const visitSchedule = document.getElementById('visit_schedule');
            const startDate = document.getElementById('start_date');
            const message = document.getElementById('message');
            
            // Check if button is disabled
            if (approveButton.disabled) {
                e.preventDefault();
                alert('Cannot approve application. Unified Status must be approved first.');
                return false;
            }
            
            // Validate required fields
            if (!visitSchedule.value || !startDate.value || !message.value.trim()) {
                e.preventDefault();
                alert('Please fill in all required fields: Visit Schedule, Start Date of Construction, and Message.');
                return false;
            }
            
            // Validate dates
            const visitDate = new Date(visitSchedule.value);
            const constructionDate = new Date(startDate.value);
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            
            if (visitDate < today) {
                e.preventDefault();
                alert('Please select a future date for the visit schedule.');
                visitSchedule.focus();
                return false;
            }
            
            if (constructionDate < today) {
                e.preventDefault();
                alert('Please select a future date for the start of construction.');
                startDate.focus();
                return false;
            }
            
            if (!confirm('Are you sure you want to approve this application? This will transfer the permit data and remove it from this list.')) {
                e.preventDefault();
                return false;
            }
        });

        // Download folder functionality (ZIP format)
        document.getElementById('downloadFolderBtn').addEventListener('click', function() {
            if (!currentFolderName) {
                alert('No folder to download');
                return;
            }
            
            // Create a form and submit it to trigger the download
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'application.php';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'download_folder';
            
            const folderInput = document.createElement('input');
            folderInput.type = 'hidden';
            folderInput.name = 'folder_name';
            folderInput.value = currentFolderName;
            
            form.appendChild(actionInput);
            form.appendChild(folderInput);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        });

        // Download individual file functionality
        function downloadFile(fileUrl, fileName) {
            // Create a form and submit it to trigger the download
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'application.php';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'download_file';
            
            const filePathInput = document.createElement('input');
            filePathInput.type = 'hidden';
            filePathInput.name = 'file_path';
            filePathInput.value = fileUrl.replace('../', '');
            
            const fileNameInput = document.createElement('input');
            fileNameInput.type = 'hidden';
            fileNameInput.name = 'file_name';
            fileNameInput.value = fileName;
            
            form.appendChild(actionInput);
            form.appendChild(filePathInput);
            form.appendChild(fileNameInput);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        }

        // IMPROVED: Image Viewer Functions with zoom controls
        function openImageViewer(fileName, imageUrl) {
            currentImageUrl = imageUrl;
            currentZoomLevel = 1;
            document.getElementById('imageViewerTitle').textContent = `Image Viewer - ${fileName}`;
            const modalImage = document.getElementById('modalImageView');
            
            // Set download button
            document.getElementById('downloadImageBtn').onclick = function() {
                downloadFile(imageUrl.replace('../', ''), fileName);
            };
            
            // Reset image and show loading
            modalImage.src = '';
            modalImage.alt = 'Loading...';
            modalImage.style.transform = 'scale(1)';
            
            // Add loading class
            modalImage.classList.add('loading');
            
            // Load the image with error handling
            modalImage.onload = function() {
                modalImage.classList.remove('loading');
                modalImage.alt = fileName;
            };
            
            modalImage.onerror = function() {
                modalImage.classList.remove('loading');
                modalImage.alt = 'Failed to load image';
                // Fallback to PHP handler if direct URL fails
                if (!imageUrl.includes('application.php')) {
                    const phpUrl = `application.php?action=view_image&image_path=${encodeURIComponent(imageUrl.replace('../', ''))}`;
                    modalImage.src = phpUrl;
                }
            };
            
            modalImage.src = imageUrl;
            
            $('#imageViewerModal').modal('show');
        }

        // Zoom functions
        function zoomIn() {
            currentZoomLevel += 0.2;
            updateZoom();
        }

        function zoomOut() {
            if (currentZoomLevel > 0.4) {
                currentZoomLevel -= 0.2;
                updateZoom();
            }
        }

        function resetZoom() {
            currentZoomLevel = 1;
            updateZoom();
        }

        function updateZoom() {
            const image = document.getElementById('modalImageView');
            image.style.transform = `scale(${currentZoomLevel})`;
        }

        // Close modals when clicking outside
        $(document).on('click', function(event) {
            if ($(event.target).hasClass('image-viewer-modal')) {
                $('#imageViewerModal').modal('hide');
            }
        });

        // Initialize tooltips
        $(function () {
            $('[title]').tooltip();
        });
    </script>

</body>
</html>