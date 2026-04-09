<?php
include "db_connect.php";

if(isset($_GET['rfid'])){
    $rfid = $_GET['rfid'];

    $sql = "SELECT id FROM visitors WHERE rfid='$rfid'";
    $res = mysqli_query($conn, $sql);

    if(mysqli_num_rows($res) > 0){
        $row = mysqli_fetch_assoc($res);
        $visitor_id = $row['id'];
        $now = date("Y-m-d H:i:s");

        $check = mysqli_query($conn, "SELECT * FROM visits WHERE visitor_id='$visitor_id' AND checkout IS NULL");
        if(mysqli_num_rows($check) > 0){
            mysqli_query($conn, "UPDATE visits SET checkout='$now' WHERE visitor_id='$visitor_id' AND checkout IS NULL");
            echo "Visitor checked out at $now";
        } else {
            mysqli_query($conn, "INSERT INTO visits(visitor_id, checkin) VALUES('$visitor_id','$now')");
            echo "Visitor checked in at $now";
        }
    } else {
        echo "RFID not registered";
    }
} else {
    echo "No RFID provided";
}
?>