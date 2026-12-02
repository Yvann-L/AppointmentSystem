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

$customer_name = mysqli_real_escape_string($conn, $_SESSION['user_name']);
$message = "";
$messageType = "";

// 1. Handle Cancel Button
if (isset($_GET['cancel_id'])) {
    $cancel_id = (int) $_GET['cancel_id'];
    mysqli_query($conn, "UPDATE appointments SET status = 'cancelled' WHERE id = $cancel_id AND customer_name = '$customer_name' AND status = 'pending'");
    header("Location: dashboard.php?cancelled=1");
    exit();
}

// 2. Handle Reschedule Form Submission with Duration Overlap Check
$reschedule_id = isset($_GET['reschedule_id']) ? (int) $_GET['reschedule_id'] : 0;

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['reschedule_submit'])) {
    $appt_id       = (int) $_POST['appointment_id'];
    $new_barber    = (int) $_POST['barber_id'];
    $new_date      = mysqli_real_escape_string($conn, $_POST['appointment_date']);
    $new_time      = mysqli_real_escape_string($conn, $_POST['appointment_time']);
    $reschedule_id = $appt_id;

    // Check if selected barber is off duty
    $barberCheck = mysqli_query($conn, "SELECT name, status FROM barbers WHERE id = $new_barber");
    $barberData  = mysqli_fetch_assoc($barberCheck);

    if ($barberData && $barberData['status'] == 'off_duty') {
        $message = "Sorry, " . $barberData['name'] . " is currently off duty. Please select another barber.";
        $messageType = "error";
    } elseif (strtotime("$new_date $new_time") <= time()) {
        $message = "Please choose a future date and time.";
        $messageType = "error";
    } else {
        // Get duration of this appointment's service
        $apptSrvRes = mysqli_query($conn, "SELECT s.duration_minutes 
                                           FROM appointments a 
                                           JOIN services s ON a.service_id = s.id 
                                           WHERE a.id = $appt_id");
        $apptSrvRow  = mysqli_fetch_assoc($apptSrvRes);
        $newDuration = $apptSrvRow ? getDurationMinutes($apptSrvRow['duration_minutes']) : 15;

        $newStart = strtotime("$new_date $new_time");
        $newEnd   = $newStart + ($newDuration * 60);

        // Check for overlapping bookings (excluding this appointment's own ID)
        $existingRes = mysqli_query($conn, "SELECT a.appointment_time, s.duration_minutes
                                            FROM appointments a
                                            JOIN services s ON a.service_id = s.id
                                            WHERE a.barber_id = $new_barber
                                              AND a.appointment_date = '$new_date'
                                              AND a.status != 'cancelled'
                                              AND a.id != $appt_id");

        $conflictWindow = "";
        while ($exRow = mysqli_fetch_assoc($existingRes)) {
            $exStart = strtotime("$new_date " . $exRow['appointment_time']);
            $exEnd   = $exStart + (getDurationMinutes($exRow['duration_minutes']) * 60);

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
            mysqli_query($conn, "UPDATE appointments 
                                 SET barber_id = $new_barber, 
                                     appointment_date = '$new_date', 
                                     appointment_time = '$new_time' 
                                 WHERE id = $appt_id 
                                   AND customer_name = '$customer_name' 
                                   AND status = 'pending'");
            header("Location: dashboard.php?rescheduled=1");
            exit();
        }
    }
}

// 3. Fetch this customer's appointments
$sql = "SELECT a.*, s.name AS service_name, s.price, b.name AS barber_name
        FROM appointments a
        JOIN services s ON a.service_id = s.id
        JOIN barbers b ON a.barber_id = b.id
        WHERE a.customer_name = '$customer_name'
        ORDER BY a.appointment_date DESC, a.appointment_time ASC";
$appointments = mysqli_query($conn, $sql);

// Load barbers list if rescheduling
$barbersList = [];
if ($reschedule_id > 0) {
    $bRes = mysqli_query($conn, "SELECT * FROM barbers ORDER BY status ASC, name ASC");
    while ($bRow = mysqli_fetch_assoc($bRes)) {
        $barbersList[] = $bRow;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard — Corner Chair</title>
    <link rel="stylesheet" href="style.css?v=6">
</head>
<body>

    <header class="navbar">
        <div class="container nav-content">
            <a href="index.php" class="brand">Corner Chair</a>
            <nav class="nav-links" id="navLinks">
                <a href="dashboard.php">Home</a>
                <a href="services.php">Browse Services</a>
                <a href="book.php" class="btn btn-orange">+ Book New</a>
                <a href="logout.php" class="btn btn-dark">Logout</a>
            </nav>
            <button class="menu-toggle" id="menuToggle">☰</button>
        </div>
    </header>

    <section class="services-section container">
        <div class="section-header-row">
            <div class="section-heading">
                <p class="eyebrow">CLIENT ACCOUNT</p>
                <h2>Welcome back,<br><em><?php echo htmlspecialchars($_SESSION['user_name']); ?>.</em></h2>
            </div>
            <a href="services.php" class="filter-btn">Browse All Services ↗</a>
        </div>

        <?php if (isset($_GET['booked'])): ?>
            <div class="alert alert-success">Your appointment has been booked!</div>
        <?php endif; ?>

        <?php if (isset($_GET['rescheduled'])): ?>
            <div class="alert alert-success">Your appointment has been rescheduled!</div>
        <?php endif; ?>

        <?php if (isset($_GET['cancelled'])): ?>
            <div class="alert alert-error">Your appointment was cancelled.</div>
        <?php endif; ?>

        <?php if ($message != ""): ?>
            <div class="alert alert-<?php echo $messageType; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="service-list">
            <?php if (mysqli_num_rows($appointments) == 0): ?>
                <p style="padding: 24px 0;">You have no appointments yet. Click <strong>+ Book New</strong> to grab a chair.</p>
            <?php else: ?>
                <?php $num = 1; while ($row = mysqli_fetch_assoc($appointments)): ?>
                    <article class="service-row">
                        <span class="service-number"><?php echo str_pad((string)$num++, 2, '0', STR_PAD_LEFT); ?></span>

                        <div class="service-info">
                            <h3>
                                <?php echo htmlspecialchars($row['service_name']); ?>
                                <span class="badge badge-<?php echo $row['status']; ?>">
                                    <?php echo ucfirst($row['status']); ?>
                                </span>
                            </h3>
                            <p>
                                Barber: <strong><?php echo htmlspecialchars($row['barber_name']); ?></strong> ·
                                <?php echo date('M d, Y', strtotime($row['appointment_date'])); ?> at
                                <?php echo date('g:i A', strtotime($row['appointment_time'])); ?>
                            </p>
                        </div>

                        <div class="row-right">
                            <strong class="service-price">₱<?php echo number_format($row['price'], 2); ?></strong>
                            <?php if ($row['status'] == 'pending'): ?>
                                <div class="action-group">
                                    <a href="dashboard.php?reschedule_id=<?php echo $row['id']; ?>"
                                       class="btn-small-complete">Reschedule</a>
                                    <a href="dashboard.php?cancel_id=<?php echo $row['id']; ?>"
                                       class="btn-small-cancel"
                                       onclick="return confirm('Cancel this appointment?');">Cancel</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </article>

                    <?php if ($row['status'] == 'pending' && $reschedule_id === (int) $row['id']): ?>
                        <!-- Hidden input so script.js knows this appointment's service duration -->
                        <form method="POST" action="dashboard.php?reschedule_id=<?php echo $row['id']; ?>" class="inline-barber-form" style="padding: 18px 0; border-bottom: 1px solid rgba(28, 25, 23, 0.15);">
                            <input type="hidden" name="reschedule_submit" value="1">
                            <input type="hidden" name="appointment_id" value="<?php echo $row['id']; ?>">
                            <input type="hidden" id="serviceSelect" value="<?php echo $row['service_id']; ?>">

                            <select name="barber_id" id="barberSelect" required style="flex: 1 1 200px; padding: 11px 14px; border-radius: 10px; border: 1px solid rgba(28, 25, 23, 0.22); background: #fff;">
                                <?php foreach ($barbersList as $b): ?>
                                    <option value="<?php echo $b['id']; ?>" <?php echo ($b['id'] == $row['barber_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($b['name']); ?>
                                        <?php echo ($b['status'] == 'off_duty') ? ' — (Off Duty)' : ''; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <input type="date" name="appointment_date" id="dateInput"
                                   min="<?php echo date('Y-m-d'); ?>"
                                   value="<?php echo htmlspecialchars($row['appointment_date']); ?>" required>

                            <select name="appointment_time" id="timeSelect" data-exclude-id="<?php echo $row['id']; ?>" required style="flex: 1 1 150px; padding: 11px 14px; border-radius: 10px; border: 1px solid rgba(28, 25, 23, 0.22); background: #fff;">
                                <option value="">-- Select time --</option>
                                <?php
                                $start = strtotime('09:00:00');
                                $end   = strtotime('17:00:00');
                                for ($t = $start; $t <= $end; $t += 300) {
                                    $val = date('H:i:s', $t);
                                    $lbl = date('g:i A', $t);
                                    $sel = ($row['appointment_time'] == $val) ? 'selected' : '';
                                    echo "<option value=\"$val\" data-label=\"$lbl\" $sel>$lbl</option>";
                                }
                                ?>
                            </select>

                            <button type="submit" class="btn btn-orange">Save New Time</button>
                            <a href="dashboard.php" class="filter-btn">Close</a>
                        </form>
                    <?php endif; ?>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </section>

    <script src="script.js?v=7"></script>
</body>
</html>