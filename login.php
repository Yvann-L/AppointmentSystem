<?php
session_start();
include 'db.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    $sql = "SELECT * FROM users WHERE email = '$email' AND password = '$password'";
    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);

        // Save user info in session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];

        // Send user to the right dashboard based on role
        if ($user['role'] == 'admin') {
            header("Location: admin_dashboard.php");
        } else {
            header("Location: dashboard.php");
        }
        exit();
    } else {
        $message = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Corner Chair</title>
    <link rel="stylesheet" href="style.css?v=2.0">
</head>
<body>

    <header class="navbar">
        <div class="container nav-content">
            <a href="index.php" class="brand">Corner Chair</a>
            <nav class="nav-links">
                <a href="index.php">Home</a>
                <a href="register.php" class="btn btn-dark">Register</a>
            </nav>
        </div>
    </header>

    <section class="auth-section container">
        <div class="form-card">
            <p class="eyebrow">WELCOME BACK</p>
            <h2>Sign in to<br><em>your chair.</em></h2>

            <?php if (isset($_GET['registered'])): ?>
                <div class="alert alert-success">Account created! You can now log in.</div>
            <?php endif; ?>

            <?php if ($message != ""): ?>
                <div class="alert alert-error"><?php echo $message; ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="simple-form">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="Enter email" required>

                <label>Password</label>
                <input type="password" name="password" placeholder="Enter password" required>

                <button type="submit" class="btn btn-orange btn-full">Login ↗</button>
            </form>

            <p class="switch-link">Don't have an account? <a href="register.php">Register here</a></p>
        </div>
    </section>

</body>
</html>