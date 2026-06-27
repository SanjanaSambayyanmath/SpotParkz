<?php
include "config.php";

$id = $_GET['id'];

mysqli_query($conn, "DELETE FROM bookings WHERE id='$id'");

header("Location: admin_dashboard.php");
?>
<script src="theme.js"></script>