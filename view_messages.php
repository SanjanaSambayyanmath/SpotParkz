<?php
session_start();
include "config.php";

if(!isset($_SESSION['admin'])){
    header("Location: admin_login.html");
    exit();
}

$result = mysqli_query($conn, "SELECT * FROM contact_messages ORDER BY id DESC");
?>

<!DOCTYPE html>
<html>
<head>
<title>Messages</title>

<style>
body{
    font-family: Arial;
    background:#0f172a;
    color:white;
    padding:20px;
}

table{
    width:100%;
    border-collapse:collapse;
    background:white;
    color:black;
}

th, td{
    padding:10px;
    border:1px solid #ddd;
}
</style>
</head>

<body>

<h2>📩 Contact Messages</h2>

<table>
<tr>
<th>Name</th>
<th>Email</th>
<th>Message</th>
<th>Date</th>
</tr>

<?php
while($row = mysqli_fetch_assoc($result)){
?>
<tr>
<td><?php echo $row['name']; ?></td>
<td><?php echo $row['email']; ?></td>
<td><?php echo $row['message']; ?></td>
<td><?php echo $row['created_at']; ?></td>
</tr>
<?php } ?>

</table>

</body>
</html>