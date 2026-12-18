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

// ================= SEARCH =================

$search = "";

if (isset($_GET['search'])) {
    $search = is_string($_GET['search']) ? trim($_GET['search']) : "";
}


// ================= GET CONTACT MESSAGES =================

if ($search != "") {

    $search_value = "%" . $search . "%";

    $sql = "SELECT * FROM contact_messages
            WHERE name LIKE ?
            OR email LIKE ?
            OR subject LIKE ?
            OR message LIKE ?
            ORDER BY id DESC";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "ssss",
        $search_value,
        $search_value,
        $search_value,
        $search_value
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

} else {

    $sql = "SELECT * FROM contact_messages ORDER BY id DESC";

    $result = mysqli_query($conn, $sql);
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

    <title>Contact Messages - Tourism Management System</title>

    <link rel="stylesheet" href="../css/style.css?v=20261211-ui3">

    <link
        rel="stylesheet"
        href="../css/admin-contact-messages.css?v=20261215-functionality"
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

            <a href="dashboard.php" class="dashboard-btn">
                Dashboard
            </a>

            <a href="logout.php" class="admin-logout">
                Logout
            </a>

        </div>

    </nav>

</header>



<!-- ================= CONTACT MESSAGES ================= -->

<section class="messages-section">

    <div class="messages-container">

        <div class="page-title">

            <h1>Contact Messages</h1>

            <p>
                View messages submitted by users through the contact form.
            </p>

        </div>



        <!-- ================= SUCCESS / ERROR MESSAGE ================= -->

        <?php if (isset($_GET['deleted'])) { ?>

            <?php if ($_GET['deleted'] == "success") { ?>

                <div class="message-alert success">
                    Message deleted successfully.
                </div>

            <?php } elseif ($_GET['deleted'] == "error") { ?>

                <div class="message-alert error">
                    Failed to delete message.
                </div>

            <?php } ?>

        <?php } ?>



        <!-- ================= SEARCH BOX ================= -->

        <div class="message-search">

            <form method="GET">

                <input
                    type="text"
                    name="search"
                    placeholder="Search by name, email, subject or message..."
                    value="<?php echo htmlspecialchars($search); ?>"
                >

                <button type="submit">
                    Search
                </button>

                <?php if ($search != "") { ?>

                    <a
                        href="contact-messages.php"
                        class="clear-search"
                    >
                        Clear
                    </a>

                <?php } ?>

            </form>

        </div>



        <!-- ================= MESSAGES TABLE ================= -->

        <div class="table-box">

            <table>

                <thead>

                    <tr>

                        <th>ID</th>

                        <th>Name</th>

                        <th>Email</th>

                        <th>Subject</th>

                        <th>Message</th>

                        <th>Date</th>

                        <th>Action</th>

                    </tr>

                </thead>


                <tbody>

                    <?php

                    if (mysqli_num_rows($result) > 0) {

                        while ($message = mysqli_fetch_assoc($result)) {

                    ?>

                    <tr>

                        <td>
                            <?php echo $message['id']; ?>
                        </td>


                        <td>
                            <?php
                            echo htmlspecialchars(
                                $message['name']
                            );
                            ?>
                        </td>


                        <td>
                            <?php
                            echo htmlspecialchars(
                                $message['email']
                            );
                            ?>
                        </td>


                        <td>
                            <?php
                            echo htmlspecialchars(
                                $message['subject']
                            );
                            ?>
                        </td>


                        <td>
                            <?php
                            echo htmlspecialchars(
                                $message['message']
                            );
                            ?>
                        </td>


                        <td>
                            <?php
                            echo htmlspecialchars(
                                $message['created_at']
                            );
                            ?>
                        </td>


                        <!-- ================= DELETE BUTTON ================= -->

                        <td>

                            <form method="POST" action="delete-message.php" onsubmit="return confirm('Delete this contact message?');">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                <input type="hidden" name="id" value="<?php echo (int)$message['id']; ?>">
                                <button type="submit" class="delete-btn">Delete</button>
                            </form>

                        </td>

                    </tr>

                    <?php

                        }

                    } else {

                    ?>

                    <tr>

                        <td colspan="7" class="no-data">

                            No contact messages found.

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