<?php

session_start();

include "../config/database.php";

// Check admin login
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ================= CHECK BOOKING ID =================

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: bookings.php");
    exit();
}

$booking_id = intval($_GET['id']);


// ================= GET BOOKING =================

$sql = "SELECT * FROM bookings WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $booking_id
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$booking = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


// ================= CHECK BOOKING =================

if (!$booking) {
    header("Location: bookings.php");
    exit();
}


// ================= FORMAT BOOKING DATE =================

$booking_date = date(
    "d M Y, h:i A",
    strtotime($booking['booking_date'])
);

$history_stmt = mysqli_prepare(
    $conn,
    "SELECT old_status, new_status, changed_by, note, changed_at
     FROM booking_status_history WHERE booking_id = ? ORDER BY changed_at DESC, id DESC"
);
mysqli_stmt_bind_param($history_stmt, "i", $booking_id);
mysqli_stmt_execute($history_stmt);
$history_result = mysqli_stmt_get_result($history_stmt);

$workflow_message = "";
if (isset($_GET['updated'])) {
    if ($_GET['updated'] === 'success') {
        $workflow_message = "Booking status updated successfully.";
    } elseif ($_GET['updated'] === 'invalid') {
        $workflow_message = "That action is not available for the current booking status. Reopen the booking to review its latest status.";
    } else {
        $workflow_message = "The booking could not be updated. Please try again.";
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Booking Details - Tourism Management System</title>

    <link rel="stylesheet" href="../css/style.css?v=20261211-ui3">

    <link rel="stylesheet" href="../css/admin-bookings.css?v=20261215-workflow">

    <link rel="stylesheet" href="../css/admin-view-booking.css?v=20261215-workflow">

</head>

<body>


<!-- ================= NAVBAR ================= -->

<header>

    <nav class="admin-navbar">

        <div class="admin-logo">
            Tourism<span>MS</span>
        </div>

        <div class="admin-right">

            <a href="dashboard.php" class="dashboard-btn">
                Dashboard
            </a>

            <a href="bookings.php" class="users-btn">
                Bookings
            </a>

            <a href="logout.php" class="admin-logout">
                Logout
            </a>

        </div>

    </nav>

</header>



<!-- ================= BOOKING DETAILS ================= -->

<section class="bookings-section">

    <div class="bookings-container">

        <div class="page-title">

            <h1>Booking Details</h1>

            <p>
                Complete information about this tour booking.
            </p>

        </div>

        <?php if ($workflow_message !== "") { ?>
            <div class="booking-message <?php echo isset($_GET['updated']) && $_GET['updated'] === 'success' ? 'success' : 'error'; ?>" role="status">
                <?php echo htmlspecialchars($workflow_message); ?>
            </div>
        <?php } ?>

        <div class="booking-details-box">

            <div class="detail-row">
                <div class="detail-label">Current status</div>
                <div class="detail-value">
                    <span class="booking-status status-<?php echo htmlspecialchars($booking['status']); ?>">
                        <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $booking['status']))); ?>
                    </span>
                </div>
            </div>

            <div class="detail-row">

                <div class="detail-label">
                    Booking ID
                </div>

                <div class="detail-value">
                    <?php echo $booking['id']; ?>
                </div>

            </div>


            <div class="detail-row">

                <div class="detail-label">
                    Package Name
                </div>

                <div class="detail-value">

                    <?php
                    echo htmlspecialchars(
                        $booking['package_name']
                    );
                    ?>

                </div>

            </div>


            <div class="detail-row">

                <div class="detail-label">
                    Customer Name
                </div>

                <div class="detail-value">

                    <?php
                    echo htmlspecialchars(
                        $booking['name']
                    );
                    ?>

                </div>

            </div>


            <div class="detail-row">

                <div class="detail-label">
                    Email Address
                </div>

                <div class="detail-value">

                    <?php
                    echo htmlspecialchars(
                        $booking['email']
                    );
                    ?>

                </div>

            </div>


            <div class="detail-row">

                <div class="detail-label">
                    Phone Number
                </div>

                <div class="detail-value">

                    <?php
                    echo htmlspecialchars(
                        $booking['phone']
                    );
                    ?>

                </div>

            </div>


            <div class="detail-row">

                <div class="detail-label">
                    Travel Date
                </div>

                <div class="detail-value">

                    <?php
                    echo htmlspecialchars(
                        $booking['travel_date']
                    );
                    ?>

                </div>

            </div>


            <div class="detail-row">

                <div class="detail-label">
                    Number of Persons
                </div>

                <div class="detail-value">

                    <?php
                    echo htmlspecialchars(
                        $booking['persons']
                    );
                    ?>

                </div>

            </div>


            <div class="detail-row">

                <div class="detail-label">
                    Message
                </div>

                <div class="detail-value">

                    <?php

                    echo !empty($booking['message'])
                        ? htmlspecialchars(
                            $booking['message']
                        )
                        : "No message";

                    ?>

                </div>

            </div>


            <!-- ================= BOOKING DATE ================= -->

            <div class="detail-row">

                <div class="detail-label">
                    Booking Date
                </div>

                <div class="detail-value">

                    <?php
                    echo $booking_date;
                    ?>

                </div>

            </div>

            <?php if ($booking['total_amount'] !== null) { ?>
                <div class="detail-row">
                    <div class="detail-label">Quoted total</div>
                    <div class="detail-value">₹<?php echo number_format((float)$booking['total_amount'], 2); ?> (₹<?php echo number_format((float)$booking['price_per_person'], 2); ?> per traveller)</div>
                </div>
            <?php } ?>

            <?php if (!empty($booking['admin_note'])) { ?>
                <div class="detail-row">
                    <div class="detail-label">Latest team note</div>
                    <div class="detail-value"><?php echo nl2br(htmlspecialchars($booking['admin_note'])); ?></div>
                </div>
            <?php } ?>

            <!-- ================= BACK BUTTON ================= -->

            <div class="details-actions">

                <?php
                $available_actions = array();
                if ($booking['status'] === 'pending') {
                    $available_actions = array(
                        'confirm' => 'Confirm booking',
                        'reject' => 'Reject booking'
                    );
                } elseif ($booking['status'] === 'confirmed') {
                    $available_actions = array('complete' => 'Mark completed');
                } elseif ($booking['status'] === 'cancellation_requested') {
                    $available_actions = array(
                        'approve_cancellation' => 'Approve cancellation',
                        'deny_cancellation' => 'Decline cancellation'
                    );
                }
                ?>
                <?php if (count($available_actions) > 0) { ?>
                    <section class="booking-admin-actions" aria-label="Booking actions">
                        <h2>Review booking</h2>
                        <p>Changes are recorded in the booking history and shown to the customer.</p>
                        <?php foreach ($available_actions as $action_value => $action_label) { ?>
                            <form method="POST" action="update-booking.php" class="booking-status-form">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="booking_id" value="<?php echo (int)$booking['id']; ?>">
                                <input type="hidden" name="action" value="<?php echo htmlspecialchars($action_value); ?>">
                                <label for="admin-note-<?php echo htmlspecialchars($action_value); ?>">
                                    <?php echo in_array($action_value, array('reject', 'deny_cancellation'), true) ? 'Reason (required)' : 'Note to customer (optional)'; ?>
                                </label>
                                <textarea id="admin-note-<?php echo htmlspecialchars($action_value); ?>" name="admin_note" maxlength="2000" <?php echo in_array($action_value, array('reject', 'deny_cancellation'), true) ? 'required' : ''; ?> placeholder="Add a short update for the customer"></textarea>
                                <button type="submit" class="status-action status-action-<?php echo htmlspecialchars($action_value); ?>">
                                    <?php echo htmlspecialchars($action_label); ?>
                                </button>
                            </form>
                        <?php } ?>
                    </section>
                <?php } ?>

                <a
                    href="bookings.php"
                    class="back-bookings-btn"
                >
                    ← Back to Bookings
                </a>

            </div>


        </div>
    <section class="booking-history">
        <h2>Status history</h2>
        <?php if ($history_result && mysqli_num_rows($history_result) > 0) { ?>
            <ol>
                <?php while ($history = mysqli_fetch_assoc($history_result)) { ?>
                    <li>
                        <div>
                            <strong><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $history['new_status']))); ?></strong>
                            <span><?php echo htmlspecialchars(ucfirst($history['changed_by'])); ?> · <?php echo date("d M Y, h:i A", strtotime($history['changed_at'])); ?></span>
                        </div>
                        <?php if (!empty($history['note'])) { ?>
                            <p><?php echo nl2br(htmlspecialchars($history['note'])); ?></p>
                        <?php } ?>
                    </li>
                <?php } ?>
            </ol>
        <?php } else { ?>
            <p>No status changes have been recorded.</p>
        <?php } ?>
    </section>

    </div>

</section>



<!-- ================= FOOTER ================= -->

<footer>

    <p>
        © 2026 Tourism Management System. All Rights Reserved.
    </p>

</footer>


<script src="../js/script.js"></script>
</body>

</html>

<?php
mysqli_stmt_close($history_stmt);
?>