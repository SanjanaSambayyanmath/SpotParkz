<?php
define('IS_API', true);
header('Content-Type: application/json');
include "config.php";
$res = mysqli_query($conn, "SELECT * FROM slots");
$slots = [];
while($row = mysqli_fetch_assoc($res)){
    $slots[$row['slot_number']] = $row;
}
echo json_encode($slots);
?>
