<?php
session_start();
session_destroy();
header("Location: admin_login.html");
?>
<script src="theme.js"></script>