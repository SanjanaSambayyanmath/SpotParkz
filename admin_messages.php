<?php
session_start();
include "config.php";

/* 🔐 ADMIN CHECK */
if(!isset($_SESSION['admin'])){
    header("Location: admin_login.html");
    exit();
}

/* FETCH MESSAGES */
$result = mysqli_query($conn, "SELECT * FROM contact_messages ORDER BY id DESC");
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin Messages</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI';}

body{
    background:linear-gradient(135deg,#0f172a,#1e293b);
    color:white;
}

/* NAVBAR */
.navbar{
    display:flex;
    justify-content:space-between;
    padding:15px 30px;
    background:#020617;
}

.navbar h2{color:#22c55e;}

.btn{
    background:#ef4444;
    padding:8px 12px;
    border:none;
    color:white;
    border-radius:5px;
    cursor:pointer;
}

/* TABLE */
table{
    width:90%;
    margin:40px auto;
    border-collapse:collapse;
    background:rgba(255,255,255,0.08);
    backdrop-filter:blur(10px);
    border-radius:10px;
    overflow:hidden;
}

th, td{
    padding:12px;
    text-align:center;
}

th{
    background:#020617;
}

tr:nth-child(even){
    background:rgba(255,255,255,0.05);
}

.delete{
    background:red;
    padding:5px 10px;
    border:none;
    color:white;
    border-radius:5px;
    cursor:pointer;
}

footer{
    text-align:center;
    padding:10px;
    background:#020617;
    margin-top:20px;
}
</style>
</head>

<body>

<div class="navbar">
    <h2>📩 Contact Messages</h2>
    <a href="admin_dashboard.php"><button class="btn">Back</button></a>
</div>

<table>
<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Email</th>
    <th>Message</th>
    <th>Date</th>
    <th>Action</th>
</tr>

<?php while($row = mysqli_fetch_assoc($result)){ ?>
<tr>
    <td><?php echo $row['id']; ?></td>
    <td><?php echo $row['name']; ?></td>
    <td><?php echo $row['email']; ?></td>
    <td><?php echo $row['message']; ?></td>
    <td><?php echo $row['created_at']; ?></td>
    <td>
        <a href="delete_message.php?id=<?php echo $row['id']; ?>">
            <button class="delete">Delete</button>
        </a>
    </td>
</tr>
<?php } ?>

</table>

<footer>
© 2026 Smart Parking System
</footer>

</body>
</html>