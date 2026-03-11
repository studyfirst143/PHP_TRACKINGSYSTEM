<?php
session_start();       
include '../database/dbcon.php'; // Adjust path if needed
if (!isset($_SESSION['user_id']) ) {
    header("Location:login.php ");
    exit();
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
                $php_view_url = 'reports.php?action=view_image&image_path=client/requirements_uploads/' . $folder_name . '/' . $file;
                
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


// Initialize
$where_conditions = [];
$search_params = [];

if (isset($_GET['report_type']) && !empty($_GET['report_type'])) {
    $report_type = mysqli_real_escape_string($conn, $_GET['report_type']);
    $search_params['report_type'] = $report_type;

    if ($report_type === 'monthly') {
        $start_date = date('Y-m-01');
        $end_date = date('Y-m-t');
    } elseif ($report_type === 'yearly') {
        $start_date = date('Y-01-01');
        $end_date = date('Y-12-31');
    }

    if (isset($start_date) && isset($end_date)) {
        $where_conditions[] = "application_date >= '$start_date'";
        $where_conditions[] = "application_date <= '$end_date'";
        $search_params['start_date'] = $start_date;
        $search_params['end_date'] = $end_date;
    }
}

if (isset($_GET['project_status']) && !empty($_GET['project_status'])) {
    $project_status = mysqli_real_escape_string($conn, $_GET['project_status']);
    $where_conditions[] = "project_status = '$project_status'";
    $search_params['project_status'] = $project_status;
}

if (isset($_GET['permit_type']) && !empty($_GET['permit_type'])) {
    $permit_type = mysqli_real_escape_string($conn, $_GET['permit_type']);
    $where_conditions[] = "permit_name = '$permit_type'";
    $search_params['permit_type'] = $permit_type;
}

// Always only include records with end_date
$where_conditions[] = "end_date IS NOT NULL AND end_date != ''";

// Always only include approved and done/cleared projects
$where_conditions[] = "(project_status = 'done' OR project_status = 'project clear')";
$where_conditions[] = "occupancy_status = 'approved'";

$where_clause = "";
if (!empty($where_conditions)) {
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
}

$sql = "SELECT application_id, bpermit_no, permit_name, occupancy_status, permit_status, application_status, 
               visit_schedule, message, firstname, lastname, application_date, requirements, project_location,
               project_status, start_date, end_date, application_no, unified_status, downloaded_type
        FROM tbl_application
        $where_clause
        ORDER BY application_id DESC";

$result = mysqli_query($conn, $sql);
$reports_data = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $reports_data[] = $row;
    }
} else {
    echo "Error: " . mysqli_error($conn);
}

$permit_types_sql = "SELECT DISTINCT permit_name FROM tbl_application WHERE permit_name IS NOT NULL AND permit_name != '' ORDER BY permit_name";
$permit_types_result = mysqli_query($conn, $permit_types_sql);
$permit_types = [];
while ($row = mysqli_fetch_assoc($permit_types_result)) {
    $permit_types[] = $row['permit_name'];
}

$status_types_sql = "SELECT DISTINCT project_status FROM tbl_application WHERE project_status IS NOT NULL AND project_status != '' ORDER BY project_status";
$status_types_result = mysqli_query($conn, $status_types_sql);
$status_types = [];
while ($row = mysqli_fetch_assoc($status_types_result)) {
    $status_types[] = $row['project_status'];
}
?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">

    <title>SB Admin 2 - Reports</title>

    <!-- Custom fonts for this template -->
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet">

    <!-- Custom styles for this template -->
    <link href="css/sb-admin-2.min.css" rel="stylesheet">

    <!-- Custom styles for this page -->
    <link href="vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">

    <style>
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
            max-height: 400px;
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
        
        /* Download folder button */
        .download-folder-btn {
            margin-bottom: 10px;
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
        
        /* Filter Section */
        .filter-section {
            background: #f8f9fc;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            border: 1px solid #e3e6f0;
        }
        
        /* Print Styles */
        @media print {
            .no-print, .btn, .legend-container, .filter-section, .dataTables_paginate, .dataTables_length, .dataTables_filter {
                display: none !important;
            }
            .card {
                border: 1px solid #000 !important;
                box-shadow: none !important;
            }
            .table-bordered {
                border: 1px solid #000 !important;
            }
            .table-bordered th,
            .table-bordered td {
                border: 1px solid #000 !important;
            }
            /* Show all rows when printing */
            table.dataTable tbody tr {
                display: table-row !important;
            }
            table.dataTable tbody tr.even,
            table.dataTable tbody tr.odd {
                background-color: transparent !important;
            }
            
            /* NEW PRINT STYLES FOR OFFICIAL REPORT */
            .official-report-header {
                text-align: center;
                margin-bottom: 20px;
                border-bottom: 2px solid #000;
                padding-bottom: 15px;
            }
            .official-report-header h3 {
                font-weight: bold;
                margin-bottom: 5px;
                font-size: 18px;
            }
            .official-report-header h5 {
                margin-bottom: 10px;
                font-size: 16px;
            }
            .official-report-header h4 {
                margin-bottom: 10px;
                font-size: 17px;
            }
            .official-report-header p {
                margin: 0;
                font-size: 14px;
            }
            .certification-statement {
                margin: 30px 0;
                text-align: justify;
                line-height: 1.6;
                font-size: 14px;
            }
            .signature-section {
                margin-top: 50px;
                text-align: center;
            }
            .signature-line {
                width: 300px;
                border-top: 1px solid #000;
                margin: 40px auto 10px;
            }
            .print-table th {
                background-color: #f8f9fa !important;
                font-weight: bold;
            }
            .page-break {
                page-break-after: always;
            }
            
            /* IMPROVE PRINT LAYOUT */
            body {
                font-size: 12px;
                line-height: 1.2;
            }
            .table {
                font-size: 11px;
            }
            .badge {
                border: 1px solid #000 !important;
                color: #000 !important;
                background-color: transparent !important;
            }
            .card-header {
                background-color: #f8f9fa !important;
                border-bottom: 2px solid #000 !important;
            }
        }
        
        /* Fix for DataTables reinitialization */
        .dataTables_wrapper {
            position: relative;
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
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-fw fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="application.php">
                    <i class="fas fa-fw fa-file-alt"></i>
                    <span>Application Requests</span>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="monitoring.php">
                    <i class="fas fa-fw fa-project-diagram"></i>
                    <span>Projects Monitoring</span>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="history.php">
                    <i class="fas fa-fw fa-users"></i>
                    <span>Clients History</span>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="accounts.php">
                    <i class="fas fa-fw fa-user-cog"></i>
                    <span>Accounts</span>
                </a>
            </li>

            <li class="nav-item active">
                <a class="nav-link" href="reports.php">
                    <i class="fas fa-fw fa-chart-bar"></i>
                    <span>Reports</span>
                </a>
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
                        <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                            <i class="fa fa-bars"></i>
                        </button>
                    </form>
                    
                    <ul class="navbar-nav ml-auto">
                        <li class="nav-item dropdown no-arrow">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="mr-2 d-none d-lg-inline text-gray-600 small"><?php echo htmlspecialchars($_SESSION['fullname']); ?></span>
                                <img class="img-profile rounded-circle" src="img/undraw_profile.svg">
                            </a>
                            <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in" aria-labelledby="userDropdown">
                              
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="#" data-toggle="modal" data-target="#logoutModal">
                                    <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>
                                    Logout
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
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary">Comprehensive Projects Report</h6>
                            <div class="no-print">
                                <button onclick="generateOfficialReport()" class="btn btn-success btn-sm">
                                    <i class="fas fa-file-pdf"></i> Generate Official Report
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <!-- Filter Section -->
                            <div class="filter-section no-print">
                                <h6 class="font-weight-bold mb-3">Filter Reports</h6>
                                <form method="GET" action="" class="row g-3">
                                    <!-- BAGONG FILTER: Monthly at Yearly Reports -->
                                    <div class="col-md-4">
                                        <label class="form-label">Report Type</label>
                                        <select name="report_type" class="form-control form-control-sm">
                                            <option value="">All Reports</option>
                                            <option value="monthly" <?php echo (isset($search_params['report_type']) && $search_params['report_type'] == 'monthly') ? 'selected' : ''; ?>>Monthly Report</option>
                                            <option value="yearly" <?php echo (isset($search_params['report_type']) && $search_params['report_type'] == 'yearly') ? 'selected' : ''; ?>>Yearly Report</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Project Status</label>
                                        <select name="project_status" class="form-control form-control-sm">
                                            <option value="">All Status</option>
                                            <?php foreach ($status_types as $status): ?>
                                                <option value="<?php echo $status; ?>" 
                                                    <?php echo (isset($search_params['project_status']) && $search_params['project_status'] == $status) ? 'selected' : ''; ?>>
                                                    <?php echo ucfirst($status); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Permit Type</label>
                                        <select name="permit_type" class="form-control form-control-sm">
                                            <option value="">All Permits</option>
                                            <?php foreach ($permit_types as $permit): ?>
                                                <option value="<?php echo $permit; ?>" 
                                                    <?php echo (isset($search_params['permit_type']) && $search_params['permit_type'] == $permit) ? 'selected' : ''; ?>>
                                                    <?php echo ucfirst($permit); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary btn-sm">Apply Filters</button>
                                        <a href="reports.php" class="btn btn-secondary btn-sm">Clear Filters</a>
                                    </div>
                                </form>
                            </div>

                            <!-- Legend -->
                            <div class="legend-container no-print">
                                <h6 class="font-weight-bold mb-2">Action Buttons Legend:</h6>
                                <div class="legend-item">
                                    <span class="legend-color bg-primary"></span>
                                    <small>View Details</small>
                                </div>
                                <div class="legend-item">
                                    <span class="legend-color bg-info"></span>
                                    <small>View Requirements</small>
                                </div>
                            </div>

                            <div class="table-responsive" >
                                <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>APP ID</th>
                                            <th>Application No</th>
                                            <th>Client Name</th>
                                            <th>Building Permit No</th>
                                            <th>Permit Name</th>
                                            <th>Project Location</th>
                                            <th>Date Submitted</th>
                                            <!-- BAGONG DAGDAG: Start Date at End Date columns -->
                                            <th>Start Date</th>
                                            <th>End Date</th>
                                            <th>Project Status</th>
                                            <th>Permit Status</th>
                                            <th class="no-print">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($reports_data)): ?>
                                            <?php foreach ($reports_data as $row): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($row['application_id']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['application_no']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['firstname'].' '.$row['lastname']); ?></td>
                                                    <td><?php echo htmlspecialchars($row['bpermit_no']); ?></td>
                                                    

                                                    <td>
                                                        <?php if (!empty($row['downloaded_type'])): ?>
                                                            <?php 
                                                                $downloads = explode(', ', $row['downloaded_type']); 
                                                                foreach ($downloads as $item): 
                                                            ?>
                                                                <span class="badge badge-info">
                                                                    <?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8'); ?>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        <?php else: ?>
                                                            <span class="text-muted">No Permit</span>
                                                        <?php endif; ?>
                                                    </td>

                                                    
                                                    <td><?php echo htmlspecialchars($row['project_location'] ?? 'Not specified'); ?></td>
                                                    <td><?php echo date('Y/m/d', strtotime($row['application_date'])); ?></td>
                                                    <!-- BAGONG DAGDAG: Ipakita ang start_date at end_date -->
                                                    <td>
                                                        <?php if (!empty($row['start_date'])): ?>
                                                            <?php echo date('Y/m/d', strtotime($row['start_date'])); ?>
                                                        <?php else: ?>
                                                            <span class="text-muted">Not set</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if (!empty($row['end_date'])): ?>
                                                            <?php echo date('Y/m/d', strtotime($row['end_date'])); ?>
                                                        <?php else: ?>
                                                            <span class="text-muted">Not set</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php 
                                                        $project_status_class = '';
                                                        switch($row['project_status']) {
                                                            case 'done':
                                                                $project_status_class = 'badge-success';
                                                                break;
                                                            case 'pending':
                                                            case 'for_review':
                                                                $project_status_class = 'badge-warning';
                                                                break;
                                                            case 'approved':
                                                                $project_status_class = 'badge-primary';
                                                                break;
                                                            default:
                                                                $project_status_class = 'badge-secondary';
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $project_status_class; ?>">
                                                            <?php echo ucfirst(htmlspecialchars($row['project_status'])); ?>
                                                        </span>
                                                    </td>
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
                                                            default:
                                                                $permit_status_class = 'badge-secondary';
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $permit_status_class; ?>">
                                                            <?php echo ucfirst(htmlspecialchars($row['permit_status'])); ?>
                                                        </span>
                                                    </td>
                                                    <td class="no-print">
                                                        <div class="d-flex justify-content-center">

                                                        <button class="btn btn-primary btn-icon"
                                                        onclick='viewDetails(
                                                            <?php echo json_encode($row["application_id"]); ?>,
                                                            <?php echo json_encode($row["firstname"]." ".$row["lastname"]); ?>,
                                                            <?php echo json_encode($row["bpermit_no"]); ?>,
                                                            <?php 
                                                                $download = $row['downloaded_type'] ?? '';
                                                                $download = $download ? str_replace(', ', ' / ', $download) : "No Permit";
                                                                echo json_encode($download);
                                                            ?>,
                                                            <?php echo json_encode($row["project_location"] ?? ""); ?>,
                                                            <?php echo json_encode($row["application_date"]); ?>,
                                                            <?php echo json_encode($row["start_date"]); ?>,
                                                            <?php echo json_encode($row["end_date"]); ?>,
                                                            <?php echo json_encode($row["project_status"]); ?>,
                                                            <?php echo json_encode($row["permit_status"]); ?>,
                                                            <?php echo json_encode($row["application_status"]); ?>,
                                                            <?php echo json_encode($row["unified_status"]); ?>
                                                            )'
                                                            title="View Details">
                                                            <i class="fas fa-eye"></i>
                                                        </button>


                                                            <!-- View Requirements Button -->
                                                            <button class="btn btn-info btn-icon" 
                                                                    onclick="viewRequirements(
                                                                        <?php echo $row['application_id']; ?>, 
                                                                        '<?php echo $row['requirements']; ?>', 
                                                                        '<?php echo $row['bpermit_no']; ?>'
                                                                    )" 
                                                                    title="View Requirements">
                                                                <i class="fas fa-folder-open"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="12" class="text-center">No projects found.</td>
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
                        <!-- BAGONG PALIT: Palitan ang CAN-AVID ng DOLORES -->
                        <span>Copyright &copy; ESSU DOLORES</span>
                    </div>
                </div>
            </footer>
            <!-- End of Footer -->

        </div>
        <!-- End of Content Wrapper -->

    </div>
    <!-- End of Page Wrapper -->

    <!-- Scroll to Top Button-->
    <a class="scroll-to-top rounded" href="#page-top">
        <i class="fas fa-angle-up"></i>
    </a>

    <!-- Logout Modal-->
    <div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Ready to Leave?</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">Select "Logout" below if you are ready to end your current session.</div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
                    <a class="btn btn-primary" href="logout.php">Logout</a>
                </div>
            </div>
        </div>
    </div>

    <!-- View Details Modal -->
    <div class="modal fade" id="viewDetailsModal" tabindex="-1" role="dialog" aria-labelledby="viewDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewDetailsModalLabel">Project Report Details</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Project Information</h6>
                            <table class="table table-bordered table-sm">
                                <tr>
                                    <th width="40%">Application ID:</th>
                                    <td id="detailAppId">-</td>
                                </tr>
                                <tr>
                                    <th>Client Name:</th>
                                    <td id="detailClientName">-</td>
                                </tr>
                                <tr>
                                    <th>Building Permit No:</th>
                                    <td id="detailBpermitNo">-</td>
                                </tr>
                                <tr>
                                    <th>Permit Name:</th>
                                    <td id="detailPermitName">-</td>
                                </tr>
                                <tr>
                                    <th>Location:</th>
                                    <td id="detailLocation">-</td>
                                </tr>
                                <tr>
                                    <th>Date Submitted:</th>
                                    <td id="detailDateSubmitted">-</td>
                                </tr>
                                <!-- BAGONG DAGDAG: Start Date at End Date sa details -->
                                <tr>
                                    <th>Start Date:</th>
                                    <td id="detailStartDate">-</td>
                                </tr>
                                <tr>
                                    <th>End Date:</th>
                                    <td id="detailEndDate">-</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6>Status Information</h6>
                            <table class="table table-bordered table-sm">
                                <tr>
                                    <th width="40%">Project Status:</th>
                                    <td id="detailProjectStatus">-</td>
                                </tr>
                                <tr>
                                    <th>Permit Status:</th>
                                    <td id="detailPermitStatus">-</td>
                                </tr>
                                <tr>
                                    <th>Application Status:</th>
                                    <td id="detailApplicationStatus">-</td>
                                </tr>
                                <tr>
                                    <th>Unified Status:</th>
                                    <td id="detailUnifiedStatus">-</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Requirements Modal -->
    <div class="modal fade compact-modal" id="requirementsModal" tabindex="-1" role="dialog" aria-labelledby="requirementsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="requirementsModalLabel">View Requirements</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Project Information</h6>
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
                                    <th>Folder Name:</th>
                                    <td id="reqFolderName">-</td>
                                </tr>
                                <tr>
                                    <th>Total Files:</th>
                                    <td id="reqTotalFiles">-</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <h6>Uploaded Requirements</h6>
                    <button class="btn btn-success btn-sm download-folder-btn" id="downloadFolderBtn" style="display: none;">
                        <i class="fas fa-download"></i> Download All Files as ZIP
                    </button>
                    <div class="requirements-container-compact">
                        <div id="requirementsList" class="file-list-compact">
                            <div class="no-files">Select a project to view requirements</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary btn-sm" type="button" data-dismiss="modal">Close</button>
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
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body text-center">
                    <img id="modalImageView" src="" alt="Image Viewer" class="img-fluid">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" onclick="zoomImage()">Zoom In/Out</button>
                    <a href="#" class="btn btn-primary btn-sm" id="downloadImageBtn">Download This Image</a>
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Official Report Modal -->
    <div class="modal fade" id="officialReportModal" tabindex="-1" role="dialog" aria-labelledby="officialReportModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="officialReportModalLabel">Official Report</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span onclick="closeOfficialReport()" aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="officialReportContent">
                        <!-- Official report content will be generated here -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button onclick="closeOfficialReport()" class="btn btn-secondary" type="button" data-dismiss="modal">Close</button>
                    <button class="btn btn-primary" onclick="printOfficialReport()">Print Report</button>
                </div>
            </div>
        </div>
    </div>

    

    <!-- Bootstrap core JavaScript-->
    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

    <!-- Core plugin JavaScript-->
    <script src="vendor/jquery-easing/jquery.easing.min.js"></script>

    <!-- Custom scripts for all pages-->
    <script src="js/sb-admin-2.min.js"></script>

    <!-- Page level plugins -->
    <script src="vendor/datatables/jquery.dataTables.min.js"></script>
    <script src="vendor/datatables/dataTables.bootstrap4.min.js"></script>

    <script>
        // Global variables
        let currentFolderName = '';
        let currentImageUrl = '';
        let dataTable;

        // Initialize DataTable with custom configuration - FIXED VERSION
        $(document).ready(function() {
            // Check if DataTable is already initialized and destroy it first
            if ($.fn.DataTable.isDataTable('#dataTable')) {
                $('#dataTable').DataTable().destroy();
            }
            
            // Initialize DataTable
            dataTable = $('#dataTable').DataTable({
                "pageLength": 25, // Show 25 records per page by default
                "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
                "dom": '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>><"row"<"col-sm-12"tr>><"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
                "language": {
                    "search": "Search:",
                    "lengthMenu": "Show _MENU_ entries",
                    "info": "Showing _START_ to _END_ of _TOTAL_ entries",
                    "infoEmpty": "Showing 0 to 0 of 0 entries",
                    "infoFiltered": "(filtered from _MAX_ total entries)",
                    "paginate": {
                        "first": "First",
                        "last": "Last",
                        "next": "Next",
                        "previous": "Previous"
                    }
                },
                "columnDefs": [
                    { 
                        "targets": [11], // Actions column
                        "orderable": false,
                        "searchable": false
                    }
                ]
            });
        });

        // Function to generate official report
        function generateOfficialReport() {
            const reportContent = document.getElementById('officialReportContent');
            
            // Get current date
            const currentDate = new Date().toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
            
            // Count approved permits
            let approvedCount = 0;
            <?php foreach ($reports_data as $row): ?>
                <?php if ($row['permit_status'] === 'approved'): ?>
                    approvedCount++;
                <?php endif; ?>
            <?php endforeach; ?>
            
            // Generate report HTML
            let reportHTML = `
                <div class="official-report-header">
                    <h3>REPUBLIC OF THE PHILIPPINES</h3>
                    <h5>PROVINCE OF EASTERN SAMAR</h5>
                    <h4>MUNICIPALITY OF DOLORES</h4>
                    <h3>OFFICE OF THE BUILDING OFFICIAL</h3>
                    <p>Official Building Permit Report</p>
                </div>
                
                <div class="certification-statement">
                    <p>This is to certify that based on the records on file in this office, the following ${approvedCount} individuals/businesses have secured building permits for their respective projects as indicated below:</p>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-bordered print-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Client Name</th>
                                <th>Permit Type</th>
                                <th>Building Permit No</th>
                                <th>Project Location</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                            </tr>
                        </thead>
                        <tbody>
            `;
            
            // Add data rows (filter only approved permits)
            let counter = 1;
            <?php foreach ($reports_data as $row): ?>
                <?php if ($row['permit_status'] === 'approved'): ?>
                    reportHTML += `
                        <tr>
                            <td>${counter}</td>
                            <td><?php echo htmlspecialchars($row['firstname'].' '.$row['lastname']); ?></td>
                            <td>
                                <?php
                                if (!empty($row['downloaded_type'])) {
                                    $downloads = explode(', ', $row['downloaded_type']);
                                    foreach ($downloads as $item) {
                                        echo '<span style="margin: 2px;" class="badge badge-info">' 
                                            . htmlspecialchars($item, ENT_QUOTES, 'UTF-8') 
                                            . '</span>';
                                    }
                                } else {
                                    echo '<span class="text-muted fst-italic">No Permit</span>';
                                }
                                ?>
                            </td>



                            <td><?php echo htmlspecialchars($row['bpermit_no']); ?></td>
                            <td><?php echo htmlspecialchars($row['project_location'] ?? 'Not specified'); ?></td>
                            <td><?php echo (!empty($row['start_date']) ? date('M d, Y', strtotime($row['start_date'])) : 'Not set'); ?></td>
                            <td><?php echo (!empty($row['end_date']) ? date('M d, Y', strtotime($row['end_date'])) : 'Not set'); ?></td>
                        </tr>
                    `;
                    counter++;
                <?php endif; ?>
            <?php endforeach; ?>
            
            reportHTML += `
                        </tbody>
                    </table>
                </div>
                
                <div class="certification-statement">
                    <p>This certification is issued upon the request of the concerned party for whatever legal purpose it may serve.</p>
                    <p>Issued this ${currentDate} at Dolores, Eastern Samar.</p>
                </div>
                
                <div class="signature-section">
                    <div class="signature-line"></div>
                    <p><strong>BUILDING OFFICIAL</strong></p>
                    <p>Municipality of Dolores, Eastern Samar</p>
                </div>
            `;
            
            reportContent.innerHTML = reportHTML;
            $('#officialReportModal').modal('show');
        }


        function closeOfficialReport(){
            document.getElementById("officialReportModal").style.display = "none";

        }

        // Function to print official report
        function printOfficialReport() {
            const printContent = document.getElementById('officialReportContent').innerHTML;
            const originalContent = document.body.innerHTML;
            
            document.body.innerHTML = `
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Official Building Permit Report</title>
                    <style>
                        body {
                            font-family: 'Times New Roman', Times, serif;
                            margin: 40px;
                            line-height: 1.4;
                            font-size: 14px;
                        }
                        .official-report-header {
                            text-align: center;
                            margin-bottom: 30px;
                            border-bottom: 2px solid #000;
                            padding-bottom: 20px;
                        }
                        .official-report-header h3 {
                            font-weight: bold;
                            margin-bottom: 8px;
                            font-size: 18px;
                        }
                        .official-report-header h5 {
                            margin-bottom: 8px;
                            font-size: 16px;
                        }
                        .official-report-header h4 {
                            margin-bottom: 8px;
                            font-size: 17px;
                        }
                        .official-report-header p {
                            margin: 0;
                            font-size: 14px;
                            margin-top: 10px;
                        }
                        .certification-statement {
                            margin: 30px 0;
                            text-align: justify;
                            line-height: 1.6;
                            font-size: 14px;
                        }
                        .signature-section {
                            margin-top: 80px;
                            text-align: center;
                        }
                        .signature-line {
                            width: 300px;
                            border-top: 1px solid #000;
                            margin: 60px auto 10px;
                        }
                        .print-table {
                            width: 100%;
                            border-collapse: collapse;
                            margin: 25px 0;
                            font-size: 12px;
                        }
                        .print-table th, .print-table td {
                            border: 1px solid #000;
                            padding: 8px 10px;
                            text-align: left;
                        }
                        .print-table th {
                            background-color: #f8f9fa;
                            font-weight: bold;
                        }
                        .print-table td {
                            vertical-align: top;
                        }
                        @media print {
                            body {
                                margin: 20px;
                            }
                            @page {
                                margin: 0.5in;
                            }
                        }
                    </style>
                </head>
                <body>
                    ${printContent}
                </body>
                </html>
            `;
            
            window.print();
            document.body.innerHTML = originalContent;
            // Don't reload the page to maintain state
        }

        // BAGONG FUNCTION: Updated viewDetails function na may start_date at end_date
        function viewDetails(appId, clientName, bpermitNo, permitName, location, dateSubmitted, startDate, endDate, projectStatus, permitStatus, applicationStatus, unifiedStatus) {
            // Set details in the modal
            document.getElementById('detailAppId').textContent = appId;
            document.getElementById('detailClientName').textContent = clientName || 'N/A';
            document.getElementById('detailBpermitNo').textContent = bpermitNo || 'N/A';
            document.getElementById('detailPermitName').textContent = permitName || 'N/A';
            document.getElementById('detailLocation').textContent = location || 'Not specified';
            document.getElementById('detailDateSubmitted').textContent = dateSubmitted ? new Date(dateSubmitted).toLocaleDateString() : 'Not available';
            
            // BAGONG DAGDAG: Set start date at end date
            document.getElementById('detailStartDate').textContent = startDate ? new Date(startDate).toLocaleDateString() : 'Not set';
            document.getElementById('detailEndDate').textContent = endDate ? new Date(endDate).toLocaleDateString() : 'Not set';
            
            // Set status information
            document.getElementById('detailProjectStatus').innerHTML = getStatusBadge(projectStatus, 'project');
            document.getElementById('detailPermitStatus').innerHTML = getStatusBadge(permitStatus, 'permit');
            document.getElementById('detailApplicationStatus').innerHTML = getStatusBadge(applicationStatus, 'application');
            document.getElementById('detailUnifiedStatus').innerHTML = getStatusBadge(unifiedStatus, 'unified');
            

            // Show the modal
            $('#viewDetailsModal').modal('show');
        }

        // Helper function to create status badges
        function getStatusBadge(status, type) {
            let badgeClass = 'badge-secondary';
            let statusText = status || 'unknown';
            
            switch(status) {
                case 'approved':
                case 'done':
                case 'project clear':
                    badgeClass = 'badge-success';
                    break;
                case 'pending':
                case 'for_review':
                    badgeClass = 'badge-warning';
                    break;
                case 'rejected':
                    badgeClass = 'badge-danger';
                    break;
                case 'processing':
                    badgeClass = 'badge-info';
                    break;
            }
            
            return `<span class="badge ${badgeClass}">${statusText}</span>`;
        }

        // Function to view requirements
        function viewRequirements(appId, folderName, bpermitNo) {
            currentFolderName = folderName;
            
            // Set basic information in the modal
            document.getElementById('reqAppId').textContent = appId;
            document.getElementById('reqBpermitNo').textContent = bpermitNo || 'N/A';
            document.getElementById('reqFolderName').textContent = folderName || 'No folder created';
            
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

        // Function to load requirements files via AJAX
        function loadRequirementsFiles(appId, folderName) {
            if (!folderName) {
                document.getElementById('requirementsList').innerHTML = '<div class="no-files">No requirements folder found for this application.</div>';
                document.getElementById('reqTotalFiles').textContent = '0';
                return;
            }

            $.ajax({
                url: 'reports.php',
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
            });
            
            container.innerHTML = html;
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

        // Download folder functionality (ZIP format)
        document.getElementById('downloadFolderBtn').addEventListener('click', function() {
            if (!currentFolderName) {
                alert('No folder to download');
                return;
            }
            
            // Create a form and submit it to trigger the download
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'reports.php';
            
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
            form.action = 'reports.php';
            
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

        // IMPROVED: Image Viewer Functions with better error handling
        function openImageViewer(fileName, imageUrl) {
            currentImageUrl = imageUrl;
            document.getElementById('imageViewerTitle').textContent = `Image Viewer - ${fileName}`;
            const modalImage = document.getElementById('modalImageView');
            
            // Set download button
            document.getElementById('downloadImageBtn').onclick = function() {
                downloadFile(imageUrl.replace('../', ''), fileName);
            };
            
            // Reset image and show loading
            modalImage.src = '';
            modalImage.alt = 'Loading...';
            modalImage.classList.remove('zoomed');
            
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
                if (!imageUrl.includes('reports.php')) {
                    const phpUrl = `reports.php?action=view_image&image_path=${encodeURIComponent(imageUrl.replace('../', ''))}`;
                    modalImage.src = phpUrl;
                }
            };
            
            modalImage.src = imageUrl;
            
            $('#imageViewerModal').modal('show');
        }

        function zoomImage() {
            const image = document.getElementById('modalImageView');
            image.classList.toggle('zoomed');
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