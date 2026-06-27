<?php
session_start();

/* GET FORM DATA */
$username = $_POST['username'];
$password = $_POST['password'];

/* 🔐 ADMIN LOGIN CHECK */
if($username == "admin" && $password == "admin123"){
    
    $_SESSION['admin'] = true;   // IMPORTANT LINE
    
    header("Location: admin_dashboard.php");
    exit();

} else {
    echo "Invalid Admin Login";
}
?>
<script src="theme.js"></script>