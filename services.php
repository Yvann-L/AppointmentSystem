<?php
session_start();
include 'db.php';

$searchQuery = isset($_GET['q']) ? trim($_GET['q']) : '';
$whereClause = "";

if ($searchQuery != '') {
    $safeSearch = mysqli_real_escape_string($conn, $searchQuery);
    $whereClause = "WHERE name LIKE '%$safeSearch%'";
}

$sql = "SELECT * FROM services $whereClause ORDER BY id ASC";
$result = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Services — Corner Chair</title>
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
                    <a href="book.php" class="btn btn-orange">Book Now</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="register.php" class="btn btn-dark">Book Now</a>
                <?php endif; ?>
            </nav>
            <button class="menu-toggle" id="menuToggle">☰</button>
        </div>
    </header>

    <section class="services-section container">
        <div class="section-header-row">
            <div class="section-heading">
                <p class="eyebrow">FULL MENU</p>
                <h2>All cuts &amp;<br><em>grooming services.</em></h2>
            </div>
            <a href="<?php echo isset($_SESSION['user_id']) ? 'book.php' : 'register.php'; ?>" class="btn btn-orange">
                Book an appointment ↗
            </a>
        </div>

        <!-- Haircut Search Bar -->
        <form method="GET" action="services.php" class="admin-search-bar" style="margin-top: 20px;">
            <input type="text" name="q" placeholder="Search haircut name"
                   value="<?php echo htmlspecialchars($searchQuery); ?>">
            <button type="submit" class="btn btn-dark">Search</button>
            <?php if ($searchQuery != ''): ?>
                <a href="services.php" class="filter-btn">Reset</a>
            <?php endif; ?>
        </form>

        <div class="service-list">
            <?php if (mysqli_num_rows($result) == 0): ?>
                <p style="padding: 24px 0;">No haircuts found matching "<strong><?php echo htmlspecialchars($searchQuery); ?></strong>".</p>
            <?php else: ?>
                <?php $number = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                    <article class="service-row">
                        <span class="service-number"><?php echo str_pad((string)$number++, 2, '0', STR_PAD_LEFT); ?></span>
                        <div class="service-info">
                            <h3><?php echo htmlspecialchars($row['name']); ?></h3>
                            <p><?php echo htmlspecialchars($row['description']); ?> · <?php echo htmlspecialchars($row['duration_minutes']); ?></p>
                        </div>
                        <div class="row-right">
                            <strong class="service-price">₱<?php echo number_format($row['price'], 2); ?></strong>
                            <a href="<?php echo isset($_SESSION['user_id']) ? 'book.php' : 'login.php'; ?>" class="filter-btn">
                                Book ↗
                            </a>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </section>

    <script src="script.js?v=10"></script>
</body>
</html>