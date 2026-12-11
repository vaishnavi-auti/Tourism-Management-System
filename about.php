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
    <link rel="stylesheet" href="css/style.css?v=20261211-ui3">

    <!-- About Page CSS -->
    <link rel="stylesheet" href="css/about.css?v=20261211-ui3">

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

            <span class="about-kicker">ABOUT TOURISMMS</span>
            <h1>Travel begins with a dream.</h1>

            <p>
                We make it easier to turn the places you want to see into a journey you can plan.
            </p>

        </div>


        <!-- ABOUT CONTENT -->

        <div class="about-story">
            <div class="about-image">
                <img src="images/kerala.jpg" alt="A quiet Kerala backwater surrounded by green landscape">
                <span>Make space for the journey.</span>
            </div>
            <div class="about-content">

            <span class="about-kicker">OUR PURPOSE</span>
            <h2>Good travel planning should feel simple.</h2>

            <p>
                TourismMS brings destinations and tour packages together so travellers can explore their options in one place.
            </p>

            <p>
                Compare the information that matters, choose a package that suits your plans, and keep your booking details accessible in your account.
            </p>

            <a href="packages.php" class="btn">Explore tour packages</a>
            </div>
        </div>


        <!-- FEATURES -->

        <div class="about-features">


            <div class="about-feature">

                <span class="about-feature-number">01</span>
                <h3>Explore with clarity</h3>

                <p>
                    Explore destinations and tour packages in one place
                    and plan your trip easily.
                </p>

            </div>


            <div class="about-feature">

                <span class="about-feature-number">02</span>
                <h3>Plan in one place</h3>

                <p>
                    Users can select a package and submit their travel
                    booking details through a simple form.
                </p>

            </div>


            <div class="about-feature">

                <span class="about-feature-number">03</span>
                <h3>Keep plans close</h3>

                <p>
                    Sign in to revisit the travel details and bookings you have submitted.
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


<script src="js/script.js"></script>
</body>

</html>