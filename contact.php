<?php
session_start();

include "config/database.php";

$message = "";
$message_type = "";

if (isset($_POST['submit'])) {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $subject = trim($_POST['subject']);
    $message_text = trim($_POST['message']);

    if (empty($name) || empty($email) || empty($subject) || empty($message_text)) {

        $message = "Please fill all fields.";
        $message_type = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $message_type = "error";

    } else {

        $sql = "INSERT INTO contact_messages (name, email, subject, message)
                VALUES (?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "ssss",
            $name,
            $email,
            $subject,
            $message_text
        );

        if (mysqli_stmt_execute($stmt)) {

            $message = "Thank you! Your message has been submitted successfully.";
            $message_type = "success";

        } else {

            $message = "Something went wrong. Please try again.";
            $message_type = "error";
        }

        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Contact Us - Tourism Management System</title>

    <link rel="stylesheet" href="css/style.css?v=20261211-ui3">
    <link rel="stylesheet" href="css/contact.css?v=20261211-ui3">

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
            <li><a href="contact.php" class="active">Contact</a></li>

            <?php if (isset($_SESSION['user_id'])) { ?>

                <li>
                    <span class="welcome">
                        Welcome,
                        <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                    </span>
                </li>

                <li>
                    <a href="my-bookings.php" class="my-bookings-btn">
                        My Bookings
                    </a>
                </li>

                <li>
                    <a href="logout.php" class="logout-btn">
                        Logout
                    </a>
                </li>

            <?php } else { ?>

                <li>
                    <a href="login.php" class="login-btn">
                        Login
                    </a>
                </li>

                <li>
                    <a href="register.php" class="register-btn">
                        Register
                    </a>
                </li>

            <?php } ?>

        </ul>

    </nav>

</header>


<section class="contact-section">

    <div class="contact-container">

        <div class="contact-title">

            <h1>Contact Us</h1>

            <p>
                Have any questions or need help?
                Feel free to contact us.
            </p>

        </div>


        <?php if (!empty($message)) { ?>

            <div class="contact-alert <?php echo htmlspecialchars($message_type); ?>" role="status">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php } ?>


        <div class="contact-box">

            <div class="contact-info">

                <span class="contact-kicker">We’re here to help</span>
                <h2>Talk to our travel team</h2>
                <p>
                    Questions about a destination or an existing booking? Send us a message and include your booking number when relevant.
                </p>

                <div class="contact-info-item">
                    <span class="contact-info-mark">01</span>
                    <div><strong>Booking support</strong><span>Help with package and reservation questions</span></div>
                </div>
                <div class="contact-info-item">
                    <span class="contact-info-mark">02</span>
                    <div><strong>Share the details</strong><span>We’ll follow up using the email in your message</span></div>
                </div>

            </div>


            <div class="contact-form">

                <form method="POST" action="">

                    <label for="contact-name">Name</label>

                    <input
                        id="contact-name"
                        type="text"
                        name="name"
                        placeholder="Enter your name"
                        autocomplete="name"
                        required
                    >


                    <label for="contact-email">Email</label>

                    <input
                        id="contact-email"
                        type="email"
                        name="email"
                        placeholder="Enter your email"
                        autocomplete="email"
                        required
                    >


                    <label for="contact-subject">Subject</label>

                    <input
                        id="contact-subject"
                        type="text"
                        name="subject"
                        placeholder="Enter subject"
                        required
                    >


                    <label for="contact-message">Message</label>

                    <textarea
                        id="contact-message"
                        name="message"
                        rows="5"
                        placeholder="Enter your message"
                        required
                    ></textarea>


                    <button type="submit" name="submit">
                        Send Message
                    </button>

                </form>

            </div>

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