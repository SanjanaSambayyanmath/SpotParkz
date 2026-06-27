<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include "config.php";

if(!isset($_SESSION['admin'])){
    header("Location: admin_login.html");
    exit();
}

if(!$conn){
    die("Database not connected");
}

/* 🔍 FILTERS */
$search = $_GET['search'] ?? '';
$date = $_GET['date'] ?? '';

$query = "SELECT * FROM bookings WHERE 1";

if($search != ''){
    $query .= " AND (user_name LIKE '%$search%' OR vehicle_number LIKE '%$search%')";
}

if($date != ''){
    $query .= " AND DATE(entry_time) = '$date'";
}

$query .= " ORDER BY id DESC";

$list = mysqli_query($conn, $query);

/* 📊 DATA */
$users = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users"));
$bookings = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM bookings"));

$earn = mysqli_query($conn, "SELECT SUM(price) as total FROM bookings");
$total_earn = mysqli_fetch_assoc($earn)['total'] ?? 0;

$available = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM slots WHERE status='available'"));
$occupied = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM slots WHERE status='occupied'"));

/* 📈 CHART DATA */
$chart = mysqli_query($conn, "SELECT DATE(entry_time) as d, COUNT(*) as c FROM bookings GROUP BY d");

$labels = [];
$data = [];

while($row = mysqli_fetch_assoc($chart)){
    $labels[] = $row['d'];
    $data[] = $row['c'];
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin Dashboard</title>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
:root{
    --bg:#0f172a;
    --card:rgba(255,255,255,0.08);
    --text:white;
}

.light{
    --bg:#f4f6f9;
    --card:white;
    --text:black;
}

body{
    margin:0;
    font-family:'Segoe UI';
    background:var(--bg);
    color:var(--text);
}

/* NAVBAR */
.navbar{
    display:flex;
    justify-content:space-between;
    padding:15px 30px;
    background:#020617;
}

.btn{
    padding:8px 12px;
    border:none;
    border-radius:6px;
    cursor:pointer;
}

/* CARDS */
.cards{
    display:flex;
    gap:20px;
    justify-content:center;
    flex-wrap:wrap;
    margin:20px;
}

.card{
    background:var(--card);
    padding:20px;
    width:160px;
    text-align:center;
    border-radius:12px;
    backdrop-filter:blur(10px);
}

/* FILTER */
.filter{
    text-align:center;
    margin:20px;
}

.filter input{
    padding:10px;
    margin:5px;
    border-radius:6px;
    border:none;
}

/* TABLE */
.table-box{
    width:95%;
    margin:auto;
    background:var(--card);
    padding:20px;
    border-radius:10px;
}

table{
    width:100%;
    border-collapse:collapse;
}

th,td{
    padding:10px;
    border-bottom:1px solid #ccc;
}

/* CHART */
.chart{
   width:90%;
    max-width:600px;   /* 👈 control width */
    margin:40px auto;
    background:var(--card);
    padding:20px;
    border-radius:10px;
}

.chart canvas{
    height:250px !important;  /* 👈 control height */
}

/* FOOTER */
footer{
    text-align:center;
    padding:10px;
    background:#020617;
}

/* MOBILE */
@media(max-width:600px){
    .cards{flex-direction:column; align-items:center;}
}
</style>
</head>

<body>

<!-- NAVBAR -->
<div class="navbar">
    <h2>Admin Dashboard</h2>

    <div>
        <button class="btn" onclick="toggleTheme()">🌙</button>
        <a href="admin_logout.php"><button class="btn" style="background:red;color:white;">Logout</button></a>
        <a href="admin_messages.php">
    <button class="logout" style="background:#22c55e;">View Messages</button>
</a>
    </div>
</div>

<!-- CARDS -->
<div class="cards">
<div class="card">Users<br><?php echo $users; ?></div>
<div class="card">Bookings<br><?php echo $bookings; ?></div>
<div class="card">Earnings<br>₹<?php echo $total_earn; ?></div>
<div class="card">Available<br><?php echo $available; ?></div>
<div class="card">Occupied<br><?php echo $occupied; ?></div>
</div>

<!-- FILTER -->
<div class="filter">
<form method="GET">
<input type="text" name="search" placeholder="Search user/vehicle">
<input type="date" name="date">
<button class="btn">Filter</button>
</form>
</div>

<!-- TABLE -->
<div class="table-box">
<table>
<tr>
<th>User</th>
<th>Slot</th>
<th>Phone</th>
<th>Vehicle</th>
<th>Entry</th>
<th>Exit</th>
<th>Price</th>
</tr>

<?php
if($list && mysqli_num_rows($list)>0){
while($row = mysqli_fetch_assoc($list)){
echo "<tr>
<td>{$row['user_name']}</td>
<td>{$row['slot_id']}</td>
<td>{$row['phone']}</td>
<td>{$row['vehicle_number']}</td>
<td>{$row['entry_time']}</td>
<td>{$row['exit_time']}</td>
<td>{$row['price']}</td>
</tr>";
}
}else{
echo "<tr><td colspan='7'>No Data Found</td></tr>";
}
?>
</table>
</div>

<!-- CHART -->
<div class="chart">
<canvas id="chart"></canvas>
</div>

<!-- FOOTER -->
<footer>© 2026 Smart Parking</footer>

<script>
/* 🌙 THEME */
function toggleTheme(){
    document.body.classList.toggle("light");
    localStorage.setItem("theme", document.body.classList.contains("light") ? "light":"dark");
}

/* LOAD THEME */
if(localStorage.getItem("theme") === "light"){
    document.body.classList.add("light");
}

/* 📊 CHART */
new Chart(document.getElementById('chart'),{
    type:'line',
    data:{
        labels: <?php echo json_encode($labels); ?>,
        datasets:[{
            label:'Bookings',
            data: <?php echo json_encode($data); ?>,
            borderWidth:2
        }]
    }
});
</script>

</body>
</html>