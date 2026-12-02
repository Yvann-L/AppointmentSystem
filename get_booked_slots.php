<?php
include 'db.php';

header('Content-Type: application/json');

function getDurationMinutes($durationStr) {
    preg_match_all('/\d+/', (string)$durationStr, $matches);
    if (!empty($matches[0])) {
        return (int) max($matches[0]); // Uses the upper bound (e.g., "15-20 mins" -> 20)
    }
    return 15; // Fallback default
}

$barber_id  = isset($_GET['barber_id']) ? (int) $_GET['barber_id'] : 0;
$date       = isset($_GET['date']) ? mysqli_real_escape_string($conn, $_GET['date']) : '';
$service_id = isset($_GET['service_id']) ? (int) $_GET['service_id'] : 0;
$exclude_id = isset($_GET['exclude_id']) ? (int) $_GET['exclude_id'] : 0;

$unavailableSlots = [];

if ($barber_id > 0 && $date != '') {
    // 1. Get the duration of the service the client is trying to book (default 5 min if not chosen yet)
    $newDuration = 5;
    if ($service_id > 0) {
        $srvRes = mysqli_query($conn, "SELECT duration_minutes FROM services WHERE id = $service_id");
        if ($srvRow = mysqli_fetch_assoc($srvRes)) {
            $newDuration = getDurationMinutes($srvRow['duration_minutes']);
        }
    }

    // 2. Fetch all active appointments for this barber on this date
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

    // 3. Check every 5-minute slot from 9:00 AM to 5:00 PM for overlaps
    $dayStart = strtotime("$date 09:00:00");
    $dayEnd   = strtotime("$date 17:00:00");

    for ($slotStart = $dayStart; $slotStart <= $dayEnd; $slotStart += 300) {
        $slotEnd = $slotStart + ($newDuration * 60);

        foreach ($bookedRanges as $range) {
            // Overlap check: new booking starts before existing ends AND ends after existing starts
            if ($slotStart < $range['end'] && $slotEnd > $range['start']) {
                $unavailableSlots[] = date('H:i:s', $slotStart);
                break;
            }
        }
    }
}

echo json_encode($unavailableSlots);
?>