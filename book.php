<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $customer_name  = mysqli_real_escape_string($conn, $_SESSION['user_name']);
    $customer_phone = mysqli_real_escape_string($conn, $_POST['customer_phone']);
    $service_id     = (int) $_POST['service_id'];
    $barber_id      = (int) $_POST['barber_id'];
    $date           = mysqli_real_escape_string($conn, $_POST['appointment_date']);
    $time           = mysqli_real_escape_string($conn, $_POST['appointment_time']);
    $notes          = mysqli_real_escape_string($conn, $_POST['notes']);

    // Prevent booking a past hour on today's date
    if (strtotime("$date $time") <= time()) {
        $message = "Please choose a future date and time.";
        $messageType = "error";
    } else {
        // Double-booking check against the barbers table ID
        $checkSql = "SELECT id FROM appointments 
                     WHERE barber_id = $barber_id 
                       AND appointment_date = '$date' 
                       AND appointment_time = '$time' 
                       AND status != 'cancelled'";
        $checkResult = mysqli_query($conn, $checkSql);

        if (mysqli_num_rows($checkResult) > 0) {
            $message = "Sorry, that barber is already booked at that date and time.";
            $messageType = "error";
        } else {
            $insertSql = "INSERT INTO appointments (customer_name, customer_phone, barber_id, service_id, appointment_date, appointment_time, status, notes)
                          VALUES ('$customer_name', '$customer_phone', $barber_id, $service_id, '$date', '$time', 'pending', '$notes')";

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
$barbers  = mysqli_query($conn, "SELECT * FROM barbers WHERE status = 'active' ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment — Corner Chair</title>
    <link rel="stylesheet" href="style.css?v=4">
</head>
<body>

    <header class="navbar">
        <div class="container nav-content">
            <a href="index.php" class="brand">Corner Chair</a>
            <nav class="nav-links">
                <a href="dashboard.php">Home</a>
                <a href="dashboard.php">My Appointments</a>
                <a href="logout.php" class="btn btn-dark">Logout</a>
            </nav>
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
                <select name="service_id" required>
                    <option value="">-- Choose a haircut --</option>
                    <?php while ($srv = mysqli_fetch_assoc($services)): ?>
                        <option value="<?php echo $srv['id']; ?>">
                            <?php echo $srv['name']; ?> — ₱<?php echo number_format($srv['price'], 2); ?> (<?php echo $srv['duration_minutes']; ?> min)
                        </option>
                    <?php endwhile; ?>
                </select>

                <label>Choose Barber</label>
                <select name="barber_id" id="barberSelect" required>
                    <option value="">-- Choose a barber --</option>
                    <?php while ($barber = mysqli_fetch_assoc($barbers)): ?>
                        <option value="<?php echo $barber['id']; ?>">
                            <?php echo $barber['name']; ?> (<?php echo $barber['specialty']; ?>)
                        </option>
                    <?php endwhile; ?>
                </select>

                <div class="two-col">
                    <div>
                        <label>Date</label>
                        <input type="date" name="appointment_date" id="dateInput" min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div>
                        <label>Time</label>
                        <select name="appointment_time" id="timeSelect" required>
                            <option value="">-- Select time --</option>
                            <option value="09:00:00" data-label="9:00 AM">9:00 AM</option>
                            <option value="10:00:00" data-label="10:00 AM">10:00 AM</option>
                            <option value="11:00:00" data-label="11:00 AM">11:00 AM</option>
                            <option value="13:00:00" data-label="1:00 PM">1:00 PM</option>
                            <option value="14:00:00" data-label="2:00 PM">2:00 PM</option>
                            <option value="15:00:00" data-label="3:00 PM">3:00 PM</option>
                            <option value="16:00:00" data-label="4:00 PM">4:00 PM</option>
                            <option value="17:00:00" data-label="5:00 PM">5:00 PM</option>
                        </select>
                    </div>
                </div>

                <label>Mobile Number</label>
                <input type="text" name="customer_phone" placeholder="0917 123 4567" required>

                <label>Notes for your barber (Optional)</label>
                <input type="text" name="notes" placeholder="e.g., Low taper fade, keep top length">

                <button type="submit" class="btn btn-orange btn-full">Confirm Booking ↗</button>
            </form>
        </div>
    </section>

    <script src="script.js?v=4"></script>
</body>
</html>