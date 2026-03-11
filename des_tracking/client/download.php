<?php
session_start();
include '../../database/dbcon.php';

if (!isset($_SESSION['client_id'])) {
    header("Location:../../index.php ");
    exit();
}

$client_id = (int) $_SESSION['client_id'];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["downloadPdf"])) {

    $value = $_POST["downloadPdf"];

        // Get current value first
    $get = $conn->prepare("SELECT downloaded_type FROM tbl_application WHERE client_id = ?");
    $get->bind_param("i", $client_id);
    $get->execute();
    $result = $get->get_result();
    $row = $result->fetch_assoc();

    $current = $row['downloaded_type'];

    if (empty($current)) {
        $newValue = $value;
    } else {
        $downloads = explode(', ', $current);

        if (!in_array($value, $downloads)) {
            $downloads[] = $value;
        }

        $newValue = implode(', ', $downloads);
    }

    $update = $conn->prepare("
        UPDATE tbl_application 
        SET downloaded_type = ? 
        WHERE client_id = ?
    ");
    $update->bind_param("si", $newValue, $client_id);
    $update->execute();


    // Map PDF files
    $files = [
        "Building"     => "../assets/pdf/BUILDING PERMIT.pdf",
        "Excavation"   => "../assets/pdf/UNIFIED APPLICATION FORM FOR CERTIFICATE OF OCCUPANCY.pdf",
        "Certificate"  => "../assets/pdf/CERTIFICATE OF FINAL ELECTRICAL INSPECTION.pdf",
        "Architectural"=> "../assets/pdf/Architectural-Permit.pdf",
        "Completion"   => "../assets/pdf/CERTIFICATE OF COMPLATION.pdf",
        "Civil"        => "../assets/pdf/Civil-Structural-Permit.pdf",
        "Demolition"   => "../assets/pdf/DEMOLITION FORM.pdf",
        "Electrical"   => "../assets/pdf/Electrical-Permit-APPLICATION-FORM.pdf",
        "Fencing"      => "../assets/pdf/FENCING-PERMIT.pdf",
        "Mechanical"   => "../assets/pdf/MECHANICAL FORM.pdf",
        "Plumbing"     => "../assets/pdf/Plumbing-Permit.doc",
        "Sign"         => "../assets/pdf/SIGN FORM.pdf",
        "Temporary"    => "../assets/pdf/TEMPORARY SIDEWALK ENCLOSURE AND OCCUPANCY PERMIT.pdf",
        "Unified"      => "../assets/pdf/UNIFIED APPLICATION FORM FOR CERTIFICATE OF OCCUPANCY.pdf"
    ];

    if (!array_key_exists($value, $files)) {
        die("Invalid file request.");
    }

    $file = $files[$value];

    if (!file_exists($file)) {
        die("File not found.");
    }

    header("Content-Type: application/pdf");
    header("Content-Disposition: attachment; filename=\"" . basename($file) . "\"");
    header("Content-Length: " . filesize($file));

    readfile($file);
    exit();
}


/* Get client_id from session
$client_id = isset($_SESSION['client_id']) ? $_SESSION['client_id'] : null;

if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["certificate"])){

    $value = $_POST["downloadPdf"];

    $id_num = (int) $client_id;

    $insert = $conn->prepare("update tbl_application set downloaded_certi=? where client_id = ?");
    $insert->bind_param("si", $value, $id_num);
    $insert->execute();

    $file = "../assets/pdf/CERTIFICATE OF FINAL ELECRICAL INSPECTION.pdf";

    header("Content-Type: application/pdf");
    header("Content-Disposition: attachment; filename=" . basename($file));
    header("Content-Length: " . filesize($file));

    readfile($file);
    exit();

}

if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["excavation"])){

    $value = $_POST["downloadPdf"];

    $id_num = (int) $client_id;

    $insert = $conn->prepare("update tbl_application set downloaded_exac=? where client_id = ?");
    $insert->bind_param("si", $value, $id_num);
    $insert->execute();

    $file = "../assets/pdf/UNIFIED APPLICATION FORM FOR CERTIFICATE OF OCCUPANCY.pdf";

    header("Content-Type: application/pdf");
    header("Content-Disposition: attachment; filename=" . basename($file));
    header("Content-Length: " . filesize($file));

    readfile($file);
    exit();

}


if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["building"])){

    $value = $_POST["downloadPdf"];

    $id_num = (int) $client_id;

    $insert = $conn->prepare("update tbl_application set downloaded_build=? where client_id = ?");
    $insert->bind_param("si", $value, $id_num);
    $insert->execute();

    $file = "../assets/pdf/BUILDING PERMIT.pdf";

    header("Content-Type: application/pdf");
    header("Content-Disposition: attachment; filename=" . basename($file));
    header("Content-Length: " . filesize($file));

    readfile($file);
    exit();

} */


?>