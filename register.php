<?php

include "config/database.php";

$message = "";
$message_type = "error";

if (isset($_POST['register'])) {
    $name = trim($_POST['name']);
    $email = strtolower(trim($_POST['email']));
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $message = "Please enter a valid 10-digit phone number.";
    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters.";
    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match!";
    } else {
        $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($check, "s", $email);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);
        if (mysqli_stmt_num_rows($check) > 0) {
            $message = "Email already registered!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert = mysqli_prepare($conn, "INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($insert, "ssss", $name, $email, $phone, $hashed_password);
            if (mysqli_stmt_execute($insert)) {
                $message = "Registration successful! You can now log in.";
                $message_type = "success";
            } else {
                $message = "Registration failed!";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register - Tourism Management System</title>

    <link rel="stylesheet" href="css/style.css?v=20261211-ui3">
    <link rel="stylesheet" href="css/register.css?v=20261211-ui3">

</head>

<body>

<header>

    <nav class="navbar">

        <div class="logo">
            Tourism<span>MS</span>
        </div>

        <ul class="nav-links">

            <li><a href="index.php">Home</a></li>
            <li><a href="about.php">About</a></li>
            <li><a href="places.php">Places</a></li>
            <li><a href="packages.php">Packages</a></li>
            <li><a href="booking.php">Booking</a></li>
            <li><a href="contact.php">Contact</a></li>
            <li><a href="login.php" class="login-btn">Login</a></li>

        </ul>

    </nav>

</header>


<section class="register-section">
    <div class="auth-shell">
        <div class="auth-visual register-visual">
            <span>PLAN • DISCOVER • TRAVEL</span>
            <h2>Your next memorable journey starts here.</h2>
        </div>
        <div class="register-box">
            <a class="auth-logo" href="index.php">Tourism<span>MS</span></a>
            <h1>Create account</h1>
            <p>Join TourismMS and keep every journey organized.</p>

        <?php if ($message != "") { ?>

            <div class="register-alert <?php echo htmlspecialchars($message_type); ?>" role="status">
                <?php echo $message; ?>
            </div>

        <?php } ?>


        <form method="POST">

            <label for="register-name">Full Name</label>

            <input
                id="register-name"
                type="text"
                name="name"
                placeholder="Enter your name"
                required
            >


            <label for="register-email">Email</label>

            <input
                id="register-email"
                type="email"
                name="email"
                placeholder="Enter your email"
                required
            >


            <label for="register-phone">Phone Number</label>

            <input
                id="register-phone"
                type="text"
                name="phone"
                placeholder="Enter phone number"
                required
            >


            <label for="register-password">Password</label>
            <div class="password-field">
                <input
                    id="register-password"
                    type="password"
                    name="password"
                    placeholder="At least 8 characters"
                    autocomplete="new-password"
                    required
                >
                <button type="button" class="password-toggle" aria-label="Show password" aria-controls="register-password">Show</button>
            </div>


            <label for="confirm-password">Confirm Password</label>
            <div class="password-field">
                <input
                    id="confirm-password"
                    type="password"
                    name="confirm_password"
                    placeholder="Re-enter your password"
                    autocomplete="new-password"
                    required
                >
                <button type="button" class="password-toggle" aria-label="Show password" aria-controls="confirm-password">Show</button>
            </div>


            <button type="submit" name="register">
                Register
            </button>

        </form>


        <p class="login-text">
            Already have an account?
            <a href="login.php">Login</a>
        </p>

        </div>
    </div>
</section>


<footer>

    <p>
        © 2026 Tourism Management System. All Rights Reserved.
    </p>

</footer>

<script src="js/script.js"></script>
</body>

</html>