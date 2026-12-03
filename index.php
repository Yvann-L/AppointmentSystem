<?php
session_start();
include 'db.php';

$sql = "SELECT * FROM services ORDER BY id ASC LIMIT 3";
$result = mysqli_query($conn,$sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Corner Chair — Your Neighborhood Barbershop</title>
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
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="dashboard.php">Dashboard</a>
                    <a href="logout.php" class="btn btn-dark">Logout</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="register.php" class="btn btn-dark">Book Now</a>
                <?php endif; ?>
            </nav>

            <button class="menu-toggle" id="menuToggle">☰</button>
        </div>
    </header>

    <section class="hero container" id="home">
        <div class="hero-copy">
            <p class="eyebrow">YOUR NEIGHBORHOOD BARBERSHOP</p>
            <h1>A good cut.<br><em>A better day.</em></h1>
            <p class="hero-description">
                Good people, sharp work, and a chair waiting for you. Find your time and come on in.
            </p>
            <a class="btn btn-dark" href="<?php echo isset($_SESSION['user_id']) ? 'book.php' : 'register.php'; ?>">
                Book an appointment ↗
            </a>
            <p class="walk-ins">
                <span class="status-dot"></span> Choose a service, barber, and open time
            </p>
        </div>

        <!-- Visual Barber Chair Card -->
        <div class="hero-art">
            <div class="sun-disc"></div>
            <div class="barber-chair">
                <div class="chair-back"></div>
                <div class="chair-seat"></div>
                <div class="chair-post"></div>
                <div class="chair-base"></div>
            </div>
            <div class="art-caption">
                TAKE A SEAT
                <span>CORNER CHAIR</span>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="services-section container" id="services">
        <div class="section-header-row">
            <div class="section-heading">
                <p class="eyebrow">THE GOOD STUFF · BEST SELLERS</p>
                <h2>Make time for<br><em>yourself.</em></h2>
            </div>
            <a href="services.php" class="btn btn-dark">See All Services ↗</a>
        </div>

        <div class="service-list">
            <?php
            $number = 1;
            while ($row = mysqli_fetch_assoc($result)):
            ?>
                <article class="service-row">
                    <span class="service-number">0<?php echo $number; ?></span>
                    <div class="service-info">
                        <h3><?php echo htmlspecialchars($row['name']); ?></h3>
                        <p><?php echo htmlspecialchars($row['description']); ?> · <?php echo htmlspecialchars($row['duration_minutes']); ?></p>
                    </div>
                    <strong class="service-price">
                        ₱<?php echo number_format($row['price'], 2); ?>
                    </strong>
                </article>
            <?php
                $number++;
            endwhile;
            ?>
        </div>
    </section>

    <!-- Bottom Booking Callout -->
    <section class="booking-banner container" id="about">
        <div class="booking-intro">
            <p class="eyebrow">YOUR CHAIR IS WAITING</p>
            <h2>Let's get you<br><em>in the book.</em></h2>
            <p>Choose an open time that works for you.</p>
            <div class="shop-hours">
                <span>BARBER HOURS</span>
                <span>Mon – Sun · 9:00 AM – 7:00 PM</span>
            </div>
        </div>

        <div class="booking-cta">
            <p>Ready to book your next cut?</p>
            <a class="btn btn-orange" href="<?php echo isset($_SESSION['user_id']) ? 'book.php' : 'register.php'; ?>">
                Find an appointment ↗
            </a>
            <p class="form-note">Your appointment details stay in your account.</p>
        </div>
    </section>

    <script src="script.js?v=10"></script>
</body>
</html>