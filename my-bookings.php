<?php

session_start();

include "config/database.php";


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];


$sql = "SELECT b.*,
               (SELECT p.image FROM packages p
                WHERE p.package_name = b.package_name
                ORDER BY p.id DESC LIMIT 1) AS image
        FROM bookings b
        WHERE b.user_id = ?
        ORDER BY b.id DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Bookings - Tourism Management System</title>

<link rel="stylesheet" href="css/style.css?v=20261211-ui4">
<link rel="stylesheet" href="css/my-bookings.css?v=20261211-ui4">

</head>

<body>

<header>

<nav class="navbar">

<div class="logo">
Tourism<span>MS</span>
</div>

<div class="nav-links">

<a href="index.php">Home</a>
<a href="places.php">Places</a>
<a href="packages.php">Packages</a>
<a href="about.php">About</a>

<a href="my-bookings.php" class="active">
My Bookings
</a>

<a href="logout.php" class="logout-btn">
Logout
</a>

</div>

</nav>

</header>


<section class="bookings-section">

<div class="bookings-container">

<div class="page-title">

<h1>My Bookings</h1>

<p>View all your tour bookings.</p>

</div>


<?php

if (mysqli_num_rows($result) > 0) {
    echo '<div class="booking-card-grid">';
    while ($booking = mysqli_fetch_assoc($result)) {

?>
<article class="booking-card">
    <div class="booking-card-image">
        <?php $booking_image = !empty($booking['image']) ? "images/" . $booking['image'] : "images/tourism.jpg"; ?>
        <img src="<?php echo htmlspecialchars($booking_image); ?>" alt="<?php echo htmlspecialchars($booking['package_name']); ?>">
    </div>
    <div class="booking-card-body">
        <div class="booking-card-heading">
            <div>
                <span>Booking #<?php echo (int)$booking['id']; ?></span>
                <h2><?php echo htmlspecialchars($booking['package_name']); ?></h2>
            </div>
        </div>
        <dl class="booking-details">
            <div><dt>Travel date</dt><dd><?php echo date("d M Y", strtotime($booking['travel_date'])); ?></dd></div>
            <div><dt>Travellers</dt><dd><?php echo (int)$booking['persons']; ?> person<?php echo ((int)$booking['persons'] > 1 ? "s" : ""); ?></dd></div>
            <div><dt>Booked on</dt><dd><?php echo date("d M Y, h:i A", strtotime($booking['booking_date'])); ?></dd></div>
        </dl>
        <div class="booking-contact">
            <span><?php echo htmlspecialchars($booking['name']); ?></span>
            <span><?php echo htmlspecialchars($booking['email']); ?> · <?php echo htmlspecialchars($booking['phone']); ?></span>
        </div>
        <?php if (!empty($booking['message'])) { ?>
            <p class="booking-message-copy"><strong>Message:</strong> <?php echo htmlspecialchars($booking['message']); ?></p>
        <?php } ?>
    </div>
</article>
<?php
    }
    echo '</div>';
} else {
?>
<div class="bookings-empty">
    <div class="empty-image"></div>
    <h2>No trips planned yet</h2>
    <p>Explore our tour packages and reserve your next journey.</p>
    <a href="packages.php" class="btn">Explore Packages</a>
</div>
<?php } ?>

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