<?php
include 'db.php';

header('Content-Type: application/json');

$barber_id  = isset($_GET['barber_id']) ? (int) $_GET['barber_id'] : 0;
$date       = isset($_GET['date']) ? mysqli_real_escape_string($conn, $_GET['date']) : '';
$exclude_id = isset($_GET['exclude_id']) ? (int) $_GET['exclude_id'] : 0;

$bookedTimes = [];

if ($barber_id > 0 && $date != '') {
    $excludeSql = ($exclude_id > 0) ? "AND id != $exclude_id" : "";
    $sql = "SELECT appointment_time FROM appointments 
            WHERE barber_id = $barber_id 
              AND appointment_date = '$date' 
              AND status != 'cancelled'
              $excludeSql";
    $result = mysqli_query($conn, $sql);

    while ($row = mysqli_fetch_assoc($result)) {
        $bookedTimes[] = $row['appointment_time'];
    }
}

echo json_encode($bookedTimes);
?>