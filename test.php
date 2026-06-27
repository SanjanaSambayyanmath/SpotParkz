<?php
include "config.php";

if(!mysqli_query($conn, "ALTER TABLE slots MODIFY slot_number VARCHAR(50)")){
    echo "Error: " . mysqli_error($conn);
} else {
    echo "Success altering table.";
}
?>