<?php

session_start();

include "../config/database.php";

// Check admin login
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}


// Count users
$user_query = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total_users FROM users"
);

$user_data = mysqli_fetch_assoc($user_query);
$total_users = $user_data['total_users'];


// Count bookings
$booking_query = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total_bookings FROM bookings"
);

$booking_data = mysqli_fetch_assoc($booking_query);
$total_bookings = $booking_data['total_bookings'];

$pending_booking_query = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS pending_bookings FROM bookings WHERE status IN ('pending', 'cancellation_requested')"
);
$pending_booking_data = mysqli_fetch_assoc($pending_booking_query);
$pending_bookings = (int)$pending_booking_data['pending_bookings'];


// Count packages
$package_query = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total_packages FROM packages"
);

$package_data = mysqli_fetch_assoc($package_query);
$total_packages = $package_data['total_packages'];


// Count contact messages
$message_query = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total_messages FROM contact_messages"
);

$message_data = mysqli_fetch_assoc($message_query);
$total_messages = $message_data['total_messages'];

$recent_bookings = mysqli_query($conn, "SELECT * FROM bookings ORDER BY id DESC LIMIT 5");
$recent_users = mysqli_query($conn, "SELECT id, name, email, created_at FROM users ORDER BY id DESC LIMIT 5");

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Admin Dashboard - Tourism Management System</title>

    <link rel="stylesheet" href="../css/style.css?v=20261211-ui3">

    <link rel="stylesheet" href="../css/admin-dashboard.css?v=20261215-workflow">

</head>

<body>


<aside class="admin-sidebar">
    <a class="admin-logo" href="dashboard.php">Tourism<span>MS</span></a>
    <nav class="admin-menu" aria-label="Admin navigation">
        <a class="active" href="dashboard.php">Dashboard</a>
        <a href="users.php">Users</a>
        <a href="bookings.php">Bookings</a>
        <a href="packages.php">Packages</a>
        <a href="contact-messages.php">Contact Messages</a>
    </nav>
    <a href="logout.php" class="admin-logout">Logout</a>
</aside>

<main class="admin-main">
    <header class="admin-topbar">
        <div>
            <p>Administration</p>
            <h1>Dashboard</h1>
        </div>
        <span><?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
    </header>



<!-- ================= DASHBOARD ================= -->

<section class="dashboard-section">

    <div class="dashboard-container">

        <h1>Good morning, <?php echo htmlspecialchars($_SESSION['admin_name']); ?></h1>

        <p class="dashboard-subtitle">
            Here's what's happening across your tourism platform.
        </p>

        <?php if ($pending_bookings > 0) { ?>
            <a class="dashboard-pending-alert" href="bookings.php?status=needs_review">
                <strong><?php echo $pending_bookings; ?> booking<?php echo $pending_bookings === 1 ? '' : 's'; ?> need review</strong>
                <span>Review new booking and cancellation requests →</span>
            </a>
        <?php } ?>


        <!-- ================= STATISTICS ================= -->

        <div class="stats-container">


            <!-- USERS -->

            <div class="stat-card">

                <div class="stat-icon">
                    U
                </div>

                <div>

                    <h2>
                        <?php echo $total_users; ?>
                    </h2>

                    <p>Total Users</p>

                </div>

            </div>



            <!-- BOOKINGS -->

            <div class="stat-card">

                <div class="stat-icon">
                    B
                </div>

                <div>

                    <h2>
                        <?php echo $total_bookings; ?>
                    </h2>

                    <p>Total Bookings</p>

                </div>

            </div>



            <!-- PACKAGES -->

            <div class="stat-card">

                <div class="stat-icon">
                    P
                </div>

                <div>

                    <h2>
                        <?php echo $total_packages; ?>
                    </h2>

                    <p>Total Packages</p>

                </div>

            </div>



            <!-- CONTACT MESSAGES -->

            <div class="stat-card">

                <div class="stat-icon">
                    M
                </div>

                <div>

                    <h2>
                        <?php echo $total_messages; ?>
                    </h2>

                    <p>Total Contact Messages</p>

                </div>

            </div>


        </div>



        <!-- ================= MANAGEMENT ================= -->

        <div class="management-container">

            <h2>Management</h2>

            <div class="management-grid">


                <!-- USERS -->

                <a href="users.php" class="management-card">

                    <div class="management-icon">
                        U
                    </div>

                    <h3>Manage Users</h3>

                    <p>
                        View registered users.
                    </p>

                </a>



                <!-- BOOKINGS -->

                <a href="bookings.php" class="management-card">

                    <div class="management-icon">
                        B
                    </div>

                    <h3>Manage Bookings</h3>

                    <p>
                        View and manage tour bookings.
                    </p>

                </a>



                <!-- PACKAGES -->

                <a href="packages.php" class="management-card">

                    <div class="management-icon">
                        P
                    </div>

                    <h3>Manage Packages</h3>

                    <p>
                        Add, edit and delete tour packages.
                    </p>

                </a>



                <!-- PLACES -->

                <a href="../places.php" class="management-card">

                    <div class="management-icon">
                        D
                    </div>

                    <h3>Tourist Places</h3>

                    <p>
                        View tourist destinations.
                    </p>

                </a>



                <!-- CONTACT MESSAGES -->

                <a href="contact-messages.php" class="management-card">

                    <div class="management-icon">
                        M
                    </div>

                    <h3>Contact Messages</h3>

                    <p>
                        View messages submitted by users.
                    </p>

                </a>


            </div>

        </div>

        <div class="dashboard-recent-grid">
            <section class="recent-panel">
                <div class="recent-heading">
                    <h2>Recent bookings</h2>
                    <a href="bookings.php">View all</a>
                </div>
                <?php if ($recent_bookings && mysqli_num_rows($recent_bookings) > 0) { ?>
                    <div class="recent-list">
                    <?php while ($booking = mysqli_fetch_assoc($recent_bookings)) { ?>
                        <a href="view-booking.php?id=<?php echo (int)$booking['id']; ?>" class="recent-row">
                            <div><strong><?php echo htmlspecialchars($booking['package_name']); ?></strong><span><?php echo htmlspecialchars($booking['name']); ?> · <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $booking['status']))); ?></span></div>
                            <time><?php echo date("d M", strtotime($booking['booking_date'])); ?></time>
                        </a>
                    <?php } ?>
                    </div>
                <?php } else { ?>
                    <p class="recent-empty">No bookings have been received yet.</p>
                <?php } ?>
            </section>

            <section class="recent-panel">
                <div class="recent-heading">
                    <h2>Recent users</h2>
                    <a href="users.php">View all</a>
                </div>
                <?php if ($recent_users && mysqli_num_rows($recent_users) > 0) { ?>
                    <div class="recent-list">
                    <?php while ($user = mysqli_fetch_assoc($recent_users)) { ?>
                        <a href="view-user.php?id=<?php echo (int)$user['id']; ?>" class="recent-row">
                            <div><strong><?php echo htmlspecialchars($user['name']); ?></strong><span><?php echo htmlspecialchars($user['email']); ?></span></div>
                            <time><?php echo date("d M", strtotime($user['created_at'])); ?></time>
                        </a>
                    <?php } ?>
                    </div>
                <?php } else { ?>
                    <p class="recent-empty">No registered users yet.</p>
                <?php } ?>
            </section>
        </div>

    </div>

</section>

</main>


<script src="../js/script.js"></script>
</body>

</html>