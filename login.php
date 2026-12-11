<?php
session_start();
include "config/database.php";

$message = "";
$email = "";

if (isset($_POST['login'])) {
    $email = strtolower(trim($_POST['email']));
    $password = $_POST['password'];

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
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            header("Location: index.php");
            exit();
        }

        $message = "The password you entered is incorrect.";
    } else {
        $message = "No account was found with this email address.";
    }

    mysqli_stmt_close($stmt);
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
