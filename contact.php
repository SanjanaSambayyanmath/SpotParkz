<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "config.php";

if(isset($_POST['submit'])){

    // GET FORM DATA
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);

    // INSERT INTO DATABASE
    $sql = "INSERT INTO contact_messages (name, email, message) 
            VALUES ('$name', '$email', '$message')";

    if(mysqli_query($conn, $sql)){
        echo "<script>
                alert('Message Sent Successfully ✅');
                window.location.href='contact.html';
              </script>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>