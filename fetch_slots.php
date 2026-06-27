<?php
include "config.php";

$result = mysqli_query($conn, "SELECT * FROM slots");

while($row = mysqli_fetch_assoc($result)){

    $class = ($row['status'] == 'available') ? 'available' : 'occupied';

    echo "<div class='slot $class' onclick='bookSlot(".$row['id'].")'>
            Slot ".$row['slot_number']."
          </div>";
}
?>
<script src="theme.js"></script>