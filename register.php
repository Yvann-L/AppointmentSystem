<?php
session_start();
include 'db.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name     = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email    = mysqli_real_escape_string($conn, trim($_POST['email']));
    $raw_pass = $_POST['password'];

    // Check if email already exists
    $check = mysqli_query($conn, "SELECT id FROM users WHERE email = '$email'");
    if (mysqli_num_rows($check) > 0) {
        $message = "That email is already registered.";
    } else {
        // Encrypt the password using bcrypt/Argon2
        $hashed_password = password_hash($raw_pass, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (name, email, password, role) VALUES ('$name', '$email', '$hashed_password', 'customer')";
        if (mysqli_query($conn, $sql)) {
            header("Location: login.php?registered=1");
            exit();
        } else {
            $message = "Error creating account. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — Corner Chair</title>
    <link rel="stylesheet" href="style.css?v=2.0">
    
</head>
<body>

    <header class="navbar">
        <div class="container nav-content">
            <a href="index.php" class="brand">Corner Chair</a>
            <nav class="nav-links">
                <a href="index.php">Home</a>
                <a href="login.php" class="btn btn-dark">Login</a>
            </nav>
        </div>
    </header>

    <section class="auth-section container">
        <div class="form-card">
            <p class="eyebrow">NEW CLIENT</p>
            <h2>Create an<br><em>account.</em></h2>

            <?php if ($message != ""): ?>
                <div class="alert alert-error"><?php echo $message; ?></div>
            <?php endif; ?>

            <form method="POST" action="register.php" class="simple-form">
                <label>Full Name</label>
                <input type="text" name="name" placeholder="Juan Dela Cruz" required>

                <label>Email Address</label>
                <input type="email" name="email" placeholder="juan@email.com" required>

                <label>Password</label>
                <input type="password" name="password" placeholder="Create a password" required>

                <button type="submit" class="btn btn-dark btn-full">Create Account ↗</button>
            </form>

            <p class="switch-link">Already have an account? <a href="login.php">Sign in here</a></p>
        </div>
    </section>

</body>
</html>