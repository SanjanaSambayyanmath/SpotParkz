<?php
session_start();
include "config.php";

$user = $_SESSION['user_name'];

$phone = $_POST['phone'];
$password = $_POST['password'];

if(!empty($password)){
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    mysqli_query($conn, "UPDATE users 
        SET phone='$phone', password='$hashed' 
        WHERE name='$user'");
}else{
    mysqli_query($conn, "UPDATE users 
        SET phone='$phone' 
        WHERE name='$user'");
}

echo "<script>
alert('Profile Updated!');
window.location.href='profile.php';
</script>";
?>