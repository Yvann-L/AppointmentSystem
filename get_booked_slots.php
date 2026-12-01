<?php
include 'db.php';

header('Content-Type: application/json');

$barber_id = isset($_GET['barber_id']) ? (int) $_GET['barber_id'] : 0;
$date      = isset($_GET['date']) ? mysqli_real_escape_string($conn, $_GET['date']) : '';

$bookedTimes = [];

if ($barber_id > 0 && $date != '') {
    $sql = "SELECT appointment_time FROM appointments 
            WHERE barber_id = $barber_id 
              AND appointment_date = '$date' 
              AND status != 'cancelled'";
    $result = mysqli_query($conn, $sql);

    while ($row = mysqli_fetch_assoc($result)) {
        $bookedTimes[] = $row['appointment_time'];
    }
}

echo json_encode($bookedTimes);
?>