<?php
session_start();

// Unset only client session variables
if (isset($_SESSION["client_id"])) {
    unset($_SESSION["client_id"]);
}

// Redirect to index.php
header("Location: index.php");
exit();
?>