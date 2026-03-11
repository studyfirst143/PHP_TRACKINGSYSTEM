<?php

$server = "localhost";
$username = "root";
$password = "";
$database = "atracking_system_db";


$conn = mysqli_connect($server,$username, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

?>