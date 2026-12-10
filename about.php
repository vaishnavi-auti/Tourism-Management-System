<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>About Us - TourismMS</title>

    <!-- Main CSS -->
    <link rel="stylesheet" href="css/style.css">

    <!-- About Page CSS -->
    <link rel="stylesheet" href="css/about.css">

</head>

<body>

<!-- =========================================
     NAVBAR
========================================= -->

<nav class="navbar">

    <div class="logo">
        Tourism<span>MS</span>
    </div>

    <ul class="nav-links">

        <li>
            <a href="index.php">Home</a>
        </li>

        <li>
            <a href="about.php">About</a>
        </li>

        <li>
            <a href="places.php">Places</a>
        </li>

        <li>
            <a href="packages.php">Packages</a>
        </li>

        <li>
            <a href="booking.php">Booking</a>
        </li>

        <li>
            <a href="contact.php">Contact</a>
        </li>

        <?php if (isset($_SESSION['user_id'])) { ?>

            <li>
                <span class="welcome">
                    Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>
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


<!-- =========================================
     ABOUT SECTION
========================================= -->

<section class="about-section">

    <div class="about-container">


        <!-- PAGE TITLE -->

        <div class="about-title">

            <h1>About TourismMS</h1>

            <p>
                Your trusted platform for discovering and planning memorable journeys.
            </p>

        </div>


        <!-- ABOUT CONTENT -->

        <div class="about-content">

            <h2>About Our Tourism Management System</h2>

            <p>
                Tourism Management System is a web-based platform designed
                to make travel planning simple, convenient and organized.
                It helps users explore tourist destinations, view available
                tour packages and make bookings easily.
            </p>

            <p>
                Our system provides useful information about different
                destinations and tour packages. Users can register,
                login, select a package and submit their booking details
                through an easy-to-use interface.
            </p>

            <p>
                The system also provides an administrative section where
                administrators can manage users, bookings, tour packages
                and contact messages efficiently.
            </p>

        </div>


        <!-- FEATURES -->

        <div class="about-features">


            <div class="about-feature">

                <h3>Easy Travel Planning</h3>

                <p>
                    Explore destinations and tour packages in one place
                    and plan your trip easily.
                </p>

            </div>


            <div class="about-feature">

                <h3>Simple Booking</h3>

                <p>
                    Users can select a package and submit their travel
                    booking details through a simple form.
                </p>

            </div>


            <div class="about-feature">

                <h3>Efficient Management</h3>

                <p>
                    Administrators can manage users, bookings, packages
                    and customer messages efficiently.
                </p>

            </div>


        </div>

    </div>

</section>


<!-- =========================================
     FOOTER
========================================= -->

<footer>

    <p>
        &copy; 2026 TourismMS. All Rights Reserved.
    </p>

</footer>


</body>

</html>