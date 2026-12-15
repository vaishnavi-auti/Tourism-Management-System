<?php

session_start();

include "../config/database.php";

// ================= ADMIN LOGIN CHECK =================

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}


// ================= SEARCH =================

$search = "";
$allowed_statuses = array('needs_review', 'pending', 'confirmed', 'rejected', 'cancellation_requested', 'cancelled', 'completed');
$status_filter = isset($_GET['status']) && in_array($_GET['status'], $allowed_statuses, true) ? $_GET['status'] : "";

if (isset($_GET['search'])) {
    $search = is_string($_GET['search']) ? trim($_GET['search']) : "";
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ================= GET BOOKINGS =================

$conditions = array();
$search_value = "%" . $search . "%";
if ($search !== "") {
    $conditions[] = "(package_name LIKE ? OR name LIKE ? OR email LIKE ? OR phone LIKE ?)";
}
if ($status_filter !== "") {
    $conditions[] = $status_filter === 'needs_review'
        ? "status IN ('pending', 'cancellation_requested')"
        : "status = ?";
}
$where_clause = count($conditions) > 0 ? " WHERE " . implode(" AND ", $conditions) : "";

$sql = "SELECT * FROM bookings" . $where_clause . " ORDER BY booking_date DESC, id DESC";
$stmt = mysqli_prepare($conn, $sql);
$bind_status = $status_filter !== "" && $status_filter !== 'needs_review';

if ($stmt) {
    if ($search !== "" && $bind_status) {
        mysqli_stmt_bind_param($stmt, "sssss", $search_value, $search_value, $search_value, $search_value, $status_filter);
    } elseif ($search !== "") {
        mysqli_stmt_bind_param($stmt, "ssss", $search_value, $search_value, $search_value, $search_value);
    } elseif ($bind_status) {
        mysqli_stmt_bind_param($stmt, "s", $status_filter);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = false;
}

$status_counts_result = mysqli_query($conn, "SELECT status, COUNT(*) AS total FROM bookings GROUP BY status");
$status_counts = array();
if ($status_counts_result) {
    while ($status_count = mysqli_fetch_assoc($status_counts_result)) {
        $status_counts[$status_count['status']] = (int)$status_count['total'];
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

    <title>Manage Bookings - TourismMS</title>

    <link
        rel="stylesheet"
        href="../css/style.css?v=20261211-ui3"
    >

    <link
        rel="stylesheet"
        href="../css/admin-bookings.css?v=20261215-workflow"
    >

</head>


<body>


<!-- ================= NAVBAR ================= -->

<header>

    <nav class="admin-navbar">

        <div class="admin-logo">
            Tourism<span>MS</span>
        </div>


        <div class="admin-right">

            <a
                href="dashboard.php"
                class="dashboard-btn"
            >
                Dashboard
            </a>


            <a
                href="users.php"
                class="users-btn"
            >
                Users
            </a>


            <a
                href="logout.php"
                class="admin-logout"
            >
                Logout
            </a>

        </div>

    </nav>

</header>



<!-- ================= BOOKINGS SECTION ================= -->

<section class="bookings-section">

    <div class="bookings-container">


        <!-- ================= PAGE TITLE ================= -->

        <div class="page-title">

            <h1>
                Manage Bookings
            </h1>

            <p>
                View and manage all tour bookings made by users.
            </p>

        </div>



        <!-- ================= MESSAGE ================= -->

        <?php if (isset($_GET['deleted'])) { ?>

            <?php if ($_GET['deleted'] == "success") { ?>

                <div class="booking-message success">
                    Booking deleted successfully.
                </div>

            <?php } elseif ($_GET['deleted'] == "error") { ?>

                <div class="booking-message error">
                    Failed to delete booking.
                </div>

            <?php } ?>

        <?php } ?>

        <?php if (isset($_GET['updated'])) { ?>
                <div class="booking-message <?php echo $_GET['updated'] === 'success' ? 'success' : 'error'; ?>" role="status">
                    <?php echo $_GET['updated'] === 'success' ? 'Booking status updated.' : 'Booking status could not be updated.'; ?>
            </div>
        <?php } ?>

        <!-- ================= SEARCH ================= -->

        <div class="booking-search">

            <form method="GET">

                <input
                    type="text"
                    name="search"
                    placeholder="Search by name, email, phone or package..."
                    value="<?php echo htmlspecialchars($search); ?>"
                >

                <select name="status" aria-label="Filter by booking status">
                    <option value="">All statuses</option>
                    <?php foreach ($allowed_statuses as $status_option) { ?>
                        <option value="<?php echo htmlspecialchars($status_option); ?>" <?php echo $status_filter === $status_option ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($status_option === 'needs_review' ? 'Needs review' : ucwords(str_replace('_', ' ', $status_option))); ?>
                            (<?php echo $status_option === 'needs_review' ? (($status_counts['pending'] ?? 0) + ($status_counts['cancellation_requested'] ?? 0)) : ($status_counts[$status_option] ?? 0); ?>)
                        </option>
                    <?php } ?>
                </select>

                <button type="submit">
                    Search
                </button>


                <?php if ($search !== "" || $status_filter !== "") { ?>

                    <a href="bookings.php" class="clear-search">
                        Clear
                    </a>

                <?php } ?>

            </form>

        </div>



        <!-- ================= BOOKINGS TABLE ================= -->

        <div class="table-box">

            <table>

                <thead>

                    <tr>

                        <th>
                            ID
                        </th>

                        <th>
                            Package
                        </th>

                        <th>
                            Customer
                        </th>

                        <th>
                            Email
                        </th>

                        <th>
                            Phone
                        </th>

                        <th>
                            Travel Date
                        </th>

                        <th>Status</th>

                        <th>
                            Persons
                        </th>

                        <th>Total</th>

                        <th>
                            Message
                        </th>

                        <th>
                            Booking Date
                        </th>

                        <th>
                            Action
                        </th>

                    </tr>

                </thead>


                <tbody>

                    <?php

                    if (
                        $result &&
                        mysqli_num_rows($result) > 0
                    ) {

                        while (
                            $booking = mysqli_fetch_assoc($result)
                        ) {

                    ?>

                    <tr>


                        <!-- ID -->

                        <td>

                            <?php
                            echo $booking['id'];
                            ?>

                        </td>



                        <!-- PACKAGE -->

                        <td>

                            <?php
                            echo htmlspecialchars(
                                $booking['package_name']
                            );
                            ?>

                        </td>



                        <!-- CUSTOMER -->

                        <td>

                            <?php
                            echo htmlspecialchars(
                                $booking['name']
                            );
                            ?>

                        </td>



                        <!-- EMAIL -->

                        <td>

                            <?php
                            echo htmlspecialchars(
                                $booking['email']
                            );
                            ?>

                        </td>



                        <!-- PHONE -->

                        <td>

                            <?php
                            echo htmlspecialchars(
                                $booking['phone']
                            );
                            ?>

                        </td>



                        <!-- TRAVEL DATE -->

                        <td>

                            <?php
                            echo htmlspecialchars(
                                $booking['travel_date']
                            );
                            ?>

                        </td>

                        <td>
                            <span class="booking-status status-<?php echo htmlspecialchars($booking['status']); ?>">
                                <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $booking['status']))); ?>
                            </span>
                        </td>


                        <!-- PERSONS -->

                        <td>

                            <?php
                            echo htmlspecialchars(
                                $booking['persons']
                            );
                            ?>

                        </td>

                        <td>
                            <?php echo $booking['total_amount'] === null ? '—' : '₹' . number_format((float)$booking['total_amount'], 2); ?>
                        </td>



                        <!-- MESSAGE -->

                        <td>

                            <?php

                            if (
                                !empty(
                                    $booking['message']
                                )
                            ) {

                                echo htmlspecialchars(
                                    $booking['message']
                                );

                            } else {

                                echo "No message";

                            }

                            ?>

                        </td>



                        <!-- BOOKING DATE -->

                        <td>

                            <?php
                            echo htmlspecialchars(
                                $booking['booking_date']
                            );
                            ?>

                        </td>



                        <!-- ACTION -->

                        <td>

                            <a
                                href="view-booking.php?id=<?php echo $booking['id']; ?>"
                                class="view-btn"
                            >
                                View
                            </a>


                            <form method="POST" action="delete-booking.php" class="inline-action-form" onsubmit="return confirm('Permanently delete this booking and its status history?');">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="id" value="<?php echo (int)$booking['id']; ?>">
                                <button type="submit" class="delete-btn">Delete</button>
                            </form>

                        </td>


                    </tr>

                    <?php

                        }

                    } else {

                    ?>

                    <tr>

                        <td
                            colspan="12"
                            class="no-data"
                        >
                            No bookings found.
                        </td>

                    </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>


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

if (isset($stmt)) {
    mysqli_stmt_close($stmt);
}

?>