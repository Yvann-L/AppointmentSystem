<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

function getDurationMinutes($durationStr) {
    preg_match_all('/\d+/', (string)$durationStr, $matches);
    return !empty($matches[0]) ? (int) max($matches[0]) : 15;
}

$message = "";
$messageType = "";

$selected_service = 0;
$selected_barber  = 0;
$selected_date    = "";
$selected_time    = "";
$entered_phone    = "";
$entered_notes    = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $selected_service = (int) ($_POST['service_id'] ?? 0);
    $selected_barber  = (int) ($_POST['barber_id'] ?? 0);
    $selected_date    = $_POST['appointment_date'] ?? '';
    $selected_time    = $_POST['appointment_time'] ?? '';
    $entered_phone    = trim($_POST['customer_phone'] ?? '');
    $entered_notes    = trim($_POST['notes'] ?? '');

    $customer_name  = mysqli_real_escape_string($conn, $_SESSION['user_name']);
    $customer_phone = mysqli_real_escape_string($conn, $entered_phone);
    $date           = mysqli_real_escape_string($conn, $selected_date);
    $time           = mysqli_real_escape_string($conn, $selected_time);
    $notes          = mysqli_real_escape_string($conn, $entered_notes);

    // 1. Check if selected barber is off duty
    $barberCheck = mysqli_query($conn, "SELECT name, status FROM barbers WHERE id = $selected_barber");
    $barberData  = mysqli_fetch_assoc($barberCheck);

    if ($barberData && $barberData['status'] == 'off_duty') {
        $message = "Sorry, " . $barberData['name'] . " is currently off duty. Please select another barber.";
        $messageType = "error";
    } elseif (strtotime("$date $time") <= time()) {
        $message = "Please choose a future date and time.";
        $messageType = "error";
    } else {
        // 2. Get duration of the requested service
        $srvRes = mysqli_query($conn, "SELECT duration_minutes FROM services WHERE id = $selected_service");
        $srvRow = mysqli_fetch_assoc($srvRes);
        $newDuration = $srvRow ? getDurationMinutes($srvRow['duration_minutes']) : 15;

        $newStart = strtotime("$date $time");
        $newEnd   = $newStart + ($newDuration * 60);

        // 3. Check for any overlapping booking on that barber & date
        $existingSql = "SELECT a.appointment_time, s.duration_minutes
                        FROM appointments a
                        JOIN services s ON a.service_id = s.id
                        WHERE a.barber_id = $selected_barber
                          AND a.appointment_date = '$date'
                          AND a.status != 'cancelled'";
        $existingRes = mysqli_query($conn, $existingSql);

        $conflictWindow = "";
        while ($row = mysqli_fetch_assoc($existingRes)) {
            $exStart = strtotime("$date " . $row['appointment_time']);
            $exDur   = getDurationMinutes($row['duration_minutes']);
            $exEnd   = $exStart + ($exDur * 60);

            if ($newStart < $exEnd && $newEnd > $exStart) {
                $conflictWindow = date('g:i A', $exStart) . " to " . date('g:i A', $exEnd);
                break;
            }
        }

        if ($conflictWindow != "") {
            $barberName = $barberData ? $barberData['name'] : "That barber";
            $message = "Sorry, $barberName is booked from $conflictWindow on that date. Please choose another time.";
            $messageType = "error";
        } else {
            $insertSql = "INSERT INTO appointments (customer_name, customer_phone, barber_id, service_id, appointment_date, appointment_time, status, notes)
                          VALUES ('$customer_name', '$customer_phone', $selected_barber, $selected_service, '$date', '$time', 'pending', '$notes')";

            if (mysqli_query($conn, $insertSql)) {
                header("Location: dashboard.php?booked=1");
                exit();
            } else {
                $message = "Could not save appointment. Please try again.";
                $messageType = "error";
            }
        }
    }
}

$services = mysqli_query($conn, "SELECT * FROM services ORDER BY id ASC");
$barbers  = mysqli_query($conn, "SELECT * FROM barbers ORDER BY status ASC, name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment — Corner Chair</title>
    <link rel="stylesheet" href="style.css?v=7">
</head>
<body>

    <header class="navbar">
        <div class="container nav-content">
            <div class="brand-wrap">
                <a href="index.php" class="brand">Corner Chair</a>
                <span id="liveClock" class="live-clock"></span>
            </div>
            <nav class="nav-links" id="navLinks">
                <a href="index.php">Home</a>
                <a href="dashboard.php">My Appointments</a>
                <a href="logout.php" class="btn btn-dark">Logout</a>
            </nav>
            <button class="menu-toggle" id="menuToggle">☰</button>
        </div>
    </header>

    <section class="auth-section container">
        <div class="form-card form-card-wide">
            <p class="eyebrow">RESERVE YOUR SPOT</p>
            <h2>Book your<br><em>next cut.</em></h2>

            <?php if ($message != ""): ?>
                <div class="alert alert-<?php echo $messageType; ?>"><?php echo $message; ?></div>
            <?php endif; ?>

            <form method="POST" action="book.php" class="simple-form">
                <label>Select Service</label>
                <select name="service_id" id="serviceSelect" required>
                    <option value="">-- Choose a haircut --</option>
                    <?php while ($srv = mysqli_fetch_assoc($services)): ?>
                        <option value="<?php echo $srv['id']; ?>" <?php echo ($selected_service == $srv['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($srv['name']); ?> — ₱<?php echo number_format($srv['price'], 2); ?> (<?php echo htmlspecialchars($srv['duration_minutes']); ?>)
                        </option>
                    <?php endwhile; ?>
                </select>

                <label>Choose Barber</label>
                <select name="barber_id" id="barberSelect" required>
                    <option value="">-- Choose a barber --</option>
                    <?php while ($barber = mysqli_fetch_assoc($barbers)): ?>
                        <option value="<?php echo $barber['id']; ?>" <?php echo ($selected_barber == $barber['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($barber['name']); ?>
                            <?php if ($barber['status'] == 'off_duty'): ?>
                                — (Off Duty)
                            <?php else: ?>
                                (<?php echo htmlspecialchars($barber['specialty']); ?>)
                            <?php endif; ?>
                        </option>
                    <?php endwhile; ?>
                </select>

                <div class="two-col">
                    <div>
                        <label>Date</label>
                        <input type="date" name="appointment_date" id="dateInput"
                               min="<?php echo date('Y-m-d'); ?>"
                               value="<?php echo htmlspecialchars($selected_date); ?>" required>
                    </div>
                    <div>
                        <label>Time</label>
                        <select name="appointment_time" id="timeSelect" required>
                            <option value="">-- Select time --</option>
                            <?php
                            $start = strtotime('09:00:00');
                            $end   = strtotime('17:00:00');

                            for ($t = $start; $t <= $end; $t += 300) {
                                $value = date('H:i:s', $t);
                                $label = date('g:i A', $t);
                                $isSelected = ($selected_time == $value) ? 'selected' : '';
                                echo "<option value=\"$value\" data-label=\"$label\" $isSelected>$label</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <label>Mobile Number</label>
                <input type="text" name="customer_phone" placeholder="0917 123 4567"
                       value="<?php echo htmlspecialchars($entered_phone); ?>" required>

                <label>Notes for your barber (Optional)</label>
                <input type="text" name="notes" placeholder="e.g., Low taper fade, keep top length"
                       value="<?php echo htmlspecialchars($entered_notes); ?>">

                <button type="submit" class="btn btn-orange btn-full">Confirm Booking ↗</button>
            </form>
        </div>
    </section>

    <script src="script.js?v=10"></script>
</body>
</html>