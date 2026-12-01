<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$customer_name = mysqli_real_escape_string($conn, $_SESSION['user_name']);

// Handle Cancel Button
if (isset($_GET['cancel_id'])) {
    $cancel_id = (int) $_GET['cancel_id'];
    mysqli_query($conn, "UPDATE appointments SET status = 'cancelled' WHERE id = $cancel_id AND customer_name = '$customer_name'");
    header("Location: dashboard.php?cancelled=1");
    exit();
}

// Fetch this customer's appointments (joined with barbers table)
$sql = "SELECT a.*, s.name AS service_name, s.price, b.name AS barber_name
        FROM appointments a
        JOIN services s ON a.service_id = s.id
        JOIN barbers b ON a.barber_id = b.id
        WHERE a.customer_name = '$customer_name'
        ORDER BY a.appointment_date DESC, a.appointment_time ASC";
$appointments = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard — Corner Chair</title>
    <link rel="stylesheet" href="style.css?v=4">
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
        </div>
    </header>

    <section class="services-section container">
        <div class="section-header-row">
        <div class="section-heading">
            <p class="eyebrow">CLIENT ACCOUNT</p>
            <h2>Welcome back,<br><em><?php echo $_SESSION['user_name']; ?>.</em></h2>
        </div>
            <a href="services.php" class="filter-btn">Browse All Services ↗</a>
        </div>

        <?php if (isset($_GET['booked'])): ?>
            <div class="alert alert-success">Your appointment has been booked!</div>
        <?php endif; ?>

        <?php if (isset($_GET['cancelled'])): ?>
            <div class="alert alert-error">Your appointment was cancelled.</div>
        <?php endif; ?>

        <div class="service-list">
            <?php if (mysqli_num_rows($appointments) == 0): ?>
                <p style="padding: 24px 0;">You have no appointments yet. Click <strong>+ Book New</strong> to grab a chair.</p>
            <?php else: ?>
                <?php $num = 1; while ($row = mysqli_fetch_assoc($appointments)): ?>
                    <article class="service-row">
                        <span class="service-number">0<?php echo $num++; ?></span>

                        <div class="service-info">
                            <h3>
                                <?php echo $row['service_name']; ?>
                                <span class="badge badge-<?php echo $row['status']; ?>">
                                    <?php echo ucfirst($row['status']); ?>
                                </span>
                            </h3>
                            <p>
                                Barber: <strong><?php echo $row['barber_name']; ?></strong> ·
                                <?php echo date('M d, Y', strtotime($row['appointment_date'])); ?> at
                                <?php echo date('g:i A', strtotime($row['appointment_time'])); ?>
                            </p>
                        </div>

                        <div class="row-right">
                            <strong class="service-price">₱<?php echo number_format($row['price'], 2); ?></strong>
                            <?php if ($row['status'] == 'pending'): ?>
                                <a href="dashboard.php?cancel_id=<?php echo $row['id']; ?>"
                                   class="btn-small-cancel"
                                   onclick="return confirm('Cancel this appointment?');">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </section>

</body>
</html>