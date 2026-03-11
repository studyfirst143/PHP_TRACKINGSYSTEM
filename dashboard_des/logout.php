<?php
session_start();

// Unset only admin session variables
if (isset($_SESSION['user_id'])) {
    unset($_SESSION['user_id']);
}
if (isset($_SESSION['fullname'])) {
    unset($_SESSION['fullname']);
}
if (isset($_SESSION['username'])) {
    unset($_SESSION['username']);
}
if (isset($_SESSION['designation'])) {
    unset($_SESSION['designation']);
}
if (isset($_SESSION['logged_in'])) {
    unset($_SESSION['logged_in']);
}

// Redirect to login page
header("Location: login.php");
exit();
?>