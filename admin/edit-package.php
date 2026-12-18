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

// Check package ID
$package_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($package_id === false || $package_id < 1) {

    header("Location: packages.php");
    exit();

}


// Fetch package details
$stmt_fetch = mysqli_prepare($conn, "SELECT * FROM packages WHERE id = ?");
mysqli_stmt_bind_param($stmt_fetch, "i", $package_id);
mysqli_stmt_execute($stmt_fetch);
$query = mysqli_stmt_get_result($stmt_fetch);


// Check package exists
if (!$query || mysqli_num_rows($query) === 0) {

    header("Location: packages.php");
    exit();

}

$package = mysqli_fetch_assoc($query);


// Message
$message = "";
$message_type = "";


// Update package
if (isset($_POST['update_package'])) {

    $package_name = isset($_POST['package_name']) && is_string($_POST['package_name']) ? trim($_POST['package_name']) : "";
    $destination = isset($_POST['destination']) && is_string($_POST['destination']) ? trim($_POST['destination']) : "";
    $duration = isset($_POST['duration']) && is_string($_POST['duration']) ? trim($_POST['duration']) : "";
    $price = isset($_POST['price']) && is_string($_POST['price']) ? trim($_POST['price']) : "";
    $description = isset($_POST['description']) && is_string($_POST['description']) ? trim($_POST['description']) : "";
    $csrf_token = $_POST['csrf_token'] ?? "";
    $price_value = filter_var($price, FILTER_VALIDATE_FLOAT);
    $new_image_path = "";

    if (!is_string($csrf_token) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        $message = "Your session expired. Refresh the page and submit the form again.";
        $message_type = "error";
    } elseif ($package_name === "" || strlen($package_name) > 150 || $destination === "" || strlen($destination) > 100 || $duration === "" || strlen($duration) > 50 || $price_value === false || $price_value <= 0 || $price_value > 99999999.99 || strlen($description) > 5000) {
        $message = "Please enter valid package information.";
        $message_type = "error";
    } else {
        $image = $package['image'];
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                $message = "The image could not be uploaded. Please try another file.";
            } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                $message = "Upload a JPG, PNG or WebP image smaller than 5 MB.";
            } else {
                $image_info = getimagesize($_FILES['image']['tmp_name']);
                $mime_type = $image_info ? $image_info['mime'] : "";
                $extensions = array("image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp");
                if (!isset($extensions[$mime_type])) {
                    $message = "Upload a valid JPG, PNG or WebP image.";
                } else {
                    $image = bin2hex(random_bytes(12)) . "." . $extensions[$mime_type];
                    $new_image_path = "../images/" . $image;
                    if (!move_uploaded_file($_FILES['image']['tmp_name'], $new_image_path)) {
                        $message = "The image could not be saved. Please try again.";
                        $image = $package['image'];
                        $new_image_path = "";
                    }
                }
            }
        }

        if ($message === "") {
            $sql = "UPDATE packages SET package_name = ?, destination = ?, duration = ?, price = ?, description = ?, image = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sssdssi", $package_name, $destination, $duration, $price_value, $description, $image, $package_id);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                $old_image = $package['image'];
                if ($new_image_path !== "" && preg_match('/^[a-f0-9]{24}\.(jpg|png|webp)$/', $old_image)) {
                    $reference_stmt = mysqli_prepare($conn, "SELECT id FROM packages WHERE image = ? LIMIT 1");
                    mysqli_stmt_bind_param($reference_stmt, "s", $old_image);
                    mysqli_stmt_execute($reference_stmt);
                    $reference_result = mysqli_stmt_get_result($reference_stmt);
                    $old_image_is_referenced = $reference_result && mysqli_num_rows($reference_result) > 0;
                    mysqli_stmt_close($reference_stmt);
                    $image_directory = realpath(__DIR__ . "/../images");
                    $old_image_path = $image_directory ? realpath($image_directory . DIRECTORY_SEPARATOR . $old_image) : false;
                    if (!$old_image_is_referenced && $old_image_path && is_file($old_image_path) && strpos($old_image_path, $image_directory . DIRECTORY_SEPARATOR) === 0) {
                        unlink($old_image_path);
                    }
                }
                header("Location: packages.php?updated=success");
                exit();
            }
            mysqli_stmt_close($stmt);
            error_log("Package update failed for package #" . (int)$package_id . ": " . mysqli_error($conn));
            $message = "Something went wrong. Please try again.";
            $message_type = "error";
            if ($new_image_path !== "" && is_file($new_image_path)) {
                unlink($new_image_path);
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Package - Tourism Management System</title>

    <link rel="stylesheet" href="../css/style.css?v=20261211-ui3">

    <link rel="stylesheet" href="../css/admin-edit-package.css?v=20261211-ui3">

</head>


<body>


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

            <a href="logout.php" class="admin-logout">
                Logout
            </a>

        </div>

    </nav>

</header>


<section class="edit-package-section">

    <div class="edit-package-container">


        <div class="page-heading">

            <h1>
                Edit Package
            </h1>

            <p>
                Update tour package details
            </p>

        </div>


        <?php if (!empty($message)) { ?>

            <div class="<?php echo $message_type; ?>-message">

                <?php echo htmlspecialchars($message); ?>

            </div>

        <?php } ?>


        <div class="edit-package-card">


            <form method="POST" action="" enctype="multipart/form-data">

                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <div class="form-group">

                    <label>
                        Package Name
                    </label>

                    <input
                        type="text"
                        name="package_name"
                        value="<?php echo htmlspecialchars($package['package_name']); ?>"
                        maxlength="150"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>
                        Destination
                    </label>

                    <input
                        type="text"
                        name="destination"
                        value="<?php echo htmlspecialchars($package['destination']); ?>"
                        maxlength="100"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>
                        Duration
                    </label>

                    <input
                        type="text"
                        name="duration"
                        value="<?php echo htmlspecialchars($package['duration']); ?>"
                        maxlength="50"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>
                        Price
                    </label>

                    <input
                        type="number"
                        name="price"
                        value="<?php echo htmlspecialchars($package['price']); ?>"
                        step="0.01"
                        min="0"
                        max="99999999.99"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>
                        Description
                    </label>

                    <textarea
                        name="description"
                        rows="5"
                        maxlength="5000"
                    ><?php echo htmlspecialchars($package['description']); ?></textarea>

                </div>


                <div class="form-group">

                    <label>
                        Image File Name
                    </label>

                    <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp">

                    <small>
                    Choose a replacement image, or leave empty to keep the current image. JPG, PNG or WebP up to 5 MB.
                    </small>

                </div>


                <?php if (!empty($package['image']) && basename($package['image']) === $package['image']) { ?>

                    <div class="current-image">

                        <p>
                            Current Image:
                        </p>

                        <img
                            src="../images/<?php echo rawurlencode($package['image']); ?>"
                            alt="Current Package Image"
                        >

                    </div>

                <?php } ?>


                <div class="form-buttons">

                    <button
                        type="submit"
                        name="update_package"
                        class="update-btn"
                    >
                        Update Package
                    </button>


                    <a
                        href="packages.php"
                        class="cancel-btn"
                    >
                        Cancel
                    </a>

                </div>


            </form>


        </div>

    </div>

</section>


<footer>

    <p>
        © 2026 Tourism Management System. All Rights Reserved.
    </p>

</footer>


<script src="../js/script.js"></script>
</body>

</html>