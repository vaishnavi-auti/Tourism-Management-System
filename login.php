<?php
session_start();
include "config/database.php";

$message = "";
$email = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (isset($_SESSION['registration_success'])) {
    $message = $_SESSION['registration_success'];
    unset($_SESSION['registration_success']);
}

if (isset($_GET['booking_required'])) {
    $message = "Please sign in before booking a tour package.";
}

if (isset($_POST['login'])) {
    $email = isset($_POST['email']) && is_string($_POST['email']) ? strtolower(trim($_POST['email'])) : "";
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : "";
    $csrf_token = $_POST['csrf_token'] ?? "";

    if (!is_string($csrf_token) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        $message = "Your session expired. Refresh the page and try again.";
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id, name, email, password FROM users WHERE email = ? LIMIT 1"
        );
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if ($result && mysqli_num_rows($result) === 1) {
            $user = mysqli_fetch_assoc($result);

            if (password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_email']);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                if (isset($_SESSION['booking_package_after_login']) && is_string($_SESSION['booking_package_after_login'])) {
                    $booking_package = $_SESSION['booking_package_after_login'];
                    unset($_SESSION['booking_package_after_login']);
                    header("Location: booking.php?package=" . rawurlencode($booking_package));
                    exit();
                }
                header("Location: index.php");
                exit();
            }
        }

        $message = "Invalid email address or password.";
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - TourismMS</title>
    <link rel="stylesheet" href="css/style.css?v=20261211-ui3">
    <link rel="stylesheet" href="css/login.css?v=20261211-ui3">
</head>
<body class="auth-page">
<main class="login-layout">
    <section class="login-visual" aria-label="Explore destinations">
        <a class="visual-brand" href="index.php">Tourism<span>MS</span></a>
        <div class="visual-copy">
            <span>DISCOVER · EXPLORE · EXPERIENCE</span>
            <h1>Your next journey starts here.</h1>
            <p>Save your plans, review every booking, and travel with confidence.</p>
        </div>
        <div class="visual-feature">
            <strong>Travel, made simple</strong>
            <span>Curated destinations and clear booking details</span>
        </div>
    </section>

    <section class="login-panel">
        <div class="login-card">
            <div class="login-mobile-brand">
                <a href="index.php">Tourism<span>MS</span></a>
            </div>
            <div class="login-heading">
                <span class="login-kicker">Member access</span>
                <h2>Welcome back</h2>
                <p>Sign in to continue planning your journey.</p>
            </div>

            <?php if ($message !== "") { ?>
                <div class="auth-message" role="alert">
                    <span aria-hidden="true">!</span>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php } ?>

            <form method="POST" class="login-form">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <div class="form-field">
                    <label for="email">Email address</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="<?php echo htmlspecialchars($email); ?>"
                        placeholder="you@example.com"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="form-field">
                    <label for="password">Password</label>
                    <div class="password-field">
                        <input
                            id="password"
                            type="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >
                        <button type="button" class="password-toggle" aria-label="Show password" aria-controls="password">
                            Show
                        </button>
                    </div>
                </div>

                <button type="submit" name="login" class="login-submit">
                    Sign in
                </button>
            </form>

            <p class="auth-switch">
                New to TourismMS?
                <a href="register.php">Create an account</a>
            </p>
        </div>
    </section>
</main>
<script src="js/script.js"></script>
</body>
</html>
