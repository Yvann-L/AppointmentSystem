<?php
session_start();
include 'db.php';

// 1. Security Check: Only allow admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php");
    exit();
}

function getDurationMinutes($durationStr) {
    preg_match_all('/\d+/', (string)$durationStr, $matches);
    return !empty($matches[0]) ? (int) max($matches[0]) : 15;
}

$message = "";
$messageType = "";

// 2. Handle GET Actions (Complete/Cancel Appointment, Toggle Barber, Delete Service)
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
    } elseif ($action == 'toggle_barber') {
        mysqli_query($conn, "UPDATE barbers SET status = IF(status = 'active', 'off_duty', 'active') WHERE id = $id");
        $message = "Barber availability updated.";
        $messageType = "success";
    } elseif ($action == 'delete_service') {
        $used = mysqli_query($conn, "SELECT id FROM appointments WHERE service_id = $id");
        if (mysqli_num_rows($used) > 0) {
            $message = "Cannot delete this service because existing appointments use it.";
            $messageType = "error";
        } else {
            mysqli_query($conn, "DELETE FROM services WHERE id = $id");
            $message = "Service removed from the menu.";
            $messageType = "success";
        }
    }
}

// 3. Handle POST Forms (Walk-In Booking, Add Barber, Add Service, Edit Service)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $form_type = isset($_POST['form_type']) ? $_POST['form_type'] : 'walkin';

    if ($form_type == 'add_barber') {
        $barber_name = mysqli_real_escape_string($conn, $_POST['barber_name']);
        $specialty   = mysqli_real_escape_string($conn, $_POST['specialty']);

        if ($barber_name != '') {
            mysqli_query($conn, "INSERT INTO barbers (name, specialty, status) VALUES ('$barber_name', '$specialty', 'active')");
            $message = "New barber $barber_name added to the roster!";
            $messageType = "success";
        }
    } elseif ($form_type == 'add_service') {
        $srv_name  = mysqli_real_escape_string($conn, $_POST['service_name']);
        $srv_desc  = mysqli_real_escape_string($conn, $_POST['service_desc']);
        $srv_price = (float) $_POST['service_price'];
        $srv_dur   = mysqli_real_escape_string($conn, $_POST['duration_minutes']);

        if ($srv_name != '' && $srv_price >= 0) {
            mysqli_query($conn, "INSERT INTO services (name, description, price, duration_minutes) 
                                 VALUES ('$srv_name', '$srv_desc', $srv_price, '$srv_dur')");
            $message = "New service '$srv_name' added to the menu!";
            $messageType = "success";
        }
    } elseif ($form_type == 'edit_service') {
        $srv_id    = (int) $_POST['service_id'];
        $srv_name  = mysqli_real_escape_string($conn, $_POST['service_name']);
        $srv_desc  = mysqli_real_escape_string($conn, $_POST['service_desc']);
        $srv_price = (float) $_POST['service_price'];
        $srv_dur   = mysqli_real_escape_string($conn, $_POST['duration_minutes']);

        if ($srv_id > 0 && $srv_name != '' && $srv_price >= 0) {
            mysqli_query($conn, "UPDATE services 
                                 SET name = '$srv_name', 
                                     description = '$srv_desc', 
                                     price = $srv_price, 
                                     duration_minutes = '$srv_dur' 
                                 WHERE id = $srv_id");
            $message = "Service '$srv_name' updated!";
            $messageType = "success";
        }
    } else {
        // Walk-In Booking Form with Duration Overlap Check
        $customer_name  = mysqli_real_escape_string($conn, $_POST['customer_name']);
        $customer_phone = mysqli_real_escape_string($conn, $_POST['customer_phone']);
        $service_id     = (int) $_POST['service_id'];
        $barber_id      = (int) $_POST['barber_id'];
        $date           = mysqli_real_escape_string($conn, $_POST['appointment_date']);
        $time           = mysqli_real_escape_string($conn, $_POST['appointment_time']);
        $notes          = mysqli_real_escape_string($conn, $_POST['notes']);

        $srvRes = mysqli_query($conn, "SELECT duration_minutes FROM services WHERE id = $service_id");
        $srvRow = mysqli_fetch_assoc($srvRes);
        $newDuration = $srvRow ? getDurationMinutes($srvRow['duration_minutes']) : 15;

        $newStart = strtotime("$date $time");
        $newEnd   = $newStart + ($newDuration * 60);

        $existingRes = mysqli_query($conn, "SELECT a.appointment_time, s.duration_minutes
                                            FROM appointments a
                                            JOIN services s ON a.service_id = s.id
                                            WHERE a.barber_id = $barber_id
                                              AND a.appointment_date = '$date'
                                              AND a.status != 'cancelled'");
        $conflictWindow = "";
        while ($row = mysqli_fetch_assoc($existingRes)) {
            $exStart = strtotime("$date " . $row['appointment_time']);
            $exEnd   = $exStart + (getDurationMinutes($row['duration_minutes']) * 60);

            if ($newStart < $exEnd && $newEnd > $exStart) {
                $conflictWindow = date('g:i A', $exStart) . " to " . date('g:i A', $exEnd);
                break;
            }
        }

        if ($conflictWindow != "") {
            $message = "That barber is already booked from $conflictWindow on that date.";
            $messageType = "error";
        } else {
            $insert = "INSERT INTO appointments (customer_name, customer_phone, barber_id, service_id, appointment_date, appointment_time, status, notes)
                       VALUES ('$customer_name', '$customer_phone', $barber_id, $service_id, '$date', '$time', 'pending', '$notes')";
            mysqli_query($conn, $insert);
            $message = "Walk-in appointment added for $customer_name!";
            $messageType = "success";
        }
    }
}

// 4. Summary Metrics
$today = date('Y-m-d');
$todayCount     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM appointments WHERE appointment_date = '$today' AND status != 'cancelled'"))['total'];
$pendingCount   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM appointments WHERE status = 'pending'"))['total'];
$completedCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM appointments WHERE status = 'completed'"))['total'];
$revenueRow     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(s.price), 0) AS total FROM appointments a JOIN services s ON a.service_id = s.id WHERE a.status = 'completed'"));
$totalRevenue   = $revenueRow['total'];

// 5. Combined Filters (Status + Date + Search)
$filterStatus = isset($_GET['status']) ? $_GET['status'] : 'all';
$filterDate   = isset($_GET['date']) ? trim($_GET['date']) : '';
$searchQuery  = isset($_GET['q']) ? trim($_GET['q']) : '';

$conditions = [];

if ($filterStatus != 'all') {
    $safeStatus = mysqli_real_escape_string($conn, $filterStatus);
    $conditions[] = "a.status = '$safeStatus'";
}
if ($filterDate != '') {
    $safeDate = mysqli_real_escape_string($conn, $filterDate);
    $conditions[] = "a.appointment_date = '$safeDate'";
}
if ($searchQuery != '') {
    $safeSearch = mysqli_real_escape_string($conn, $searchQuery);
    $conditions[] = "(a.customer_name LIKE '%$safeSearch%' 
                      OR a.customer_phone LIKE '%$safeSearch%' 
                      OR b.name LIKE '%$safeSearch%' 
                      OR s.name LIKE '%$safeSearch%')";
}

$whereClause = "";
if (count($conditions) > 0) {
    $whereClause = "WHERE " . implode(" AND ", $conditions);
}

$sql = "SELECT a.*, s.name AS service_name, s.price, b.name AS barber_name
        FROM appointments a
        JOIN services s ON a.service_id = s.id
        JOIN barbers b ON a.barber_id = b.id
        $whereClause
        ORDER BY a.appointment_date DESC, a.appointment_time ASC";
$appointments = mysqli_query($conn, $sql);

// Dropdown & Roster Lists
$services      = mysqli_query($conn, "SELECT * FROM services ORDER BY id ASC");
$activeBarbers = mysqli_query($conn, "SELECT * FROM barbers WHERE status = 'active' ORDER BY name ASC");
$allBarbers    = mysqli_query($conn, "SELECT * FROM barbers ORDER BY id ASC");
$allServices   = mysqli_query($conn, "SELECT * FROM services ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — Corner Chair</title>
    <link rel="stylesheet" href="style.css?v=7">
</head>
<body>

    <header class="navbar">
        <div class="container nav-content">
            <div class="brand-wrap">
                <a href="admin_dashboard.php" class="brand">Corner Chair <span style="color:#d96b27;">Admin</span></a>
                <span id="liveClock" class="live-clock"></span>
            </div>
            <nav class="nav-links" id="navLinks">
                <a href="#walkin">Add Walk-In</a>
                <a href="#barbers">Barbers</a>
                <a href="#services-manage">Services</a>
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

        <!-- Search & Date Filter Bar -->
        <form method="GET" action="admin_dashboard.php" class="admin-search-bar">
            <input type="hidden" name="status" value="<?php echo htmlspecialchars($filterStatus); ?>">
            <input type="text" name="q" placeholder="Search client name, phone, barber, or cut..."
                   value="<?php echo htmlspecialchars($searchQuery); ?>">
            <input type="date" name="date" value="<?php echo htmlspecialchars($filterDate); ?>">
            <button type="submit" class="btn btn-dark">Search</button>
            <a href="admin_dashboard.php?status=<?php echo urlencode($filterStatus); ?>&date=<?php echo $today; ?>"
               class="filter-btn <?php echo $filterDate == $today ? 'active' : ''; ?>">Today</a>
            <?php if ($filterDate != '' || $searchQuery != '' || $filterStatus != 'all'): ?>
                <a href="admin_dashboard.php" class="filter-btn">Reset</a>
            <?php endif; ?>
        </form>

        <!-- Status Filter Tabs -->
        <div class="filter-bar">
            <?php $baseQuery = "&date=" . urlencode($filterDate) . "&q=" . urlencode($searchQuery); ?>
            <a href="admin_dashboard.php?status=all<?php echo $baseQuery; ?>" class="filter-btn <?php echo $filterStatus == 'all' ? 'active' : ''; ?>">All</a>
            <a href="admin_dashboard.php?status=pending<?php echo $baseQuery; ?>" class="filter-btn <?php echo $filterStatus == 'pending' ? 'active' : ''; ?>">Pending</a>
            <a href="admin_dashboard.php?status=completed<?php echo $baseQuery; ?>" class="filter-btn <?php echo $filterStatus == 'completed' ? 'active' : ''; ?>">Completed</a>
            <a href="admin_dashboard.php?status=cancelled<?php echo $baseQuery; ?>" class="filter-btn <?php echo $filterStatus == 'cancelled' ? 'active' : ''; ?>">Cancelled</a>
        </div>

        <!-- Master Appointment List -->
        <div class="service-list">
            <?php if (mysqli_num_rows($appointments) == 0): ?>
                <p style="padding: 24px 0;">No appointments found matching your search or filter.</p>
            <?php else: ?>
                <?php $num = 1; while ($row = mysqli_fetch_assoc($appointments)): ?>
                    <article class="service-row">
                        <span class="service-number"><?php echo str_pad((string)$num++, 2, '0', STR_PAD_LEFT); ?></span>

                        <div class="service-info">
                            <h3>
                                <?php echo htmlspecialchars($row['customer_name']); ?>
                                <span class="badge badge-<?php echo $row['status']; ?>">
                                    <?php echo ucfirst($row['status']); ?>
                                </span>
                            </h3>
                            <p>
                                <strong><?php echo htmlspecialchars($row['service_name']); ?></strong> ·
                                Barber: <?php echo htmlspecialchars($row['barber_name']); ?> ·
                                <?php echo date('M d, Y', strtotime($row['appointment_date'])); ?> at
                                <?php echo date('g:i A', strtotime($row['appointment_time'])); ?>
                            </p>
                            <?php if ($row['customer_phone'] != "" || $row['notes'] != ""): ?>
                                <p style="font-size: 0.82rem; margin-top: 4px;">
                                    Phone: <?php echo htmlspecialchars($row['customer_phone']); ?>
                                    <?php echo $row['notes'] != "" ? " · Note: " . htmlspecialchars($row['notes']) : ""; ?>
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
            <input type="hidden" name="form_type" value="walkin">

            <label>Client Name</label>
            <input type="text" name="customer_name" placeholder="Walk-in client name" required>

            <label>Phone Number</label>
            <input type="text" name="customer_phone" placeholder="0917 000 0000" required>

            <label>Service</label>
            <select name="service_id" required>
                <option value="">-- Choose service --</option>
                <?php while ($srv = mysqli_fetch_assoc($services)): ?>
                    <option value="<?php echo $srv['id']; ?>">
                        <?php echo htmlspecialchars($srv['name']); ?> — ₱<?php echo number_format($srv['price'], 2); ?> (<?php echo htmlspecialchars($srv['duration_minutes']); ?>)
                    </option>
                <?php endwhile; ?>
            </select>

            <label>Barber</label>
            <select name="barber_id" required>
                <option value="">-- Choose barber --</option>
                <?php while ($b = mysqli_fetch_assoc($activeBarbers)): ?>
                    <option value="<?php echo $b['id']; ?>"><?php echo htmlspecialchars($b['name']); ?></option>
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
                        <?php
                        $start = strtotime('09:00:00');
                        $end   = strtotime('17:00:00');
                        for ($time = $start; $time <= $end; $time += 300) {
                            $value = date('H:i:s', $time);
                            $label = date('g:i A', $time);
                            echo "<option value=\"$value\">$label</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>

            <label>Notes</label>
            <input type="text" name="notes" value="Walk-in client">

            <button type="submit" class="btn btn-orange btn-full">Add Walk-In ↗</button>
        </form>
    </section>

    <!-- Barber Roster Management Section -->
    <section class="services-section container" id="barbers">
        <div class="section-heading">
            <p class="eyebrow">SHOP ROSTER</p>
            <h2>Manage your<br><em>barbers.</em></h2>
        </div>

        <form method="POST" action="admin_dashboard.php#barbers" class="inline-barber-form">
            <input type="hidden" name="form_type" value="add_barber">
            <input type="text" name="barber_name" placeholder="New barber name (e.g., Carlo Cruz)" required>
            <input type="text" name="specialty" placeholder="Specialty (e.g., Taper Fades)" required>
            <button type="submit" class="btn btn-dark">+ Add Barber</button>
        </form>

        <div class="service-list">
            <?php $bNum = 1; while ($barber = mysqli_fetch_assoc($allBarbers)): ?>
                <article class="service-row">
                    <span class="service-number"><?php echo str_pad((string)$bNum++, 2, '0', STR_PAD_LEFT); ?></span>
                    <div class="service-info">
                        <h3>
                            <?php echo htmlspecialchars($barber['name']); ?>
                            <span class="badge <?php echo $barber['status'] == 'active' ? 'badge-completed' : 'badge-cancelled'; ?>">
                                <?php echo $barber['status'] == 'active' ? 'Active' : 'Off Duty'; ?>
                            </span>
                        </h3>
                        <p>Specialty: <?php echo htmlspecialchars($barber['specialty']); ?></p>
                    </div>
                    <div class="row-right">
                        <a href="admin_dashboard.php?action=toggle_barber&id=<?php echo $barber['id']; ?>#barbers" class="filter-btn">
                            <?php echo $barber['status'] == 'active' ? 'Set Off Duty' : 'Set Active'; ?>
                        </a>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>
    </section>

    <!-- Service Menu Management Section -->
    <section class="services-section container" id="services-manage">
        <div class="section-heading">
            <p class="eyebrow">SERVICE CATALOG</p>
            <h2>Manage your<br><em>haircut menu.</em></h2>
        </div>

        <form method="POST" action="admin_dashboard.php#services-manage" class="inline-barber-form">
            <input type="hidden" name="form_type" value="add_service">
            <input type="text" name="service_name" placeholder="Service name (e.g., Buzz Cut)" required>
            <input type="text" name="service_desc" placeholder="Short description" required>
            <input type="number" step="0.01" name="service_price" placeholder="Price (₱)" required>
            <input type="text" name="duration_minutes" placeholder="Duration (e.g., 15–20 mins)" required>
            <button type="submit" class="btn btn-dark">+ Add Service</button>
        </form>

        <div class="service-list">
            <?php
            $editServiceId = isset($_GET['edit_service']) ? (int) $_GET['edit_service'] : 0;
            $sNum = 1;
            while ($srvItem = mysqli_fetch_assoc($allServices)):
                $currentNum = $sNum++;
            ?>
                <?php if ($editServiceId === (int) $srvItem['id']): ?>
                    <form method="POST" action="admin_dashboard.php#services-manage" class="inline-barber-form" style="padding: 18px 0; border-bottom: 1px solid rgba(28, 25, 23, 0.15);">
                        <input type="hidden" name="form_type" value="edit_service">
                        <input type="hidden" name="service_id" value="<?php echo $srvItem['id']; ?>">

                        <input type="text" name="service_name" value="<?php echo htmlspecialchars($srvItem['name']); ?>" placeholder="Service name" required>
                        <input type="text" name="service_desc" value="<?php echo htmlspecialchars($srvItem['description']); ?>" placeholder="Description" required>
                        <input type="number" step="0.01" name="service_price" value="<?php echo htmlspecialchars($srvItem['price']); ?>" placeholder="Price (₱)" required>
                        <input type="text" name="duration_minutes" value="<?php echo htmlspecialchars($srvItem['duration_minutes']); ?>" placeholder="Duration" required>

                        <button type="submit" class="btn btn-orange">Save</button>
                        <a href="admin_dashboard.php#services-manage" class="filter-btn">Cancel</a>
                    </form>
                <?php else: ?>
                    <article class="service-row">
                        <span class="service-number"><?php echo str_pad((string)$currentNum, 2, '0', STR_PAD_LEFT); ?></span>
                        <div class="service-info">
                            <h3>
                                <?php echo htmlspecialchars($srvItem['name']); ?>
                                <?php if ($currentNum <= 3): ?>
                                    <span class="badge badge-pending">Home Best Seller</span>
                                <?php endif; ?>
                            </h3>
                            <p><?php echo htmlspecialchars($srvItem['description']); ?> · <?php echo htmlspecialchars($srvItem['duration_minutes']); ?></p>
                        </div>
                        <div class="row-right">
                            <strong class="service-price">₱<?php echo number_format($srvItem['price'], 2); ?></strong>
                            <div class="action-group">
                                <a href="admin_dashboard.php?edit_service=<?php echo $srvItem['id']; ?>#services-manage"
                                   class="btn-small-complete">Edit</a>
                                <a href="admin_dashboard.php?action=delete_service&id=<?php echo $srvItem['id']; ?>#services-manage"
                                   class="btn-small-cancel"
                                   onclick="return confirm('Remove this service from the menu?');">Remove</a>
                            </div>
                        </div>
                    </article>
                <?php endif; ?>
            <?php endwhile; ?>
        </div>
    </section>

    <script src="script.js?v=10"></script>
</body>
</html>