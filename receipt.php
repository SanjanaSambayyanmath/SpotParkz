<?php
include "config.php";

if (!isset($_GET['id'])) {
    die("Invalid Receipt ID");
}

$id = $_GET['id'];
$res = mysqli_query($conn, "SELECT b.*, s.slot_number FROM bookings b JOIN slots s ON b.slot_id = s.id WHERE b.id = '$id'");
$data = mysqli_fetch_assoc($res);

if (!$data) {
    die("Receipt not found");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Parking Receipt - #<?php echo $id; ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f4f9; padding: 20px; color: #333; }
        .receipt-card { background: #fff; max-width: 400px; margin: 0 auto; padding: 30px; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); border-top: 5px solid #22c55e; }
        .header { text-align: center; margin-bottom: 20px; }
        .header h1 { margin: 0; color: #22c55e; font-size: 24px; }
        .details { margin-bottom: 20px; border-bottom: 1px dashed #ddd; padding-bottom: 20px; }
        .detail-row { display: flex; justify-content: space-between; margin-bottom: 10px; }
        .label { font-weight: bold; color: #666; }
        .value { color: #333; }
        .total { font-size: 20px; font-weight: bold; text-align: center; color: #1e293b; margin-top: 20px; }
        .footer { text-align: center; font-size: 12px; color: #999; margin-top: 30px; }
        .btn-print { display: block; width: 100%; padding: 10px; background: #22c55e; color: #fff; text-align: center; border-radius: 8px; text-decoration: none; font-weight: bold; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="receipt-card">
        <div class="header">
            <h1>ParkSmart Receipt</h1>
            <p>Thank you for using our service!</p>
        </div>
        <div class="details">
            <div class="detail-row">
                <span class="label">Receipt No:</span>
                <span class="value">#<?php echo $data['id']; ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Customer Name:</span>
                <span class="value"><?php echo $data['user_name']; ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Vehicle Number:</span>
                <span class="value"><?php echo $data['vehicle_number']; ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Slot Number:</span>
                <span class="value"><?php echo $data['slot_number']; ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Entry Time:</span>
                <span class="value"><?php echo $data['entry_time']; ?></span>
            </div>
            <div class="detail-row">
                <span class="label">Exit Time:</span>
                <span class="value"><?php echo $data['exit_time']; ?></span>
            </div>
        </div>
        <div class="total">
            Total Paid: ₹<?php echo $data['price']; ?>
        </div>
        <div class="footer">
            <p>System Generated Receipt<br>Recorded on <?php echo date('Y-m-d H:i:s'); ?></p>
        </div>
        <div style="display: flex; gap: 10px; margin-top: 20px;">
            <a href="javascript:window.print()" class="btn-print">Print Receipt</a>
            <a href="javascript:downloadReceipt()" class="btn-print" style="background: #3b82f6;">Download PDF</a>
        </div>
    </div>

    <script>
    function downloadReceipt() {
        // Simple trick to trigger print as PDF in most browsers
        window.print();
    }
    </script>
</body>
</html>