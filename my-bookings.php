<?php

session_start();

include "config/database.php";


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$action_message = "";
$action_type = "";

if (isset($_GET['submitted'])) {
    $action_message = "Your booking request was submitted and is waiting for review.";
    $action_type = "success";
} elseif (isset($_GET['updated'])) {
    if ($_GET['updated'] === "cancelled") {
        $action_message = "Your pending booking was cancelled.";
        $action_type = "success";
    } elseif ($_GET['updated'] === "cancellation_requested") {
        $action_message = "Your cancellation request was sent to the team for review.";
        $action_type = "success";
    } else {
        $action_message = "We could not update that booking. Please refresh and try again.";
        $action_type = "error";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    $booking_id = filter_var($_POST['booking_id'] ?? null, FILTER_VALIDATE_INT);
    $cancellation_reason = isset($_POST['cancellation_reason']) && is_string($_POST['cancellation_reason'])
        ? trim($_POST['cancellation_reason'])
        : "";
    $csrf_token = $_POST['csrf_token'] ?? "";

    if (!is_string($csrf_token) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        header("Location: my-bookings.php?updated=error");
        exit();
    }

    if ($booking_id === false || $booking_id < 1 || strlen($cancellation_reason) > 1000) {
        header("Location: my-bookings.php?updated=error");
        exit();
    }

    mysqli_begin_transaction($conn);
    $lock_stmt = mysqli_prepare($conn, "SELECT status FROM bookings WHERE id = ? AND user_id = ? FOR UPDATE");
    mysqli_stmt_bind_param($lock_stmt, "ii", $booking_id, $user_id);
    mysqli_stmt_execute($lock_stmt);
    $booking_result = mysqli_stmt_get_result($lock_stmt);
    $owned_booking = $booking_result ? mysqli_fetch_assoc($booking_result) : null;
    mysqli_stmt_close($lock_stmt);

    $new_status = null;
    if ($owned_booking && $owned_booking['status'] === "pending") {
        $new_status = "cancelled";
    } elseif ($owned_booking && $owned_booking['status'] === "confirmed") {
        $new_status = "cancellation_requested";
    }

    if ($new_status !== null) {
        $update_stmt = mysqli_prepare($conn, "UPDATE bookings SET status = ?, status_updated_at = CURRENT_TIMESTAMP WHERE id = ? AND user_id = ?");
        mysqli_stmt_bind_param($update_stmt, "sii", $new_status, $booking_id, $user_id);
        $updated = mysqli_stmt_execute($update_stmt);
        mysqli_stmt_close($update_stmt);

        if ($updated) {
            $history_note = $cancellation_reason !== "" ? $cancellation_reason : "Customer requested cancellation.";
            $history_stmt = mysqli_prepare(
                $conn,
                "INSERT INTO booking_status_history (booking_id, old_status, new_status, changed_by, changed_by_id, note)
                 VALUES (?, ?, ?, 'customer', ?, ?)"
            );
            mysqli_stmt_bind_param($history_stmt, "issis", $booking_id, $owned_booking['status'], $new_status, $user_id, $history_note);
            $history_saved = mysqli_stmt_execute($history_stmt);
            mysqli_stmt_close($history_stmt);

            if ($history_saved) {
                mysqli_commit($conn);
                header("Location: my-bookings.php?updated=" . urlencode($new_status));
                exit();
            }
        }
    }

    mysqli_rollback($conn);
    header("Location: my-bookings.php?updated=error");
    exit();
}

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
<link rel="stylesheet" href="css/my-bookings.css?v=20261215-workflow">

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

<?php if ($action_message !== "") { ?>
    <div class="booking-workflow-message <?php echo htmlspecialchars($action_type); ?>" role="status">
        <?php echo htmlspecialchars($action_message); ?>
    </div>
<?php } ?>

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
            <span class="booking-status status-<?php echo htmlspecialchars($booking['status']); ?>">
                <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $booking['status']))); ?>
            </span>
        </div>
        <dl class="booking-details">
            <div><dt>Travel date</dt><dd><?php echo date("d M Y", strtotime($booking['travel_date'])); ?></dd></div>
            <div><dt>Travellers</dt><dd><?php echo (int)$booking['persons']; ?> person<?php echo ((int)$booking['persons'] > 1 ? "s" : ""); ?></dd></div>
            <div><dt>Booked on</dt><dd><?php echo date("d M Y, h:i A", strtotime($booking['booking_date'])); ?></dd></div>
            <?php if (!empty($booking['status_updated_at'])) { ?>
                <div><dt>Status updated</dt><dd><?php echo date("d M Y, h:i A", strtotime($booking['status_updated_at'])); ?></dd></div>
            <?php } ?>
            <?php if ($booking['total_amount'] !== null) { ?>
                <div><dt>Quoted total</dt><dd>₹<?php echo number_format((float)$booking['total_amount'], 2); ?></dd></div>
            <?php } ?>
        </dl>
        <div class="booking-contact">
            <span><?php echo htmlspecialchars($booking['name']); ?></span>
            <span><?php echo htmlspecialchars($booking['email']); ?> · <?php echo htmlspecialchars($booking['phone']); ?></span>
        </div>
        <?php if (!empty($booking['message'])) { ?>
            <p class="booking-message-copy"><strong>Message:</strong> <?php echo htmlspecialchars($booking['message']); ?></p>
        <?php } ?>
        <?php if (!empty($booking['admin_note'])) { ?>
            <p class="booking-admin-note"><strong>Team update:</strong> <?php echo nl2br(htmlspecialchars($booking['admin_note'])); ?></p>
        <?php } ?>
        <?php if (in_array($booking['status'], array('pending', 'confirmed'), true)) { ?>
            <form method="POST" class="booking-cancel-form" onsubmit="return confirm('Submit this cancellation request?');">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="booking_id" value="<?php echo (int)$booking['id']; ?>">
                <label for="cancellation-reason-<?php echo (int)$booking['id']; ?>">
                    <?php echo $booking['status'] === 'pending' ? 'Cancellation reason (optional)' : 'Request cancellation (optional reason)'; ?>
                </label>
                <input id="cancellation-reason-<?php echo (int)$booking['id']; ?>" type="text" name="cancellation_reason" maxlength="1000" placeholder="Tell us why you need to cancel">
                <button type="submit" name="cancel_booking">
                    <?php echo $booking['status'] === 'pending' ? 'Cancel booking' : 'Request cancellation'; ?>
                </button>
            </form>
        <?php } elseif ($booking['status'] === 'cancellation_requested') { ?>
            <p class="booking-cancel-pending">Your cancellation request is awaiting review.</p>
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