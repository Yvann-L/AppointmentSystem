<?php
include 'db.php';

header('Content-Type: application/json');

function getDurationMinutes($durationStr) {
    preg_match_all('/\d+/', (string)$durationStr, $matches);
    if (!empty($matches[0])) {
        return (int) max($matches[0]);
    }
    return 15;
}

$barber_id  = isset($_GET['barber_id']) ? (int) $_GET['barber_id'] : 0;
$date       = isset($_GET['date']) ? mysqli_real_escape_string($conn, $_GET['date']) : '';
$service_id = isset($_GET['service_id']) ? (int) $_GET['service_id'] : 0;
$exclude_id = isset($_GET['exclude_id']) ? (int) $_GET['exclude_id'] : 0;

$unavailableSlots = [];

if ($barber_id > 0 && $date != '') {
    // 1. Get duration of the service the client selected
    $newDuration = 5;
    if ($service_id > 0) {
        $srvRes = mysqli_query($conn, "SELECT duration_minutes FROM services WHERE id = $service_id");
        if ($srvRow = mysqli_fetch_assoc($srvRes)) {
            $newDuration = getDurationMinutes($srvRow['duration_minutes']);
        }
    }

    // 2. Fetch all active bookings for this barber on this date
    $excludeSql = ($exclude_id > 0) ? "AND a.id != $exclude_id" : "";
    $sql = "SELECT a.appointment_time, s.duration_minutes
            FROM appointments a
            JOIN services s ON a.service_id = s.id
            WHERE a.barber_id = $barber_id
              AND a.appointment_date = '$date'
              AND a.status != 'cancelled'
              $excludeSql";
    $result = mysqli_query($conn, $sql);

    $bookedRanges = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $startTs = strtotime("$date " . $row['appointment_time']);
        $durMins = getDurationMinutes($row['duration_minutes']);
        $endTs   = $startTs + ($durMins * 60);
        $bookedRanges[] = ['start' => $startTs, 'end' => $endTs];
    }

    // 3. Check every 5-minute slot from 9:00 AM to 5:00 PM
    $dayStart = strtotime("$date 09:00:00");
    $dayEnd   = strtotime("$date 17:00:00");

    for ($slotStart = $dayStart; $slotStart <= $dayEnd; $slotStart += 300) {
        $slotEnd = $slotStart + ($newDuration * 60);
        $status  = "";

        foreach ($bookedRanges as $range) {
            // Exact time falls inside an existing client's appointment
            if ($slotStart >= $range['start'] && $slotStart < $range['end']) {
                $status = "booked";
                break;
            }
            // Start time is open, but the selected service runs into the next appointment
            elseif ($slotStart < $range['start'] && $slotEnd > $range['start']) {
                $status = "overlap";
            }
        }

        if ($status !== "") {
            $unavailableSlots[date('H:i:s', $slotStart)] = $status;
        }
    }
}

echo json_encode($unavailableSlots);
?>