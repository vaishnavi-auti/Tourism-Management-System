<?php

session_start();
include "config/database.php";

$message = "";
$message_type = "error";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (isset($_SESSION['registration_success'])) {
    $message = $_SESSION['registration_success'];
    $message_type = "success";
    unset($_SESSION['registration_success']);
}

if (isset($_POST['register'])) {
    $name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : "";
    $email = isset($_POST['email']) && is_string($_POST['email']) ? strtolower(trim($_POST['email'])) : "";
    $phone = isset($_POST['phone']) && is_string($_POST['phone']) ? trim($_POST['phone']) : "";
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : "";
    $confirm_password = isset($_POST['confirm_password']) && is_string($_POST['confirm_password']) ? $_POST['confirm_password'] : "";
    $csrf_token = $_POST['csrf_token'] ?? "";

    if (!is_string($csrf_token) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        $message = "Your session expired. Refresh the page and submit the form again.";
    } elseif ($name === "" || strlen($name) > 100) {
        $message = "Please enter a name of 1 to 100 characters.";
    } elseif (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address of 100 characters or fewer.";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $message = "Please enter a valid 10-digit phone number.";
    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        $message = "Password must be between 8 and 72 characters.";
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
                mysqli_stmt_close($insert);
                $_SESSION['registration_success'] = "Registration successful! You can now log in.";
                header("Location: login.php");
                exit();
            } else {
                $message = "Registration failed!";
            }
            mysqli_stmt_close($insert);
        }
        mysqli_stmt_close($check);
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
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php } ?>


        <form method="POST">

            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <label for="register-name">Full Name</label>

            <input
                id="register-name"
                type="text"
                name="name"
                placeholder="Enter your name"
                maxlength="100"
                maxlength="100"
                required
            >


            <label for="register-email">Email</label>

            <input
                id="register-email"
                type="email"
                name="email"
                placeholder="Enter your email"
                maxlength="100"
                required
            >


            <label for="register-phone">Phone Number</label>

            <input
                id="register-phone"
                type="text"
                name="phone"
                placeholder="Enter phone number"
                maxlength="10"
                pattern="[0-9]{10}"
                inputmode="numeric"
                required
            >


            <label for="register-password">Password</label>
            <div class="password-field">
                <input
                    id="register-password"
                    type="password"
                    name="password"
                    placeholder="At least 8 characters"
                    minlength="8"
                    maxlength="72"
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
                    minlength="8"
                    maxlength="72"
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