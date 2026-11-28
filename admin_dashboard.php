<?php
session_start();
include 'db.php';

// 1. Security Check: Only allow users with role = 'admin'
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$message = "";
$messageType = "";

// 2. Handle Complete / Cancel Actions from the Buttons
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $action = $_GET['action'];

    if ($action == 'complete') {
        mysqli_query($conn, "UPDATE appointments SET status = 'completed' WHERE id = $id");
        $message = "Appointment marked as completed!";
        $messageType = "success";
    } elseif ($action == 'cancel') {
        mysqli_query($conn, "UPDATE appointments SET status = 'cancelled' WHERE id = $id");
        $message = "Appointment cancelled.";
        $messageType = "error";
    }
}

// 3. Handle Walk-In Booking Form Submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $customer_name  = mysqli_real_escape_string($conn, $_POST['customer_name']);
    $customer_phone = mysqli_real_escape_string($conn, $_POST['customer_phone']);
    $service_id     = (int) $_POST['service_id'];
    $barber_id      = (int) $_POST['barber_id'];
    $date           = mysqli_real_escape_string($conn, $_POST['appointment_date']);
    $time           = mysqli_real_escape_string($conn, $_POST['appointment_time']);
    $notes          = mysqli_real_escape_string($conn, $_POST['notes']);

    // Check if the barber is already booked at that date & time
    $check = mysqli_query($conn, "SELECT id FROM appointments 
                                  WHERE barber_id = $barber_id 
                                    AND appointment_date = '$date' 
                                    AND appointment_time = '$time' 
                                    AND status != 'cancelled'");

    if (mysqli_num_rows($check) > 0) {
        $message = "That barber already has a booking at that date and time.";
        $messageType = "error";
    } else {
        $insert = "INSERT INTO appointments (customer_name, customer_phone, barber_id, service_id, appointment_date, appointment_time, status, notes)
                   VALUES ('$customer_name', '$customer_phone', $barber_id, $service_id, '$date', '$time', 'pending', '$notes')";
        mysqli_query($conn, $insert);
        $message = "Walk-in appointment added for $customer_name!";
        $messageType = "success";
    }
}

// 4. Calculate Top Summary Numbers
$today = date('Y-m-d');
$todayCount     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM appointments WHERE appointment_date = '$today' AND status != 'cancelled'"))['total'];
$pendingCount   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM appointments WHERE status = 'pending'"))['total'];
$completedCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM appointments WHERE status = 'completed'"))['total'];
$revenueRow     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(s.price), 0) AS total FROM appointments a JOIN services s ON a.service_id = s.id WHERE a.status = 'completed'"));
$totalRevenue   = $revenueRow['total'];

// 5. Filter Appointments by Status Tab
$filterStatus = isset($_GET['status']) ? $_GET['status'] : 'all';
$whereClause = "";
if ($filterStatus != 'all') {
    $safeStatus = mysqli_real_escape_string($conn, $filterStatus);
    $whereClause = "WHERE a.status = '$safeStatus'";
}

$sql = "SELECT a.*, s.name AS service_name, s.price, u.name AS barber_name
        FROM appointments a
        JOIN services s ON a.service_id = s.id
        JOIN users u ON a.barber_id = u.id
        $whereClause
        ORDER BY a.appointment_date DESC, a.appointment_time ASC";
$appointments = mysqli_query($conn, $sql);

// Dropdown options for the Walk-In form
$services = mysqli_query($conn, "SELECT * FROM services ORDER BY id ASC");
$barbers  = mysqli_query($conn, "SELECT * FROM users WHERE role = 'barber' ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — Corner Chair</title>
    <link rel="stylesheet" href="style.css?v=3">
</head>
<body>

    <header class="navbar">
        <div class="container nav-content">
            <a href="admin_dashboard.php" class="brand">Corner Chair <span style="color:#d96b27;">Admin</span></a>
            <nav class="nav-links" id="navLinks">
                <a href="#walkin">Add Walk-In</a>
                <a href="logout.php" class="btn btn-dark">Logout</a>
            </nav>
            <button class="menu-toggle" id="menuToggle">☰</button>
        </div>
    </header>

    <section class="services-section container">
        <div class="section-heading">
            <p class="eyebrow">SHOP COMMAND CENTER</p>
            <h2>Manage the floor.<br><em>Keep chairs moving.</em></h2>
        </div>

        <?php if ($message != ""): ?>
            <div class="alert alert-<?php echo $messageType; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <!-- 4 Summary Cards -->
        <div class="stats-grid">
            <div class="stat-box">
                <span class="eyebrow">TODAY'S CHAIRS</span>
                <strong><?php echo $todayCount; ?></strong>
                <p>Active bookings today</p>
            </div>
            <div class="stat-box">
                <span class="eyebrow">PENDING</span>
                <strong><?php echo $pendingCount; ?></strong>
                <p>Waiting in queue</p>
            </div>
            <div class="stat-box">
                <span class="eyebrow">COMPLETED</span>
                <strong><?php echo $completedCount; ?></strong>
                <p>Finished haircuts</p>
            </div>
            <div class="stat-box">
                <span class="eyebrow">TOTAL REVENUE</span>
                <strong>₱<?php echo number_format($totalRevenue, 2); ?></strong>
                <p>From completed cuts</p>
            </div>
        </div>

        <!-- Status Filter Tabs -->
        <div class="filter-bar">
            <a href="admin_dashboard.php?status=all" class="filter-btn <?php echo $filterStatus == 'all' ? 'active' : ''; ?>">All</a>
            <a href="admin_dashboard.php?status=pending" class="filter-btn <?php echo $filterStatus == 'pending' ? 'active' : ''; ?>">Pending</a>
            <a href="admin_dashboard.php?status=completed" class="filter-btn <?php echo $filterStatus == 'completed' ? 'active' : ''; ?>">Completed</a>
            <a href="admin_dashboard.php?status=cancelled" class="filter-btn <?php echo $filterStatus == 'cancelled' ? 'active' : ''; ?>">Cancelled</a>
        </div>

        <!-- Master Appointment List -->
        <div class="service-list">
            <?php if (mysqli_num_rows($appointments) == 0): ?>
                <p style="padding: 24px 0;">No appointments found for this filter.</p>
            <?php else: ?>
                <?php $num = 1; while ($row = mysqli_fetch_assoc($appointments)): ?>
                    <article class="service-row">
                        <span class="service-number">0<?php echo $num++; ?></span>

                        <div class="service-info">
                            <h3>
                                <?php echo $row['customer_name']; ?>
                                <span class="badge badge-<?php echo $row['status']; ?>">
                                    <?php echo ucfirst($row['status']); ?>
                                </span>
                            </h3>
                            <p>
                                <strong><?php echo $row['service_name']; ?></strong> ·
                                Barber: <?php echo $row['barber_name']; ?> ·
                                <?php echo date('M d, Y', strtotime($row['appointment_date'])); ?> at
                                <?php echo date('g:i A', strtotime($row['appointment_time'])); ?>
                            </p>
                            <?php if ($row['customer_phone'] != "" || $row['notes'] != ""): ?>
                                <p style="font-size: 0.82rem; margin-top: 4px;">
                                    Phone: <?php echo $row['customer_phone']; ?>
                                    <?php echo $row['notes'] != "" ? " · Note: " . $row['notes'] : ""; ?>
                                </p>
                            <?php endif; ?>
                        </div>

                        <div class="row-right">
                            <strong class="service-price">₱<?php echo number_format($row['price'], 2); ?></strong>

                            <?php if ($row['status'] == 'pending'): ?>
                                <div class="action-group">
                                    <a href="admin_dashboard.php?action=complete&id=<?php echo $row['id']; ?>" class="btn-small-complete">Complete</a>
                                    <a href="admin_dashboard.php?action=cancel&id=<?php echo $row['id']; ?>" class="btn-small-cancel" onclick="return confirm('Cancel this booking?');">Cancel</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Front Desk Walk-In Form -->
    <section class="booking-banner container" id="walkin">
        <div class="booking-intro">
            <p class="eyebrow">FRONT DESK WALK-IN</p>
            <h2>Add a walk-in<br><em>to the book.</em></h2>
            <p>Log walk-in or phone clients right away so online customers cannot double-book the same chair.</p>
        </div>

        <form method="POST" action="admin_dashboard.php" class="walkin-card">
            <label>Client Name</label>
            <input type="text" name="customer_name" placeholder="Walk-in client name" required>

            <label>Phone Number</label>
            <input type="text" name="customer_phone" placeholder="0917 000 0000" required>

            <label>Service</label>
            <select name="service_id" required>
                <option value="">-- Choose service --</option>
                <?php while ($srv = mysqli_fetch_assoc($services)): ?>
                    <option value="<?php echo $srv['id']; ?>">
                        <?php echo $srv['name']; ?> — ₱<?php echo number_format($srv['price'], 2); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label>Barber</label>
            <select name="barber_id" required>
                <option value="">-- Choose barber --</option>
                <?php while ($b = mysqli_fetch_assoc($barbers)): ?>
                    <option value="<?php echo $b['id']; ?>"><?php echo $b['name']; ?></option>
                <?php endwhile; ?>
            </select>

            <div class="two-col">
                <div>
                    <label>Date</label>
                    <input type="date" name="appointment_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div>
                    <label>Time</label>
                    <select name="appointment_time" required>
                        <option value="09:00:00">9:00 AM</option>
                        <option value="10:00:00">10:00 AM</option>
                        <option value="11:00:00">11:00 AM</option>
                        <option value="13:00:00">1:00 PM</option>
                        <option value="14:00:00">2:00 PM</option>
                        <option value="15:00:00">3:00 PM</option>
                        <option value="16:00:00">4:00 PM</option>
                        <option value="17:00:00">5:00 PM</option>
                    </select>
                </div>
            </div>

            <label>Notes</label>
            <input type="text" name="notes" value="Walk-in client">

            <button type="submit" class="btn btn-orange btn-full">Add Walk-In ↗</button>
        </form>
    </section>

    <script src="script.js"></script>
</body>
</html>