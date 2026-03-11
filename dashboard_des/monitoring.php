<?php
session_start();
include '../database/dbcon.php'; // Adjust path if needed
if (!isset($_SESSION['user_id']) ) {
    header("Location:login.php ");
    exit();
}

// Handle Cancel Approval
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_approval'])) {
    $application_id = mysqli_real_escape_string($conn, $_POST['application_id']);
    
    $update_sql = "UPDATE tbl_application SET  permit_status = 'Pending' WHERE application_id = '$application_id'";
    if (mysqli_query($conn, $update_sql)) {
        header("Location: monitoring.php?msg=approval_cancelled");
        exit();
    } else {
        echo "Error cancelling approval: " . mysqli_error($conn);
    }
}

// Handle Delete Application
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_application'])) {
    $application_id = mysqli_real_escape_string($conn, $_POST['application_id']);
    
    $delete_sql = "DELETE FROM tbl_application WHERE application_id = '$application_id'";
    if (mysqli_query($conn, $delete_sql)) {
        header("Location: monitoring.php?msg=deleted");
        exit();
    } else {
        echo "Error deleting application: " . mysqli_error($conn);
    }
}



// Handle Done Construction
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['done_construction'])) {
    $application_id = mysqli_real_escape_string($conn, $_POST['application_id']);
    $end_date = mysqli_real_escape_string($conn, $_POST['end_date']);
    
    $update_sql = "UPDATE tbl_application SET 
                  occupancy_status = 'approved',
                  application_status = 'done', 
                  project_status = 'done',
                  end_date = '$end_date'
                  WHERE application_id = '$application_id'";
    
    if (mysqli_query($conn, $update_sql)) {
        header("Location: monitoring.php?msg=construction_done");
        exit();
    } else {
        echo "Error updating project status: " . mysqli_error($conn);
    }
}





// Handle Occupancy Approval
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_occupancy'])) {
    $application_id = mysqli_real_escape_string($conn, $_POST['application_id']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    
    $update_sql = "UPDATE tbl_application SET 
                  occupancy_status = 'approved',
                  message = '$message',
                  project_status = 'done'
                  WHERE application_id = '$application_id'";
    
    if (mysqli_query($conn, $update_sql)) {
        header("Location: monitoring.php?msg=occupancy_approved");
        exit();
    } else {
        echo "Error approving occupancy: " . mysqli_error($conn);
    }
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
    
    // Setup path to OCCUPANCY requirements folder - CHANGED PATH
    $base_path = $_SERVER['DOCUMENT_ROOT'] . '/des_ts/des_tracking/client/occupancy_requirements/';
    $folder_path = $base_path . $folder_name . '/';
    
    // Check if folder exists
    if (!is_dir($folder_path)) {
        echo json_encode(['success' => false, 'message' => 'Occupancy requirements folder not found: ' . $folder_path]);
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
                
                // Use direct URL for images
                $file_url = '../client/occupancy_requirements/' . $folder_name . '/' . $file;
                $php_view_url = 'monitoring.php?action=view_occupancy_image&image_path=client/occupancy_requirements/' . $folder_name . '/' . $file;
                
                $files[] = [
                    'name' => $file,
                    'size' => filesize($file_path),
                    'modified' => date('Y-m-d H:i:s', filemtime($file_path)),
                    'folder' => $folder_name,
                    'extension' => $file_extension,
                    'type' => $file_type,
                    'url' => $file_url,
                    'php_view_url' => $php_view_url,
                    'direct_url' => $file_url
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

// Fetch data from tbl_application where permit_status AND application_status are approved
// Fetch data from tbl_application where permit_status AND application_status are approved
// Show records that are NOT done and occupancy is NOT approved (including null/empty)
$sql = "SELECT application_id, bpermit_no, permit_name, permit_status, application_status, 
               visit_schedule, message, firstname,lastname, mi, application_date, occupancy_requirements, 
               project_status, before_image, after_image, project_location, occupancy_status, start_date
        FROM tbl_application 
        WHERE permit_status = 'approved' 
        
        AND (occupancy_status != 'approved' OR occupancy_status IS NULL OR occupancy_status = '')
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

/*
if(isset($_FILES['before_image']) && $_FILES['before_image']['error'] === 0){

    $file_name = mysqli_real_escape_string($conn, $_FILES['before_image']['name']);
    $temp = $_FILES['before_image']['tmp_name'];
    $folder = "before_after/images/".$file_name;

    foreach($application_data as $row){
        
        $num = $row["application_id"];

        if(move_uploaded_file($temp, $folder)){
            $application_id = mysqli_real_escape_string($conn, $_POST['application_id']);
            $query = mysqli_query($conn, "UPDATE tbl_application SET before_image = '$file_name' WHERE application_id = '$num'");
        }

    }
} else {
    echo "No file uploaded or upload error.";
}
*/


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_images'])) {

       
        $application_id = $_POST["applicationId"];

        $uploadDir = "before_after/images/";
        $before_img = "before_after/b_img/";
        $after_img = "before_after/f_img/";

        // Ensure directory exists
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $fieldsToUpdate = [];
        
        // Handle Before Image
        if (isset($_FILES['before_image']) && $_FILES['before_image']['error'] === 0) {
            $beforeTmp = $_FILES['before_image']['tmp_name'];
            $beforeName = time() . "_before_" . basename($_FILES['before_image']['name']);
            $beforePath = $before_img . $beforeName;

            if (move_uploaded_file($beforeTmp, $beforePath)) {
                $fieldsToUpdate[] = "before_image = '$beforeName'";
            }
        }

        // Handle After Image
        if (isset($_FILES['after_image']) && $_FILES['after_image']['error'] === 0) {
            $afterTmp = $_FILES['after_image']['tmp_name'];
            $afterName = time() . "_after_" . basename($_FILES['after_image']['name']);
            $afterPath = $after_img . $afterName;

            if (move_uploaded_file($afterTmp, $afterPath)) {
                $fieldsToUpdate[] = "after_image = '$afterName'";
            }
        }

        // Update database if at least one image uploaded
        if (!empty($fieldsToUpdate)) {
            $updateSql = "UPDATE tbl_application SET " . implode(", ", $fieldsToUpdate) . " WHERE application_id = '$application_id'";
            if (mysqli_query($conn, $updateSql)) {
                header("Location: monitoring.php");
            }
        }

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

    <title>SB Admin 2 - Tables</title>

    <!-- Custom fonts for this template -->
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link
        href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
        rel="stylesheet">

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
        }
        .requirements-container {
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
        .file-item {
            display: flex;
            align-items: center;
            padding: 10px;
            border: 1px solid #e3e6f0;
            border-radius: 5px;
            margin-bottom: 10px;
            background: #f8f9fc;
        }
        .required-field::after {
            content: " *";
            color: red;
        }
        .image-preview {
            width: 100px;
            height: 80px;
            object-fit: cover;
            border-radius: 5px;
            cursor: pointer;
            border: 1px solid #dee2e6;
        }
        .image-preview:hover {
            border-color: #007bff;
            transform: scale(1.05);
            transition: all 0.3s ease;
        }
        .file-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        .file-card {
            border: 1px solid #e3e6f0;
            border-radius: 8px;
            padding: 10px;
            text-align: center;
            background: white;
            transition: all 0.3s ease;
        }
        .file-card:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .status-badge {
            font-size: 0.8em;
            padding: 4px 8px;
        }
        .btn-occupancy {
            background-color: #6f42c1;
            border-color: #6f42c1;
            color: white;
        }
        .btn-occupancy:hover {
            background-color: #5a2d91;
            border-color: #5a2d91;
        }

        #mapContainer {
            overflow: hidden;
        }

    </style>

            
    <style>
.drawing-tools {
    position: absolute;
    top: 15px;
    right: 15px;
    z-index: 1001;
    display: flex;
    gap: 8px;
    background: rgba(255, 255, 255, 0.9);
    padding: 5px 10px;
    border-radius: 8px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.2);
}

.btn-icon {
    width: 40px;
    height: 30px; /* consistent height */
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    border-radius: 6px;
    font-size: 16px;
    transition: transform 0.2s, background-color 0.2s;
}

.btn-icon:hover {
    transform: scale(1.1);
}



.btn-close-map {
    position: absolute;
    top: 12px;
    right: 15px;
    width: 40px;
    height: 30px;
    gap: 0;
    background-color: #e74c3c;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 6px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.3);
    z-index: 1002;
    transition: transform 0.2s;
}

.btn-close-map:hover {
    transform: scale(1.1);
}


    </style>



    <link rel="stylesheet" href="css/projDetails_img.css"/>

    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet-draw/dist/leaflet.draw.css" />

    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-draw/dist/leaflet.draw.js"></script>


</head>

<body id="page-top">

    <!-- Page Wrapper -->
    <div id="wrapper">

        <!-- Sidebar -->
        <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">

            <!-- Sidebar - Brand -->
            <a class="sidebar-brand d-flex align-items-center justify-content-center" href="index.html">
                <div class="sidebar-brand-icon rotate-n-15">
                    <i class="fas fa-laugh-wink"></i>
                </div>
                <div class="sidebar-brand-text mx-1">Welcome Admin</div>
            </a>

            <!-- Divider -->
            <hr class="sidebar-divider my-0">

            <!-- Nav Item - Dashboard -->
           <li class="nav-item ">
    <a class="nav-link" href="dashboard.php">
        <i class="fas fa-fw fa-tachometer-alt"></i>
        <span>Dashboard</span></a>
</li>

<!-- Nav Item - Application Requests -->
<li class="nav-item">
<a class="nav-link" href="application.php">
        <i class="fas fa-fw fa-file-alt"></i>
        <span>Application Requests</span></a>
</li>

<!-- Nav Item - Projects Monitoring -->
<li class="nav-item active">
    <a class="nav-link" href="monitoring.php">
        <i class="fas fa-fw fa-project-diagram"></i>
        <span>Projects Monitoring</span></a>
</li>

<!-- Nav Item - Clients History -->
<li class="nav-item ">
    <a class="nav-link" href="history.php">
        <i class="fas fa-fw fa-users"></i>
        <span>Clients History</span></a>
</li>

<!-- Nav Item - Accounts / User Management -->
<li class="nav-item">
    <a class="nav-link" href="accounts.php">
        <i class="fas fa-fw fa-user-cog"></i>
        <span>Accounts</span></a>
</li>

<!-- Nav Item - Reports -->
<li class="nav-item">
    <a class="nav-link" href="reports.php">
        <i class="fas fa-fw fa-chart-bar"></i>
        <span>Reports</span></a>
</li>

           <!-- Divider -->
            <hr class="sidebar-divider d-none d-md-block">

            <!-- Sidebar Toggler (Sidebar) -->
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

                    <!-- Sidebar Toggle (Topbar) -->
                    <form class="form-inline">
                        <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                            <i class="fa fa-bars"></i>
                        </button>
                    </form>

                
                    <!-- Topbar Navbar -->
                    <ul class="navbar-nav ml-auto">

                        <!-- Nav Item - Search Dropdown (Visible Only XS) -->
                        <li class="nav-item dropdown no-arrow d-sm-none">
                            <a class="nav-link dropdown-toggle" href="#" id="searchDropdown" role="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-search fa-fw"></i>
                            </a>
                            <!-- Dropdown - Messages -->
                            <div class="dropdown-menu dropdown-menu-right p-3 shadow animated--grow-in"
                                aria-labelledby="searchDropdown">
                                <form class="form-inline mr-auto w-100 navbar-search">
                                    <div class="input-group">
                                        <input type="text" class="form-control bg-light border-0 small"
                                            placeholder="Search for..." aria-label="Search"
                                            aria-describedby="basic-addon2">
                                        <div class="input-group-append">
                                            <button class="btn btn-primary" type="button">
                                                <i class="fas fa-search fa-sm"></i>
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </li>

                        <!-- Nav Item - User Information -->
                        <li class="nav-item dropdown no-arrow">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="mr-2 d-none d-lg-inline text-gray-600 small">  <?php echo htmlspecialchars($_SESSION['fullname']); ?></span>
                                <img class="img-profile rounded-circle"
                                    src="img/undraw_profile.svg">
                            </a>
                            <!-- Dropdown - User Information -->
                            <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in"
                                aria-labelledby="userDropdown">
                             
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

                    <!-- Page Heading -->
                 
                    <!-- DataTales Example -->
                <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Projects Monitoring - Approved Applications</h6>
                        </div>

                        <div class="card-body">


                        <div id="search_map" style="margin-bottom:10px; display: none;">
                            <input type="text" id="barangaySearch"
                                class="form-control"
                                placeholder="Enter Barangay name (e.g. Barangay 2 or Dapdap)">
                            <button class="btn btn-primary mt-2"
                                onclick="searchBarangay()">
                                Search Barangay
                            </button>
                                
                            <!-- Close Map Button (distinct style) -->
                            <button id="closeMapBtn" class="btn btn-danger btn-close-map" title="Close Map">
                                <i class="fas fa-times"></i>
                            </button>

                        </div>


                        <div id="mapContainer"
                            style="display:none; width:100%; height:500px; position:relative;">

                        <div class="drawing-tools d-flex">
                            <!-- Draw Button -->
                            <button id="draw-btn" onclick="enableDrawMode()" class="btn btn-primary btn-icon" title="Draw Mode">
                                <i class="fas fa-pencil-alt"></i>
                            </button>

                            <!-- Erase Button -->
                            <button id="erase-btn" onclick="setMode('erase')" class="btn btn-warning btn-icon" title="Erase Mode">
                                <i class="fas fa-eraser"></i>
                            </button>

                            <!-- Disable Draw Button -->
                            <button id="disable-btn" onclick="disableDrawMode()" class="btn btn-secondary btn-icon" title="Exit Draw Mode" disabled>
                                <i class="fas fa-ban"></i>
                            </button>

                            <!-- Capture Button (consistent style) -->
                            <button id="capture-btn" onclick="alert('Please use Windows + Shift + S to screenshot the map view.')" 
                                    class="btn btn-success btn-icon" 
                                    title="Capture Map View">
                                <i class="fas fa-camera"></i>
                            </button>

                            <!-- Clear Button -->
                            <button onclick="clearCanvas()" class="btn btn-danger btn-icon" title="Clear Canvas">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>

                                <!-- DRAWING TOOLS
                                <div style="position:absolute; top:15px; right:80px; z-index:1001;">
                                    <button id="draw-btn" onclick="enableDrawMode()" class="btn btn-primary btn-sm">Draw</button>
                                    <button disabled id="disable-btn" onclick="disableDrawMode()" class="btn btn-secondary btn-sm">Disable Draw</button>
                                    <button onclick="setMode('erase')" class="btn btn-warning btn-sm">Erase</button>
                                    <button onclick="clearCanvas()" class="btn btn-danger btn-sm">Clear</button>
                                    <button onclick="saveDrawing()" class="btn btn-success btn-sm">Save</button>
                                    <button onclick="captureFullMap()" class="btn btn-success btn-sm">
                                        Capture Drawing
                                    </button>

                                </div> -->


                                <!-- DRAWING CANVAS                            <canvas id="drawCanvas"
                                        style="position:absolute; top:0; left:0; z-index:1000; width:100%; height:100%; pointer-events: none;">
                                </canvas>  -->


                            <canvas id="drawCanvas" style=" position:absolute; top:0; left:0; z-index:1000; width:100%; height:100%; pointer-events: none; "></canvas>

                            

                            <!--<img id="mapPin"
                                src="data:image/svg+xml;utf8,
                                <svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'>
                                <path fill='%23007BFF'
                                    d='M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z'/>
                                <circle cx='12' cy='9' r='2.5' fill='white'/>
                                </svg>"
                                style="
                                    position:absolute;
                                    width:34px;
                                    height:34px;
                                    cursor: grab;
                                    z-index:1003;
                                    user-select:none;
                                    display:none;
                                "> -->




                                <iframe id="vdMap"
                                    width="100%" height="100%"
                                    style="border:0;"
                                    loading="lazy"
                                    allowfullscreen>
                                </iframe>
                        </div>


                        <div class="table-responsive" >
                            <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                                <thead>
                                    <tr>
                                        <th>Project ID</th>      
                                        <th>Client Name</th>
                                        <th>Building Permit No.</th>
                                        <th>Permit Name</th>
                                        <th>Date Submitted</th>
                                        <th>Location of Construction</th>
                                        <th>Visit Schedule</th>
                                        <th>Occupancy Status</th>
                                        <th>Project Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($application_data)): ?>
                                        <?php foreach ($application_data as $row): ?>

                                            <tr data-app-id="<?php echo $row['application_id']; ?>">
                                                <td><?php echo htmlspecialchars($row['application_id']); ?></td>
                                            <td><?php echo htmlspecialchars($row['firstname'] . ' ' . $row['lastname']); ?></td>
                                                <td><?php echo htmlspecialchars($row['bpermit_no']); ?></td>
                                                <td>
                                                    <?php if (!empty($row['permit_name'])): ?>
                                                        <span class="badge badge-info"><?php echo htmlspecialchars($row['permit_name']); ?></span>
                                                    <?php else: ?>
                                                        <span class="text-muted">No Permit</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo date('Y/m/d', strtotime($row['application_date'])); ?></td>
                                                <td><?php echo htmlspecialchars($row['project_location'] ?? 'Not specified'); ?></td>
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
                                                    <?php 
                                                    $occupancy_status_class = '';
                                                    switch($row['occupancy_status']) {
                                                        case 'approved':
                                                            $occupancy_status_class = 'badge-success';
                                                            break;
                                                        case 'pending':
                                                            $occupancy_status_class = 'badge-warning';
                                                            break;
                                                        case 'rejected':
                                                            $occupancy_status_class = 'badge-danger';
                                                            break;
                                                        default:
                                                            $occupancy_status_class = 'badge-secondary';
                                                    }
                                                    $occupancy_status_text = $row['occupancy_status'] ? ucfirst($row['occupancy_status']) : 'Pending';
                                                    ?>
                                                    <span class="badge <?php echo $occupancy_status_class; ?> status-badge">
                                                        <?php echo $occupancy_status_text; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $project_status_class = '';
                                                    switch($row['project_status']) {
                                                        case 'done':
                                                            $project_status_class = 'badge-success';
                                                            break;
                                                        case 'in_progress':
                                                            $project_status_class = 'badge-primary';
                                                            break;
                                                        case 'not_started':
                                                            $project_status_class = 'badge-secondary';
                                                            break;
                                                        default:
                                                            $project_status_class = 'badge-secondary';
                                                    }
                                                    $project_status_text = $row['project_status'] ? ucfirst(str_replace('_', ' ', $row['project_status'])) : 'On Going';
                                                    ?>
                                                    <span class="badge <?php echo $project_status_class; ?> status-badge">
                                                        <?php echo $project_status_text; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="d-flex justify-content-center">

                                                    
                                                <button class="btn btn-dark btn-icon"
                                                    onclick="openStreetViewBySearch('<?php echo $row['application_id']; ?>')"
                                                    title="View Map">
                                                    <i class="fas fa-map-marked-alt"></i>
                                                </button>

                                                                                                                
                                                        <button class="btn btn-primary btn-icon" onclick="viewDetails(<?php echo $row['application_id']; ?>, '<?php echo $row['firstname'].' '.$row['lastname']; ?>', '<?php echo $row['bpermit_no']; ?>', '<?php echo $row['permit_name']; ?>', '<?php echo $row['project_location'] ?? ''; ?>', '<?php echo $row['visit_schedule']; ?>', '<?php echo $row['project_status']; ?>', '<?php echo $row['occupancy_status']; ?>', '<?php echo $row['before_image'];?>', '<?php echo $row['after_image']; ?>')" title="View Details">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        
                                                        <!-- View Occupancy Requirements Button -->
                                                        <button class="btn btn-info btn-icon" onclick="viewOccupancyRequirements(<?php echo $row['application_id']; ?>, '<?php echo $row['occupancy_requirements']; ?>', '<?php echo $row['bpermit_no']; ?>', '<?php echo $row['occupancy_status']; ?>')" title="View Occupancy Requirements">
                                                            <i class="fas fa-folder-open"></i>
                                                        </button>
                                                        
                                                        <!-- Occupancy Button - NEW BUTTON -->
                                                        <button class="btn btn-occupancy btn-icon" onclick="goToOccupancy('<?php echo $row['bpermit_no']; ?>')" title="Go to Occupancy Form">
                                                            <i class="fas fa-home"></i>
                                                        </button>
                                                        
                                                        <!-- Done Construction Button -->
                                                        <button class="btn btn-success btn-icon" onclick="markAsDone(<?php echo $row['application_id']; ?>)" title="Mark as Done Construction">
                                                            <i class="fas fa-check-circle"></i>
                                                        </button>
                                                        
                                                        <!-- Delete Button -->
                                                        <button class="btn btn-danger btn-icon" onclick="deleteApplication(<?php echo $row['application_id']; ?>)" title="Delete Application">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>

                                            

                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="10" class="text-center">No approved applications found for monitoring.</td>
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

 <!-- VIEW DETAILS MODAL -->
<div class="modal fade" id="viewDetailsModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">

            <!-- HEADER -->
            <div class="modal-header">
                <h5 class="modal-title">Project Details</h5>
                <button class="close" type="button" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>

            <!-- BODY -->
            <div class="modal-body">

                <div class="row">

                    <!-- LEFT SIDE - PROJECT INFO -->
                    <div class="col-md-6">
                        <h6>Project Information</h6>
                        <table class="table table-bordered table-sm">
                            <tr><th width="40%">Application ID:</th><td id="detailAppId">-</td></tr>
                            <tr><th>Client Name:</th><td id="detailClientName">-</td></tr>
                            <tr><th>Building Permit No:</th><td id="detailBpermitNo">-</td></tr>
                            <tr><th>Permit Name:</th><td id="detailPermitName">-</td></tr>
                            <tr><th>Location:</th><td id="detailLocation">-</td></tr>
                            <tr><th>Visit Schedule:</th><td id="detailVisitSchedule">-</td></tr>
                            <tr><th>Occupancy Status:</th><td id="detailOccupancyStatus">-</td></tr>
                            <tr><th>Project Status:</th><td id="detailProjectStatus">-</td></tr>
                        </table>
                    </div>

                    <!-- RIGHT SIDE - IMAGES -->
                    <div class="col-md-6">

                        <h5 class="mb-3">Project Images</h5>

                     <form action="monitoring.php" method="POST" enctype="multipart/form-data">

                       <?php
                            /*
                            $application_id = 66;
                            $beforeImage = '';
                            $afterImage = '';

                            if ($application_id) {
                                $sql = "SELECT before_image, after_image FROM tbl_application WHERE application_id = '$application_id' LIMIT 1";
                                $result = mysqli_query($conn, $sql);
                                if ($result && mysqli_num_rows($result) > 0) {
                                    $row = mysqli_fetch_assoc($result);
                                    $beforeImage = !empty($row['before_image']) ? "before_after/b_img/" . $row['before_image'] : '';
                                    $afterImage  = !empty($row['after_image']) ? "before_after/f_img/" . $row['after_image'] : '';
                                }
                            }
                            */
                        ?>

                        <!-- IMAGE ROW -->
                        <div class="row">

                            <!-- BEFORE IMAGE -->
                            <div class="col-md-6 mb-4 text-center">
                                <h6 class="text-muted">Map</h6>
                                <div class="image-wrapper-large">
                                    <img id="beforeImage" src="" alt="Before Image" 
                                        onclick="showPreview(this.src);" style="max-width:100%; max-height:300px;">
                                </div>

                                <input type="file" name="before_image" id="beforeUpload" class="d-none" accept="image/*">
                                <button class="btn btn-primary btn-sm mt-2" type="button"
                                        onclick="document.getElementById('beforeUpload').click();">
                                    Upload Map Image
                                </button>
                            </div>

                            <!-- AFTER IMAGE -->
                            <div class="col-md-6 mb-4 text-center">
                                <h6 class="text-muted">Starting Project</h6>
                                <div class="image-wrapper-large">
                                    <img id="afterImage" src="" alt="After Image" 
                                        onclick="showPreview(this.src);" style="max-width:100%; max-height:300px;">
                                </div>

                                <input type="file" name="after_image" id="afterUpload" class="d-none" accept="image/*">
                                <button class="btn btn-primary btn-sm mt-2" type="button"
                                        onclick="document.getElementById('afterUpload').click();">
                                    Upload Starting Project Image
                                </button>
                            </div>

                        </div>


                        <!-- SAVE FORM -->
                             <input type="hidden" name="applicationId" id="applicationId">

                            <button type="submit" name="save_images" class="btn btn-success mt-3">Save Images</button>
                     </form>


                    </div>

                </div>

            </div>

            <!-- FOOTER -->
            <div class="modal-footer">

                <form id="cancelApprovalForm" method="POST" action="monitoring.php" style="display:inline;">
                    <input type="hidden" name="application_id" id="cancelAppId">
                    <button type="submit" name="cancel_approval" class="btn btn-warning"
                        onclick="return confirm('Cancel approval?')">
                        Cancel Approval
                    </button>
                </form>

                <button class="btn btn-secondary" type="button" data-dismiss="modal">Close</button>

            </div>

        </div>
    </div>
</div>



<!-- IMAGE PREVIEW MODAL -->
<div class="modal fade" id="imagePreviewModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Image Preview</h5>
                <button class="close" type="button" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>

            <div class="modal-body text-center">
                <img id="previewImage" src="" class="img-fluid rounded" style="max-height: 80vh;">
            </div>

        </div>
    </div>
</div>


    <!-- Occupancy Requirements Modal with Approval -->
    <div class="modal fade" id="occupancyRequirementsModal" tabindex="-1" role="dialog" aria-labelledby="occupancyRequirementsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="occupancyRequirementsModalLabel">View Occupancy Requirements & Approval</h5>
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
                                    <th>Occupancy Status:</th>
                                    <td id="reqOccupancyStatus">-</td>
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
                        <div class="col-md-6">
                            <h6>Occupancy Approval</h6>
                            <form id="approveOccupancyForm" method="POST" action="monitoring.php">
                                <input type="hidden" name="application_id" id="approveOccupancyAppId">
                                <div class="form-group">
                                    <label for="message">Approval Message:</label>
                                    <textarea class="form-control" id="message" name="message" rows="4" required placeholder="Enter approval message for the client..."></textarea>
                                    <small class="form-text text-muted">This message will be sent to the client.</small>
                                </div>
                                <button type="submit" name="approve_occupancy" class="btn btn-success btn-block" id="approveOccupancyBtn">
                                    <i class="fas fa-check"></i> Approve Occupancy
                                </button>
                                <div id="approveStatusInfo" class="mt-2"></div>
                            </form>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <h6>Uploaded Occupancy Requirements</h6>
                    <button class="btn btn-success download-folder-btn" id="downloadFolderBtn" style="display: none; background:white; border:none;">
                      
                    </button>
                    <div class="requirements-container">
                        <div id="requirementsList" class="file-list">
                            <div class="no-files">Select a project to view occupancy requirements</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Done Construction Modal -->
    <div class="modal fade" id="doneConstructionModal" tabindex="-1" role="dialog" aria-labelledby="doneConstructionModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="doneConstructionModalLabel">Mark Project as Done</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>


                <form id="doneConstructionForm" method="POST" action="monitoring.php">
                    <div class="modal-body">
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i> 
                            <strong>Note:</strong> This action will mark the project as completed and remove it from monitoring.
                        </div>
                        
                        <div class="alert alert-info">
                            <p><strong>Application ID:</strong> <span id="doneAppId"></span></p>
                            <p><strong>Building Permit:</strong> <span id="doneBpermitNo"></span></p>
                        </div>
                        
                        <div class="form-group">
                            <label for="end_date" class="required-field">End Date of Construction:</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" required>
                            <small class="form-text text-muted">Required field</small>
                        </div>
                        
                        <input type="hidden" name="application_id" id="doneConstructionAppId">
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
                        <button type="submit" name="done_construction" class="btn btn-success">Mark as Done</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Image Viewer Modal -->
    <div class="modal fade" id="imageViewerModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="imageViewerTitle">Image Viewer</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body text-center">
                    <img id="modalImageView" src="" alt="Image Viewer" class="img-fluid" style="max-height: 70vh;">
                </div>
                <div class="modal-footer">
                    <a href="#" class="btn btn-primary btn-sm" id="downloadImageBtn">Download This Image</a>
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>




<script>
    const mapContainer = document.getElementById('mapContainer');
    const showMapBtn = document.getElementById('showMapBtn');
    const closeMapBtn = document.getElementById('closeMapBtn');
        
    let currentApplicationId = '';
    let canvas, ctx;
    let drawing = false;
    let mode = 'none'; // default off
    let drawingKey = '';

    let pin = null;
    let isDraggingPin = false;
    let offsetX = 0;
    let offsetY = 0;

    // Close map button
    closeMapBtn.addEventListener('click', () => {
        mapContainer.style.display = 'none';
        document.getElementById('search_map').style.display = "none";
        document.getElementById('barangaySearch').value = "";
    });

    // Enable/disable iframe interaction
    function disableMapInteraction() {
        const iframe = document.getElementById('vdMap');
        iframe.style.pointerEvents = 'none';
    }

    function enableMapInteraction() {
        const iframe = document.getElementById('vdMap');
        iframe.style.pointerEvents = 'auto';
    }

    // Set cursor mode
    function setMode(m) {
        mode = m;
        const canvas = document.getElementById('drawCanvas');

        canvas.classList.remove('cursor-draw', 'cursor-erase', 'cursor-default');

        if (mode === 'draw') {
            canvas.classList.add('cursor-draw');
        } else if (mode === 'erase') {
            canvas.style.pointerEvents = 'auto';
            canvas.style.cursor = "url('icons/eraser.png') 4 40, auto";
            document.getElementById("disable-btn").disabled = false;
            canvas.classList.add('cursor-erase');
        } else {
            canvas.classList.add('cursor-default');
        }
    }

    // Enable/Disable draw mode
    function enableDrawMode() {
        const canvas = document.getElementById('drawCanvas');
        canvas.style.cursor = "url('icons/draw.png') 4 40, auto";
        canvas.style.pointerEvents = 'auto';
        document.getElementById("draw-btn").disabled = true;
        document.getElementById("disable-btn").disabled = false;
        setMode('draw');
    }

    function disableDrawMode() {
        const canvas = document.getElementById('drawCanvas');
        canvas.style.cursor = "pointer";
        canvas.style.pointerEvents = 'none';
        document.getElementById("draw-btn").disabled = false;
        document.getElementById("disable-btn").disabled = true;
        setMode('none');
    }

    // Pin initialization
    function initPin() {
        pin = document.getElementById("mapPin");
        pin.style.display = "block";
        pin.ondragstart = () => false;

        pin.style.left = "50%";
        pin.style.top = "50%";
        pin.style.transform = "translate(-50%, -100%)";

        pin.addEventListener("mousedown", (e) => {
            isDraggingPin = true;
            offsetX = e.offsetX;
            offsetY = e.offsetY;
            pin.style.cursor = "grabbing";
        });

        document.addEventListener("mousemove", (e) => {
            if (!isDraggingPin) return;

            const map = document.getElementById("mapContainer");
            const rect = map.getBoundingClientRect();

            let x = e.clientX - rect.left - offsetX;
            let y = e.clientY - rect.top - offsetY;

            const minX = 0;
            const minY = 0;
            const maxX = map.offsetWidth - pin.offsetWidth;
            const maxY = map.offsetHeight - pin.offsetHeight;

            x = Math.max(minX, Math.min(x, maxX));
            y = Math.max(minY, Math.min(y, maxY));

            pin.style.left = x + "px";
            pin.style.top = y + "px";
            pin.style.transform = "none";
        });

        document.addEventListener("mouseup", () => {
            if (isDraggingPin) {
                isDraggingPin = false;
                pin.style.cursor = "grab";
                savePin();
            }
        });
    }

    // Save/Load pin position
    function savePin() {
        if (!drawingKey || !pin) return;

        const pos = { left: pin.style.left, top: pin.style.top };
        localStorage.setItem(drawingKey + "_pin", JSON.stringify(pos));
    }

    function loadPin() {
        if (!drawingKey || !pin) return;

        const saved = localStorage.getItem(drawingKey + "_pin");
        if (!saved) return;

        const pos = JSON.parse(saved);
        pin.style.left = pos.left;
        pin.style.top = pos.top;
        pin.style.transform = "none";
    }

    // Save/Load drawing
    function saveDrawing() {
        if (!drawingKey) return;

        const canvas = document.getElementById('drawCanvas');
        localStorage.setItem(drawingKey, canvas.toDataURL("image/png"));
        alert("Drawing saved for this project!");
    }

    function loadDrawing() {
        if (!drawingKey) return;

        const saved = localStorage.getItem(drawingKey);
        if (!saved) return;

        const img = new Image();
        img.onload = () => {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(img, 0, 0);
        };
        img.src = saved;
    }

    // Canvas initialization
    function initCanvas() {
        canvas = document.getElementById('drawCanvas');
        ctx = canvas.getContext('2d');

        const map = document.getElementById('mapContainer');
        canvas.width = map.offsetWidth;
        canvas.height = map.offsetHeight;

        ctx.lineWidth = 3;
        ctx.lineCap = 'round';

        canvas.addEventListener('mousedown', startDraw);
        canvas.addEventListener('mousemove', draw);
        canvas.addEventListener('mouseup', stopDraw);
        canvas.addEventListener('mouseleave', stopDraw);
    }

    // Drawing functions
    function startDraw(e) {
        drawing = true;
        ctx.beginPath();
        ctx.moveTo(e.offsetX, e.offsetY);
    }

    function draw(e) {
        if (!drawing) return;

        if (mode === 'draw') {
            ctx.globalCompositeOperation = 'source-over';
            ctx.strokeStyle = 'red';
            ctx.lineWidth = 3;
        } else if (mode === 'erase') {
            ctx.globalCompositeOperation = 'destination-out';
            ctx.lineWidth = 20;
        } else return;

        ctx.lineTo(e.offsetX, e.offsetY);
        ctx.stroke();
    }

    function stopDraw() {
        drawing = false;
    }

    function clearCanvas() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
    }

    // Search function
    function searchBarangay() {
        const barangay = document.getElementById("barangaySearch").value;
        if (!barangay) {
            alert("Please enter a barangay name.");
            return;
        }
        const fullLocation = barangay + ", Dolores, Eastern Samar, Philippines";
        document.getElementById("vdMap").src =
            `https://www.google.com/maps?q=${encodeURIComponent(fullLocation)}&t=k&z=17&output=embed`;
    }

    // Open map with search
    function openStreetViewBySearch(applicationId) {
        document.getElementById('search_map').style.display = "block";
        currentApplicationId = applicationId;
        drawingKey = `mapDrawing_application_${applicationId}`;

        document.getElementById("mapContainer").style.display = "block";

        document.getElementById("vdMap").src =
            "https://www.google.com/maps?q=Dolores, Eastern Samar, Philippines&t=k&z=15&output=embed";

        setTimeout(() => {
            initCanvas();
            loadDrawing();
            initPin();
            loadPin();
            setMode('none');
            document.getElementById('drawCanvas').style.pointerEvents = 'none';
        }, 500);
    }

</script>


<!--
<script>
function openStreetView(location) {

    if (!location) {
        alert('No location available for this project.');
        return;
    }
 
    const place = ", Dolores, Eastern Samar, Philippines";

    // Ipakita ang container
    const container = document.getElementById("mapContainer");
    container.style.display = "block";

    // I-set ang iframe source (satellite / street view fallback)
    const satelliteUrl = `https://www.google.com/maps?q=${encodeURIComponent(location + place)}&t=k&z=20&output=embed`;
    document.getElementById("vdMap").src = satelliteUrl;

    // Open sa bagong tab (optional)
    //const mapsUrl = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(location)}`;
    //window.open(mapsUrl, '_blank');
}
</script> -->

    <script src="js/projDetails_img.js"></script>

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

    <!-- Page level custom scripts -->
    <script src="js/demo/datatables-demo.js"></script>

    <script>
        // Global variables
        let currentFolderName = '';
        let currentOccupancyStatus = '';

        // Function to go to Occupancy form - NEW FUNCTION
        function goToOccupancy(bpermitNo) {
            if (!bpermitNo) {
                alert('No building permit number found!');
                return;
            }
            
            // Redirect to occupancy.php with bpermit_no as parameter
            window.location.href = 'forms/occupancy.php?bpermit_no=' + encodeURIComponent(bpermitNo);
        }

        // Function to view details
        function viewDetails(appId, clientName, bpermitNo, permitName, location, visitSchedule, projectStatus, occupancyStatus, beforeImage, afterImage) {
            
            
            
            // Set details in the modal
            document.getElementById('detailAppId').textContent = appId;
            document.getElementById('detailClientName').textContent = clientName || 'N/A';
            document.getElementById('detailBpermitNo').textContent = bpermitNo || 'N/A';
            document.getElementById('detailPermitName').textContent = permitName || 'N/A';
            document.getElementById('detailLocation').textContent = location || 'Not specified';
            document.getElementById('detailVisitSchedule').textContent = visitSchedule && visitSchedule != '0000-00-00' ? visitSchedule : 'Not scheduled';
            document.getElementById('detailOccupancyStatus').textContent = occupancyStatus ? occupancyStatus.toUpperCase() : 'PENDING';
            document.getElementById('detailProjectStatus').textContent = projectStatus ? projectStatus.replace('_', ' ').toUpperCase() : 'NOT STARTED';
            

            // Set application ID for cancel approval form
            document.getElementById('cancelAppId').value = appId;
            document.getElementById('applicationId').value = appId;
            
            // Set Before and After images if available
            if (beforeImage) {
                document.getElementById('beforeImage').src = "before_after/b_img/" + beforeImage; // Assuming 'detailBeforeImage' is the ID for the before image element
                document.getElementById('beforeImage').style.display = 'block'; // Show image if exists
            }else{
                document.getElementById('beforeImage').src = "before_after/defaultPic/no_image.png";
            }

            if (afterImage) {
                document.getElementById('afterImage').src = "before_after/f_img/" + afterImage; // Assuming 'detailAfterImage' is the ID for the after image element
                document.getElementById('afterImage').style.display = 'block'; // Show image if exists
            }else{
                document.getElementById('afterImage').src = "before_after/defaultPic/no_image.png";
            }
            

            // Show the modal
            $('#viewDetailsModal').modal('show');
        }

        // Function to view occupancy requirements
        function viewOccupancyRequirements(appId, folderName, bpermitNo, occupancyStatus) {
            currentFolderName = folderName;
            currentOccupancyStatus = occupancyStatus;
            
            // Set basic information in the modal
            document.getElementById('reqAppId').textContent = appId;
            document.getElementById('reqBpermitNo').textContent = bpermitNo || 'N/A';
            document.getElementById('reqOccupancyStatus').textContent = occupancyStatus ? occupancyStatus.toUpperCase() : 'PENDING';
            document.getElementById('reqFolderName').textContent = folderName || 'No folder created';
            
            // Set application ID for approval form
            document.getElementById('approveOccupancyAppId').value = appId;
            
            // Update approval button based on current status
            updateApprovalButton(occupancyStatus);
            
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
            $('#occupancyRequirementsModal').modal('show');
            
            // Load files via AJAX
            loadOccupancyRequirementsFiles(appId, folderName);
        }

        // Function to update approval button based on occupancy status
        function updateApprovalButton(occupancyStatus) {
            const approveBtn = document.getElementById('approveOccupancyBtn');
            const statusInfo = document.getElementById('approveStatusInfo');
            
            if (occupancyStatus === 'approved') {
                approveBtn.disabled = true;
                approveBtn.innerHTML = '<i class="fas fa-check"></i> Already Approved';
                approveBtn.classList.remove('btn-success');
                approveBtn.classList.add('btn-secondary');
                statusInfo.innerHTML = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Occupancy already approved</div>';
            } else {
                approveBtn.disabled = false;
                approveBtn.innerHTML = '<i class="fas fa-check"></i> Approve Occupancy';
                approveBtn.classList.remove('btn-secondary');
                approveBtn.classList.add('btn-success');
                statusInfo.innerHTML = '<div class="alert alert-info"><i class="fas fa-info-circle"></i> Ready for occupancy approval</div>';
            }
        }

        // Function to mark as done construction - FIXED VERSION
        function markAsDone(appId) {
            // Find the table row with the matching application ID
            const row = document.querySelector(`tr[data-app-id="${appId}"]`);
            if (!row) {
                console.error('Row not found for application ID:', appId);
                alert('Error: Application not found');
                return;
            }
            
            // Get the building permit number from the row
            const bpermitNo = row.cells[2].textContent;
            
            // Set details in the modal
            document.getElementById('doneAppId').textContent = appId;
            document.getElementById('doneBpermitNo').textContent = bpermitNo || 'N/A';
            document.getElementById('doneConstructionAppId').value = appId;
            
            // Set today's date as default
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('end_date').value = today;
            document.getElementById('end_date').min = today;
            
            // Show the modal
            $('#doneConstructionModal').modal('show');
        }

        // Function to delete application
        function deleteApplication(appId) {
            if (confirm('Are you sure you want to delete this application? This action cannot be undone.')) {
                // Create a form and submit it
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'monitoring.php';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'application_id';
                actionInput.value = appId;
                
                const deleteInput = document.createElement('input');
                deleteInput.type = 'hidden';
                deleteInput.name = 'delete_application';
                deleteInput.value = '1';
                
                form.appendChild(actionInput);
                form.appendChild(deleteInput);
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Function to load occupancy requirements files via AJAX
        function loadOccupancyRequirementsFiles(appId, folderName) {
            if (!folderName) {
                document.getElementById('requirementsList').innerHTML = '<div class="no-files">No occupancy requirements folder found for this application.</div>';
                document.getElementById('reqTotalFiles').textContent = '0';
                return;
            }

            $.ajax({
                url: 'monitoring.php',
                type: 'POST',
                data: {
                    action: 'get_occupancy_requirements_files',
                    application_id: appId,
                    folder_name: folderName
                },
                success: function(response) {
                    try {
                        const data = JSON.parse(response);
                        
                        if (data.success) {
                            displayFiles(data.files);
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

        // Function to display files in the modal with image previews
        function displayFiles(files) {
            const container = document.getElementById('requirementsList');
            
            if (files.length === 0) {
                container.innerHTML = '<div class="no-files">No files found in the occupancy requirements folder.</div>';
                return;
            }

            let html = '<div class="file-grid">';
            
            files.forEach(file => {
                const fileSize = formatFileSize(file.size);
                const fileExtension = file.extension;
                
                if (file.type === 'image') {
                    // Display image files with preview
                    html += `
                        <div class="file-card">
                            <img src="${file.php_view_url}" 
                                 class="image-preview" 
                                 alt="${file.name}"
                                 onclick="viewImage('${file.php_view_url}', '${file.name}')"
                                 onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjgwIiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciPjxyZWN0IHdpZHRoPSIxMDAiIGhlaWdodD0iODAiIGZpbGw9IiNkZGQiLz48dGV4dCB4PSI1MCIgeT0iNDAiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZvbnQtc2l6ZT0iMTIiIGZpbGw9IiM2NjYiPkltYWdlPC90ZXh0Pjwvc3ZnPg=='">
                            <div class="mt-2">
                                <small class="d-block text-truncate" title="${file.name}">${file.name}</small>
                                <small class="text-muted">${fileSize}</small>
                            </div>
                            <div class="mt-1">
                                <button class="btn btn-sm btn-outline-primary" onclick="viewImage('${file.php_view_url}', '${file.name}')" title="View">
                                    <i class="fas fa-eye"></i>
                                </button>
                               
                            </div>
                        </div>
                    `;
                } else {
                    // Display non-image files
                    const fileIcon = getFileIcon(fileExtension);
                    html += `
                        <div class="file-card">
                            <i class="${fileIcon} fa-2x mb-2"></i>
                            <div class="mt-2">
                                <small class="d-block text-truncate" title="${file.name}">${file.name}</small>
                                <small class="text-muted">${fileSize}</small>
                            </div>
                            <div class="mt-1">
                                <button class="btn btn-sm btn-outline-success" onclick="downloadFile('${file.url}', '${file.name}')" title="Download">
                                    <i class="fas fa-download"></i>
                                </button>
                            </div>
                        </div>
                    `;
                }
            });
            
            html += '</div>';
            container.innerHTML = html;
        }

        // Function to view image in modal
        function viewImage(imageUrl, fileName) {
            document.getElementById('imageViewerTitle').textContent = `Image Viewer - ${fileName}`;
            document.getElementById('modalImageView').src = imageUrl;
            
            // Set download button
            document.getElementById('downloadImageBtn').href = imageUrl;
            document.getElementById('downloadImageBtn').download = fileName;
            
            $('#imageViewerModal').modal('show');
        }

        // Function to download file
        function downloadFile(fileUrl, fileName) {
            const link = document.createElement('a');
            link.href = fileUrl;
            link.download = fileName;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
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

        // Download folder functionality
        document.getElementById('downloadFolderBtn').addEventListener('click', function() {
            if (!currentFolderName) {
                alert('No folder to download');
                return;
            }
            
            // Create a form and submit it to trigger the download
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'monitoring.php';
            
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

        // Form validation for done construction
        document.getElementById('doneConstructionForm').addEventListener('submit', function(e) {
            const endDate = document.getElementById('end_date').value;
            if (!endDate) {
                e.preventDefault();
                alert('Please select an end date of construction.');
                return false;
            }
            
            const selectedDate = new Date(endDate);
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            
            if (selectedDate < today) {
                e.preventDefault();
                alert('Please select a future date for the end of construction.');
                return false;
            }
            
            if (!confirm('Are you sure you want to mark this project as done? This action cannot be undone.')) {
                e.preventDefault();
                return false;
            }
        });

        // Form validation for occupancy approval
        document.getElementById('approveOccupancyForm').addEventListener('submit', function(e) {
            const message = document.getElementById('message').value.trim();
            if (!message) {
                e.preventDefault();
                alert('Please enter an approval message.');
                return false;
            }
            
            if (!confirm('Are you sure you want to approve this occupancy? This will enable the Done Construction button.')) {
                e.preventDefault();
                return false;
            }
        });
    </script>

</body>

</html>