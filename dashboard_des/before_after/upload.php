<?php

include("../../database/dbcon.php");


if(isset($_POST["submit"])){
    $file_name = $_FILES["before_image"]["name"];
    $temp = $_FILES["before_image"]["tmp_name"];
    $folder = "images/".$fil_name;

    $app_id = mysqli_real_escape_string($conn, $_POST['application_id']);   
    $query = mysqli_query($conn, "update tbl_application set before_image = '$file_name' where application_id = '$app_id'");

    if(move_uploaded_file($temp, $folder)){
        echo "Uploaded";
    }

}

?>