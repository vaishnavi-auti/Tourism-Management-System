<?php

session_start();

include "../config/database.php";

// ================= ADMIN LOGIN CHECK =================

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


// ================= GET PACKAGES =================

if ($search != "") {

    /*
        Search text into separate words.

        Example:
        3 Day / 2 Nights

        becomes:
        3
        Day
        2
        Nights

        Every word will be searched in:
        Package Name
        Destination
        Duration
        Price
        Description
    */

    $words = preg_split(
        '/[\s\/,\-]+/',
        $search,
        -1,
        PREG_SPLIT_NO_EMPTY
    );


    $conditions = [];
    $parameters = [];
    $types = "";


    foreach ($words as $word) {

        $conditions[] = "
            (
                package_name LIKE ?
                OR destination LIKE ?
                OR duration LIKE ?
                OR CAST(price AS CHAR) LIKE ?
                OR description LIKE ?
            )
        ";


        $search_value = "%" . $word . "%";


        $parameters[] = $search_value;
        $parameters[] = $search_value;
        $parameters[] = $search_value;
        $parameters[] = $search_value;
        $parameters[] = $search_value;


        $types .= "sssss";

    }


    $sql = "
        SELECT *
        FROM packages
        WHERE " . implode(" AND ", $conditions) . "
        ORDER BY id DESC
    ";


    $stmt = mysqli_prepare($conn, $sql);


    if ($stmt) {

        mysqli_stmt_bind_param(
            $stmt,
            $types,
            ...$parameters
        );


        mysqli_stmt_execute($stmt);


        $query = mysqli_stmt_get_result($stmt);

    } else {

        $query = false;

    }


} else {

    // Show all packages when search is empty

    $query = mysqli_query(
        $conn,
        "SELECT * FROM packages ORDER BY id DESC"
    );

}


// ================= DELETE MESSAGE =================

$delete_message = "";
$delete_message_type = "";

if (isset($_GET['created']) && $_GET['created'] === 'success') {
    $delete_message = "Package added successfully.";
    $delete_message_type = "success";
} elseif (isset($_GET['updated']) && $_GET['updated'] === 'success') {
    $delete_message = "Package updated successfully.";
    $delete_message_type = "success";
}

if (isset($_GET['deleted'])) {

    if ($_GET['deleted'] == "success") {

        $delete_message = "Package deleted successfully!";
        $delete_message_type = "success";

    }

    elseif ($_GET['deleted'] == "error") {

        $delete_message = "Unable to delete package!";
        $delete_message_type = "error";

    }

    elseif ($_GET['deleted'] == "notfound") {

        $delete_message = "Package not found!";
        $delete_message_type = "error";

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

    <title>
        Manage Packages - Tourism Management System
    </title>


    <link
        rel="stylesheet"
        href="../css/style.css?v=20261211-ui3"
    >


    <link
        rel="stylesheet"
        href="../css/admin-packages.css?v=20261215-functionality"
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


            <a href="dashboard.php">
                Dashboard
            </a>


            <a href="users.php">
                Users
            </a>


            <a href="bookings.php">
                Bookings
            </a>


            <a href="contact-messages.php">
                Messages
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



<!-- ================= PACKAGES SECTION ================= -->

<section class="packages-section">


    <div class="packages-container">


        <!-- ================= PAGE HEADER ================= -->

        <div class="packages-header">


            <div>

                <h1>
                    Manage Packages
                </h1>


                <p class="packages-subtitle">
                    View and manage all tour packages
                </p>

            </div>


            <a
                href="add-package.php"
                class="add-package-btn"
            >
                + Add Package
            </a>


        </div>


        <!-- ================= DELETE MESSAGE ================= -->

        <?php if ($delete_message != "") { ?>

            <div class="delete-message <?php echo htmlspecialchars($delete_message_type); ?>" role="status">

                <?php echo htmlspecialchars($delete_message); ?>

            </div>

        <?php } ?>



        <!-- ================= SEARCH ================= -->

        <div class="package-search">


            <form method="GET">


                <input
                    type="text"
                    name="search"
                    placeholder="Search package, destination, duration, price..."
                    value="<?php echo htmlspecialchars($search); ?>"
                >


                <button type="submit">
                    Search
                </button>


                <?php if ($search != "") { ?>

                    <a
                        href="packages.php"
                        class="clear-search"
                    >
                        Clear
                    </a>

                <?php } ?>


            </form>


        </div>



        <!-- ================= PACKAGE LIST ================= -->

        <?php

        if ($query && mysqli_num_rows($query) > 0) {

        ?>


            <div class="table-container">


                <table class="packages-table">


                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Image</th>

                            <th>Package Name</th>

                            <th>Destination</th>

                            <th>Duration</th>

                            <th>Price</th>

                            <th>Description</th>

                            <th>Action</th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php

                    while (
                        $package =
                        mysqli_fetch_assoc($query)
                    ) {

                    ?>


                        <tr>


                            <!-- ID -->

                            <td>

                                <?php

                                echo htmlspecialchars(
                                    $package['id']
                                );

                                ?>

                            </td>



                            <!-- IMAGE -->

                            <td>


                                <?php

                                if (
                                    !empty(
                                        $package['image']
                                    )
                                ) {

                                ?>

                                    <img
                                        src="../images/<?php
                                        echo htmlspecialchars(
                                            $package['image']
                                        );
                                        ?>"
                                        class="package-image"
                                        alt="Package Image"
                                    >

                                <?php

                                } else {

                                ?>

                                    <span class="no-image">
                                        No Image
                                    </span>

                                <?php

                                }

                                ?>


                            </td>



                            <!-- PACKAGE NAME -->

                            <td>

                                <?php

                                echo htmlspecialchars(
                                    $package['package_name']
                                );

                                ?>

                            </td>



                            <!-- DESTINATION -->

                            <td>

                                <?php

                                echo htmlspecialchars(
                                    $package['destination']
                                );

                                ?>

                            </td>



                            <!-- DURATION -->

                            <td>

                                <?php

                                echo htmlspecialchars(
                                    $package['duration']
                                );

                                ?>

                            </td>



                            <!-- PRICE -->

                            <td class="price">

                                ₹<?php

                                echo number_format(
                                    (float)$package['price'],
                                    2
                                );

                                ?>

                            </td>



                            <!-- DESCRIPTION -->

                            <td class="description">

                                <?php

                                echo htmlspecialchars(
                                    $package['description']
                                );

                                ?>

                            </td>



                            <!-- ACTION -->

                            <td>


                                <div class="action-buttons">


                                    <!-- EDIT -->

                                    <a
                                        href="edit-package.php?id=<?php echo (int)$package['id']; ?>"
                                        class="edit-btn"
                                    >
                                        Edit
                                    </a>



                                    <!-- DELETE -->

                                    <form method="POST" action="delete-package.php" onsubmit="return confirm('Delete this package? Bookings remain in the system.');">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                        <input type="hidden" name="id" value="<?php echo (int)$package['id']; ?>">
                                        <button type="submit" class="delete-btn">Delete</button>
                                    </form>


                                </div>


                            </td>


                        </tr>


                    <?php

                    }

                    ?>


                    </tbody>


                </table>


            </div>


        <?php

        } else {

        ?>


            <!-- ================= NO PACKAGES ================= -->

            <div class="no-packages">


                <div class="no-package-icon">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5z"></path>
                        <path d="m4.5 7.8 7.5 4.3 7.5-4.3M12 12v8.5"></path>
                    </svg>
                </div>


                <h2>
                    No Packages Found
                </h2>


                <?php if ($search != "") { ?>

                    <p>
                        No packages matched your search.
                    </p>


                    <a
                        href="packages.php"
                        class="clear-search"
                    >
                        Clear Search
                    </a>


                <?php } else { ?>

                    <p>
                        No tour packages have been added yet.
                    </p>


                    <a
                        href="add-package.php"
                        class="add-package-btn"
                    >
                        + Add Your First Package
                    </a>

                <?php } ?>


            </div>


        <?php

        }

        ?>


    </div>


</section>



<!-- ================= FOOTER ================= -->

<footer>

    <p>
        © 2026 Tourism Management System.
        All Rights Reserved.
    </p>

</footer>


<script src="../js/script.js"></script>
</body>

</html>