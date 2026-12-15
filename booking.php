<?php

session_start();

$selected_package = "";
if (isset($_GET['package']) && is_string($_GET['package'])) {
    $selected_package = trim($_GET['package']);
}

$user_id = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
if ($user_id === false || $user_id < 1) {
    $requested_package = $selected_package;
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['package_name']) && is_string($_POST['package_name'])) {
        $requested_package = trim($_POST['package_name']);
    }

    unset($_SESSION['booking_package_after_login']);
    if ($requested_package !== "" && strlen($requested_package) <= 150) {
        $_SESSION['booking_package_after_login'] = $requested_package;
    }

    header("Location: login.php?booking_required=1");
    exit();
}

include "config/database.php";

// ================= MESSAGE =================

$message = "";
$message_type = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ================= LOGGED-IN USER DETAILS =================

$user_name = "";
$user_email = "";
$user_phone = "";
$form_name = "";
$form_email = "";
$form_phone = "";

$user_query = mysqli_prepare(
    $conn,
    "SELECT name, email, phone FROM users WHERE id = ?"
);

mysqli_stmt_bind_param(
    $user_query,
    "i",
    $user_id
);

mysqli_stmt_execute($user_query);

$user_result = mysqli_stmt_get_result($user_query);
$user_data = $user_result ? mysqli_fetch_assoc($user_result) : null;
mysqli_stmt_close($user_query);

if (!$user_data) {
    unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email']);
    header("Location: login.php?booking_required=1");
    exit();
}

$user_name = $user_data['name'];
$user_email = $user_data['email'];
$user_phone = $user_data['phone'];

$form_name = $user_name;
$form_email = $user_email;
$form_phone = $user_phone;


// ================= FETCH PACKAGES =================

$packages_query = mysqli_query(
    $conn,
    "SELECT * FROM packages ORDER BY id DESC"
);

$selected_package_details = null;
if ($selected_package !== "") {
    $selected_stmt = mysqli_prepare(
        $conn,
        "SELECT package_name, destination, duration, price, description, image FROM packages WHERE package_name = ? LIMIT 1"
    );
    if ($selected_stmt) {
        mysqli_stmt_bind_param($selected_stmt, "s", $selected_package);
        mysqli_stmt_execute($selected_stmt);
        $selected_result = mysqli_stmt_get_result($selected_stmt);
        $selected_package_details = $selected_result ? mysqli_fetch_assoc($selected_result) : null;
        mysqli_stmt_close($selected_stmt);
    }
}


// ================= BOOKING =================

if (isset($_GET['submitted'])) {
    $message = "Your booking request was submitted and is waiting for review. Track its status from My Bookings.";
    $message_type = "success";
}

if (isset($_POST['book'])) {

    $package_name = isset($_POST['package_name']) && is_string($_POST['package_name']) ? trim($_POST['package_name']) : "";
    $form_name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : "";
    $form_email = isset($_POST['email']) && is_string($_POST['email']) ? strtolower(trim($_POST['email'])) : "";
    $form_phone = isset($_POST['phone']) && is_string($_POST['phone']) ? trim($_POST['phone']) : "";
    $travel_date = isset($_POST['travel_date']) && is_string($_POST['travel_date']) ? trim($_POST['travel_date']) : "";
    $persons = filter_var($_POST['persons'] ?? null, FILTER_VALIDATE_INT);
    $user_message = isset($_POST['message']) && is_string($_POST['message']) ? trim($_POST['message']) : "";

    $form_name = $user_name;
    $form_email = $user_email;
    $form_phone = $user_phone;

    $selected_package = $package_name;

    $csrf_token = $_POST['csrf_token'] ?? "";
    if (!is_string($csrf_token) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        $message = "Your session expired. Refresh the page and submit your request again.";
        $message_type = "error";
    } elseif ($package_name === "" || strlen($package_name) > 150 || $form_name === "" || strlen($form_name) > 100 || strlen($form_email) > 100 || !filter_var($form_email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[0-9]{10}$/', $form_phone)) {
        $message = "Enter a valid package, name, email address, and 10-digit phone number.";
        $message_type = "error";
    } elseif ($persons === false || $persons < 1 || $persons > 20) {
        $message = "Number of travellers must be between 1 and 20.";
        $message_type = "error";
    } elseif (strlen($user_message) > 2000) {
        $message = "The special requirements message must be 2,000 characters or fewer.";
        $message_type = "error";
    } else {
        $travel_date_value = DateTime::createFromFormat('!Y-m-d', $travel_date);
        $valid_travel_date = $travel_date_value && $travel_date_value->format('Y-m-d') === $travel_date && $travel_date > date('Y-m-d');

        if (!$valid_travel_date) {
            $message = "Please select a valid future travel date.";
            $message_type = "error";
        } else {
            $package_stmt = mysqli_prepare($conn, "SELECT package_name, price FROM packages WHERE package_name = ? ORDER BY id DESC LIMIT 1");
            mysqli_stmt_bind_param($package_stmt, "s", $package_name);
            mysqli_stmt_execute($package_stmt);
            $package_result = mysqli_stmt_get_result($package_stmt);
            $booking_package = $package_result ? mysqli_fetch_assoc($package_result) : null;
            mysqli_stmt_close($package_stmt);

            if (!$booking_package) {
                $message = "That tour package is no longer available. Please choose another package.";
                $message_type = "error";
            } else {
                $price_per_person = (float)$booking_package['price'];
                $total_amount = $price_per_person * $persons;
                mysqli_begin_transaction($conn);

                $insert_stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO bookings (user_id, package_name, name, email, phone, travel_date, persons, message, status, price_per_person, total_amount)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?)"
                );
                mysqli_stmt_bind_param(
                    $insert_stmt,
                    "isssssisdd",
                    $user_id,
                    $package_name,
                    $form_name,
                    $form_email,
                    $form_phone,
                    $travel_date,
                    $persons,
                    $user_message,
                    $price_per_person,
                    $total_amount
                );

                if (mysqli_stmt_execute($insert_stmt)) {
                    $booking_id = mysqli_insert_id($conn);
                    $history_stmt = mysqli_prepare(
                        $conn,
                        "INSERT INTO booking_status_history (booking_id, old_status, new_status, changed_by, changed_by_id, note)
                         VALUES (?, NULL, 'pending', 'customer', ?, 'Booking request submitted.')"
                    );
                    mysqli_stmt_bind_param($history_stmt, "ii", $booking_id, $user_id);
                    $history_saved = mysqli_stmt_execute($history_stmt);
                    mysqli_stmt_close($history_stmt);
                    mysqli_stmt_close($insert_stmt);

                    if ($history_saved) {
                        mysqli_commit($conn);
                        header("Location: my-bookings.php?submitted=1");
                        exit();
                    }
                } else {
                    mysqli_stmt_close($insert_stmt);
                }

                mysqli_rollback($conn);
                error_log("Booking request could not be saved: " . mysqli_error($conn));
                $message = "We could not submit your booking request. Please try again.";
                $message_type = "error";
            }
        }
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
        Book Your Tour - Tourism Management System
    </title>


    <link
        rel="stylesheet"
        href="css/style.css?v=20261211-ui4"
    >

    <link rel="stylesheet" href="css/booking.css?v=20261215-workflow">

</head>


<body>


<!-- ================= NAVBAR ================= -->

<header>

    <nav class="navbar">


        <div class="logo">

            Tourism<span>MS</span>

        </div>


        <ul class="nav-links">


            <li>

                <a href="index.php">
                    Home
                </a>

            </li>


            <li>

                <a href="about.php">
                    About
                </a>

            </li>


            <li>

                <a href="places.php">
                    Places
                </a>

            </li>


            <li>

                <a href="packages.php">
                    Packages
                </a>

            </li>


            <li>

                <a href="booking.php">
                    Booking
                </a>

            </li>


            <li>

                <a href="contact.php">
                    Contact
                </a>

            </li>


            <?php if (isset($_SESSION['user_id'])) { ?>


                <li>

                    <span class="welcome">

                        Welcome,

                        <?php
                        echo htmlspecialchars(
                            $_SESSION['user_name']
                        );
                        ?>

                    </span>

                </li>


                <li>

                    <a
                        href="my-bookings.php"
                        class="my-bookings-btn"
                    >
                        My Bookings
                    </a>

                </li>


                <li>

                    <a
                        href="logout.php"
                        class="logout-btn"
                    >
                        Logout
                    </a>

                </li>


            <?php } else { ?>


                <li>

                    <a
                        href="login.php"
                        class="login-btn"
                    >
                        Login
                    </a>

                </li>


                <li>

                    <a
                        href="register.php"
                        class="register-btn"
                    >
                        Register
                    </a>

                </li>


            <?php } ?>


        </ul>

    </nav>

</header>



<!-- ================= PAGE HEADER ================= -->

<section class="booking-header">

    <div>

        <h1>
            Book Your Tour
        </h1>

        <p>
            Plan your journey and create unforgettable memories.
        </p>

    </div>

</section>



<!-- ================= BOOKING SECTION ================= -->

<section class="booking-section">


    <div class="booking-container">


        <!-- ================= LEFT INFORMATION ================= -->

        <div class="booking-info">


            <h2>
                Start Your Journey
            </h2>

            <?php if ($selected_package_details) { ?>
                <div class="selected-package-summary">
                    <?php if (!empty($selected_package_details['image'])) { ?>
                        <img
                            src="images/<?php echo htmlspecialchars($selected_package_details['image']); ?>"
                            alt="<?php echo htmlspecialchars($selected_package_details['destination']); ?>"
                        >
                    <?php } ?>
                    <span>Selected package</span>
                    <h3><?php echo htmlspecialchars($selected_package_details['package_name']); ?></h3>
                    <p><strong><?php echo htmlspecialchars($selected_package_details['destination']); ?></strong> · <?php echo htmlspecialchars($selected_package_details['duration']); ?></p>
                    <div class="summary-price">₹<?php echo number_format((float)$selected_package_details['price'], 2); ?> <small>per traveller</small></div>
                </div>
            <?php } ?>


            <p>
                Fill in the booking form and choose your favourite
                destination.
            </p>



            <div class="booking-feature">

                <h3>
                    Beautiful destinations
                </h3>

                <p>
                    Explore some of the most amazing places in India.
                </p>

            </div>



            <div class="booking-feature">

                <h3>
                    Packages for your plans
                </h3>

                <p>
                    Choose packages suitable for your budget.
                </p>

            </div>



            <div class="booking-feature">

                <h3>
                    Straightforward booking
                </h3>

                <p>
                    Simple and secure booking process.
                </p>

            </div>


        </div>



        <!-- ================= BOOKING FORM ================= -->

        <div class="booking-box">


            <span class="form-kicker">Your trip details</span>
            <h2>Complete your booking</h2>



            <!-- ================= MESSAGE ================= -->

            <?php if ($message != "") { ?>

                <div
                    class="booking-message
                    <?php echo $message_type; ?>"
                >

                    <?php
                    echo htmlspecialchars($message);
                    ?>

                </div>

            <?php } ?>



            <!-- ================= FORM ================= -->

            <form
                method="POST"
                onsubmit="return validateBookingForm();"
            >

                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <!-- ================= PACKAGE ================= -->

                <label for="package_name">
                    Choose Package
                </label>


                <select
                    name="package_name"
                    id="package_name"
                    required
                >


                    <option value="">
                        Select Tour Package
                    </option>



                    <?php if (mysqli_num_rows($packages_query) > 0) { ?>


                        <?php while ($package = mysqli_fetch_assoc($packages_query)) { ?>


                            <?php

                            $is_selected =
                                strtolower(trim($selected_package))
                                ===
                                strtolower(trim($package['package_name']));

                            ?>


                            <option
                                value="<?php echo htmlspecialchars($package['package_name']); ?>"
                                <?php
                                if ($is_selected) {
                                    echo "selected";
                                }
                                ?>
                            >

                                <?php
                                echo htmlspecialchars(
                                    $package['package_name']
                                );
                                ?>

                                -

                                ₹<?php
                                echo number_format(
                                    $package['price'],
                                    2
                                );
                                ?>

                            </option>


                        <?php } ?>


                    <?php } else { ?>


                        <option
                            value=""
                            disabled
                        >
                            No packages available
                        </option>


                    <?php } ?>


                </select>



                <!-- ================= NAME ================= -->

                <label for="name">
                    Full Name
                </label>


                <input
                    type="text"
                    name="name"
                    id="name"
                    placeholder="Enter your full name"
                    value="<?php echo htmlspecialchars($form_name); ?>"
                    maxlength="100"
                    required
                >



                <!-- ================= EMAIL ================= -->

                <label for="email">
                    Email
                </label>


                <input
                    type="email"
                    name="email"
                    id="email"
                    placeholder="Enter your email"
                    value="<?php echo htmlspecialchars($form_email); ?>"
                    maxlength="100"
                    required
                >



                <!-- ================= PHONE ================= -->

                <label for="phone">
                    Phone Number
                </label>


                <input
                    type="text"
                    name="phone"
                    id="phone"
                    placeholder="Enter 10 digit phone number"
                    maxlength="10"
                    pattern="[0-9]{10}"
                    inputmode="numeric"
                    value="<?php echo htmlspecialchars($form_phone); ?>"
                    required
                >



                <!-- ================= TRAVEL DATE ================= -->

                <label for="travel_date">
                    Travel Date
                </label>


                <input
                    type="date"
                    name="travel_date"
                    id="travel_date"
                    min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                    required
                >



                <!-- ================= PERSONS ================= -->

                <label for="persons">
                    Number of Persons
                </label>


                <input
                    type="number"
                    name="persons"
                    id="persons"
                    min="1"
                    max="20"
                    placeholder="Enter number of persons"
                    required
                >



                <!-- ================= MESSAGE ================= -->

                <label for="booking-message">
                    Message
                </label>


                <textarea
                    name="message"
                    id="booking-message"
                    rows="4"
                    placeholder="Any special requirements?"
                    maxlength="2000"
                ></textarea>



                <!-- ================= BUTTON ================= -->

                <button
                    type="submit"
                    name="book"
                    class="booking-btn"
                >
                    Submit booking request
                </button>

            </form>

            <p class="booking-privacy">Your information is securely used only for booking purposes.</p>


        </div>


    </div>

</section>



<!-- ================= FOOTER ================= -->

<footer>

    <p>
        © 2026 Tourism Management System. All Rights Reserved.
    </p>

</footer>



<script src="js/script.js"></script>
<script src="js/booking.js"></script>


</body>

</html>