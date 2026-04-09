<?php
include "db_connect.php";

$message = "";
$new_visitor_rfid = "";

// Handle manual card scan
if(isset($_POST['rfid']) && !isset($_POST['register'])){
    $rfid = $_POST['rfid'];
    $new_visitor_rfid = $rfid;

    $sql = "SELECT id, name FROM visitors WHERE rfid='$rfid'";
    $res = mysqli_query($conn, $sql);

    if(mysqli_num_rows($res) > 0){
        // Visitor exists → handle check-in/check-out
        $row = mysqli_fetch_assoc($res);
        $visitor_id = $row['id'];
        $visitor_name = $row['name'];
        $now = date("Y-m-d H:i:s");

        $check = mysqli_query($conn, "SELECT * FROM visits WHERE visitor_id='$visitor_id' AND checkout IS NULL");
        if(mysqli_num_rows($check) > 0){
            mysqli_query($conn, "UPDATE visits SET checkout='$now' WHERE visitor_id='$visitor_id' AND checkout IS NULL");
            $message = "$visitor_name checked out at $now";
        } else {
            mysqli_query($conn, "INSERT INTO visits(visitor_id, checkin) VALUES('$visitor_id','$now')");
            $message = "$visitor_name checked in at $now";
        }

    } else {
        // Visitor not found → show registration form
        $message = "RFID not registered. Please fill visitor details below.";
    }
}

// Handle new visitor registration
if(isset($_POST['register'])){
    $rfid = $_POST['rfid'];
    $name = $_POST['name'];
    $company = $_POST['company'];
    $purpose = $_POST['purpose'];

    mysqli_query($conn, "INSERT INTO visitors (rfid, name, company, purpose) VALUES ('$rfid', '$name', '$company', '$purpose')");
    $visitor_id = mysqli_insert_id($conn);

    // Insert first check-in automatically
    $now = date("Y-m-d H:i:s");
    mysqli_query($conn, "INSERT INTO visits(visitor_id, checkin) VALUES ('$visitor_id','$now')");

    $message = "New visitor $name registered and checked in at $now.";
    $new_visitor_rfid = "";
}

// Fetch last 20 visits
$sql = "SELECT v.id, vis.name, vis.company, vis.purpose, v.checkin, v.checkout
        FROM visits v
        JOIN visitors vis ON v.visitor_id = vis.id
        ORDER BY v.checkin DESC
        LIMIT 20";
$res = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Visitor Dashboard - Last 20 Visits</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h2, h3 { text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #000; padding: 8px; text-align: center; }
        th { background-color: #f2f2f2; }
        .inside { background-color: #d4edda; } /* Green for inside visitors */
        form { text-align: center; margin-top: 20px; }
        input[type="text"] { padding: 5px; width: 200px; margin-bottom: 10px; }
        button { padding: 5px 10px; }
        .message { text-align: center; font-weight: bold; color: #0c5460; margin-top: 10px; }
        hr { margin-top: 30px; margin-bottom: 30px; }
    </style>
</head>
<body>

<h2>Scan Visitor Card</h2>
<?php if($message != "") { echo "<div class='message'>$message</div>"; } ?>
<form method="post">
    <input type="text" name="rfid" placeholder="Enter Card ID" required value="<?php echo $new_visitor_rfid; ?>"><br>
    <button type="submit">Scan</button>
</form>

<?php if($message == "RFID not registered. Please fill visitor details below.") { ?>
<hr>
<h3>Register New Visitor</h3>
<form method="post">
    <input type="hidden" name="rfid" value="<?php echo $new_visitor_rfid; ?>">
    <input type="text" name="name" placeholder="Visitor Name" required><br>
    <input type="text" name="company" placeholder="Company" required><br>
    <input type="text" name="purpose" placeholder="Purpose" required><br>
    <button type="submit" name="register">Register & Check-in</button>
</form>
<?php } ?>

<hr>

<h2>Last 20 Visits</h2>
<table>
<tr>
    <th>ID</th><th>Name</th><th>Company</th><th>Purpose</th><th>Check-in</th><th>Check-out</th>
</tr>
<?php if(mysqli_num_rows($res) > 0) { ?>
    <?php while($row=mysqli_fetch_assoc($res)){ ?>
        <tr class="<?php echo $row['checkout'] === NULL ? 'inside' : ''; ?>">
            <td><?php echo $row['id']; ?></td>
            <td><?php echo $row['name']; ?></td>
            <td><?php echo $row['company']; ?></td>
            <td><?php echo $row['purpose']; ?></td>
            <td><?php echo $row['checkin']; ?></td>
            <td><?php echo $row['checkout'] ?? 'Inside'; ?></td>
        </tr>
    <?php } ?>
<?php } else { ?>
<tr><td colspan="6" style="text-align:center;">No visits yet.</td></tr>
<?php } ?>
</table>

</body>
</html>