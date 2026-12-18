<?php
session_start();
include "config/database.php";

$featured_packages = mysqli_query($conn, "SELECT * FROM packages ORDER BY id DESC LIMIT 3");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TourismMS - Plan Your Next Journey</title>
    <link rel="stylesheet" href="css/style.css?v=20261211-ui4">
    <link rel="stylesheet" href="css/index.css?v=20261215-hero">
</head>
<body>
<header>
    <nav class="navbar" aria-label="Primary navigation">
        <a class="logo" href="index.php">Tourism<span>MS</span></a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-menu" aria-label="Open navigation">
            <span></span><span></span><span></span>
        </button>
        <ul class="nav-links" id="primary-menu">
            <li><a class="active" href="index.php">Home</a></li>
            <li><a href="places.php">Places</a></li>
            <li><a href="packages.php">Packages</a></li>
            <li><a href="booking.php">Booking</a></li>
            <li><a href="about.php">About</a></li>
            <li><a href="contact.php">Contact</a></li>
            <?php if (isset($_SESSION['user_id'])) { ?>
                <li><span class="welcome">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span></li>
                <li><a href="my-bookings.php" class="my-bookings-btn">My Bookings</a></li>
                <li><a href="logout.php" class="logout-btn">Logout</a></li>
            <?php } else { ?>
                <li><a href="login.php" class="login-btn">Login</a></li>
                <li><a href="register.php" class="register-btn">Register</a></li>
            <?php } ?>
        </ul>
    </nav>
</header>

<main>
    <section class="hero">
        <div class="hero-inner">
            <div class="hero-content">
                <span class="eyebrow">Plan. Explore. Remember.</span>
                <h1>Your journey, thoughtfully planned.</h1>
                <p>Discover remarkable places across India and choose a tour package that fits your time, budget, and travel style.</p>
                <div class="hero-actions">
                    <a href="packages.php" class="btn">Explore Packages <span aria-hidden="true">→</span></a>
                    <a href="places.php" class="btn btn-secondary">Explore Places</a>
                </div>
                <div class="hero-trust" aria-label="Platform highlights">
                    <span><strong>Curated</strong> destinations</span>
                    <span><strong>Simple</strong> booking</span>
                    <span><strong>Clear</strong> pricing</span>
                </div>
            </div>
        </div>
    </section>

    <section class="destinations index-section">
        <div class="section-heading">
            <div>
                <span class="section-kicker">Where to next?</span>
                <h2>Popular destinations</h2>
            </div>
            <a href="places.php" class="text-link">View all destinations <span aria-hidden="true">→</span></a>
        </div>
        <p class="section-text">Choose a setting that matches the way you want to travel.</p>
        <div class="place-container">
            <article class="place-card">
                <div class="place-image">
                    <img src="images/goa.jpg" alt="Coastal scenery in Goa" loading="lazy" decoding="async">
                    <span aria-hidden="true">Coastal escape</span>
                </div>
                <div class="place-card-body">
                    <span class="place-region">West India</span>
                    <h3>Goa</h3>
                    <p>Sunlit beaches, heritage neighborhoods, and relaxed coastal dining.</p>
                    <a href="places.php">Explore destination <span aria-hidden="true">→</span></a>
                </div>
            </article>
            <article class="place-card">
                <div class="place-image">
                    <img src="images/kashmir.jpg" alt="Kashmir's mountain landscape" loading="lazy" decoding="async">
                    <span aria-hidden="true">Mountain retreat</span>
                </div>
                <div class="place-card-body">
                    <span class="place-region">North India</span>
                    <h3>Kashmir</h3>
                    <p>Alpine valleys, still lakes, and memorable mountain landscapes.</p>
                    <a href="places.php">Explore destination <span aria-hidden="true">→</span></a>
                </div>
            </article>
            <article class="place-card">
                <div class="place-image">
                    <img src="images/rajasthan.jpg" alt="Rajasthan's golden desert landscape" loading="lazy" decoding="async">
                    <span aria-hidden="true">Desert heritage</span>
                </div>
                <div class="place-card-body">
                    <span class="place-region">North West India</span>
                    <h3>Rajasthan</h3>
                    <p>Royal forts, desert scenery, and traditions shaped over centuries.</p>
                    <a href="places.php">Explore destination <span aria-hidden="true">→</span></a>
                </div>
            </article>
        </div>
    </section>

    <section class="packages-section index-section">
        <div class="section-heading">
            <div>
                <span class="section-kicker">Travel made simple</span>
                <h2>Featured tour packages</h2>
            </div>
            <a href="packages.php" class="text-link">Browse all packages <span aria-hidden="true">→</span></a>
        </div>
        <p class="section-text">Ready-to-plan itineraries with clear durations and transparent prices.</p>
        <div class="packages-container">
            <?php if ($featured_packages && mysqli_num_rows($featured_packages) > 0) {
                while ($package = mysqli_fetch_assoc($featured_packages)) { ?>
                <article class="package-card">
                    <div class="package-image">
                        <?php if (!empty($package['image'])) { ?>
                            <img src="images/<?php echo htmlspecialchars($package['image']); ?>" alt="<?php echo htmlspecialchars($package['package_name']); ?>" loading="lazy" decoding="async">
                        <?php } else { ?>
                            <img src="images/kerala.jpg" alt="A scenic Kerala backwater" loading="lazy" decoding="async">
                        <?php } ?>
                    </div>
                    <div class="package-content">
                        <h3><?php echo htmlspecialchars($package['package_name']); ?></h3>
                        <p class="package-location"><?php echo htmlspecialchars($package['destination']); ?></p>
                        <div class="package-info">
                            <span><?php echo htmlspecialchars($package['duration']); ?></span>
                            <strong><small>from</small> ₹<?php echo number_format((float)$package['price'], 0); ?></strong>
                        </div>
                        <a class="package-btn" href="booking.php?package=<?php echo urlencode($package['package_name']); ?>">View package <span aria-hidden="true">→</span></a>
                    </div>
                </article>
            <?php } } else { ?>
                <p class="section-text">New tour packages are being prepared.</p>
            <?php } ?>
        </div>
    </section>

    <section class="why-us index-section">
        <div class="section-heading">
            <div>
                <span class="section-kicker">Built around travellers</span>
                <h2>Plan with confidence</h2>
            </div>
        </div>
        <div class="features">
            <article class="feature"><span class="feature-number">01</span><h3>Easy booking</h3><p>Choose a package and submit your travel details in a clear, guided form.</p></article>
            <article class="feature"><span class="feature-number">02</span><h3>Useful package details</h3><p>Compare destinations, durations, prices, and descriptions before booking.</p></article>
            <article class="feature"><span class="feature-number">03</span><h3>Booking history</h3><p>Signed-in users can review their bookings and travel information at any time.</p></article>
        </div>
    </section>

    <section class="how-it-works index-section">
        <div class="section-heading">
            <div>
                <span class="section-kicker">Three simple steps</span>
                <h2>How it works</h2>
            </div>
        </div>
        <div class="steps">
            <article><span>1</span><h3>Explore</h3><p>Browse destinations and available packages.</p></article>
            <article><span>2</span><h3>Choose</h3><p>Select the package that suits your journey.</p></article>
            <article><span>3</span><h3>Book</h3><p>Submit your travel details and manage the booking.</p></article>
        </div>
    </section>

    <section class="home-cta">
        <div>
            <span class="section-kicker">Start planning</span>
            <h2>Ready for your next journey?</h2>
            <p>Find a destination, compare the details, and reserve your preferred package.</p>
        </div>
        <a href="packages.php" class="btn">Explore Packages <span aria-hidden="true">→</span></a>
    </section>
</main>

<footer class="site-footer">
    <div class="footer-grid">
        <div><a class="footer-logo" href="index.php">Tourism<span>MS</span></a><p>Thoughtful journeys begin with clear choices.</p></div>
        <div><h3>Explore</h3><a href="places.php">Destinations</a><a href="packages.php">Tour Packages</a><a href="booking.php">Booking</a></div>
        <div><h3>Company</h3><a href="about.php">About</a><a href="contact.php">Contact</a></div>
    </div>
    <div class="footer-bottom"><p>© 2026 TourismMS. All rights reserved.</p></div>
</footer>
<script src="js/script.js"></script>
</body>
</html>
