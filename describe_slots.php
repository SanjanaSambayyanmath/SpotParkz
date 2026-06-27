<?php
include "config.php";
$res = mysqli_query($conn, "DESCRIBE slots");
while($row = mysqli_fetch_assoc($res)){
    print_r($row);
}
?>
