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

$message = "";

if (isset($_POST['add_package'])) {

    $package_name = isset($_POST['package_name']) && is_string($_POST['package_name']) ? trim($_POST['package_name']) : "";
    $destination = isset($_POST['destination']) && is_string($_POST['destination']) ? trim($_POST['destination']) : "";
    $duration = isset($_POST['duration']) && is_string($_POST['duration']) ? trim($_POST['duration']) : "";
    $price = isset($_POST['price']) && is_string($_POST['price']) ? trim($_POST['price']) : "";
    $description = isset($_POST['description']) && is_string($_POST['description']) ? trim($_POST['description']) : "";
    $csrf_token = $_POST['csrf_token'] ?? "";
    $image_name = "";
    $price_value = filter_var($price, FILTER_VALIDATE_FLOAT);

    if (!is_string($csrf_token) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        $message = "Your session expired. Refresh the page and submit the form again.";
    } elseif ($package_name === "" || strlen($package_name) > 150 || $destination === "" || strlen($destination) > 100 || $duration === "" || strlen($duration) > 50 || $price_value === false || $price_value <= 0 || $price_value > 99999999.99 || $description === "" || strlen($description) > 5000) {
        $message = "Please enter valid package information.";
    } else {
        $upload_path = "";
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                $message = "The image could not be uploaded. Please try another file.";
            } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                $message = "Upload a JPG, PNG or WebP image smaller than 5 MB.";
            } else {
                $image_info = getimagesize($_FILES['image']['tmp_name']);
                $mime_type = $image_info ? $image_info['mime'] : "";
                $extensions = array(
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                );
                if (!isset($extensions[$mime_type])) {
                    $message = "Upload a valid JPG, PNG or WebP image.";
                } else {
                    $image_name = bin2hex(random_bytes(12)) . "." . $extensions[$mime_type];
                    $upload_path = "../images/" . $image_name;
                    if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                        $message = "The image could not be saved. Please try again.";
                        $image_name = "";
                        $upload_path = "";
                    }
                }
            }
        }

        if ($message === "") {
            $sql = "INSERT INTO packages (package_name, destination, duration, price, description, image)
                    VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ssssss", $package_name, $destination, $duration, $price_value, $description, $image_name);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header("Location: packages.php?created=success");
                exit();
            }
            mysqli_stmt_close($stmt);
            error_log("Package creation failed: " . mysqli_error($conn));
            $message = "The package could not be saved. Please try again.";
            if ($upload_path !== "" && is_file($upload_path)) {
                unlink($upload_path);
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

    <title>Add Package - TourismMS</title>

    <!-- Admin Add Package CSS -->
    <link rel="stylesheet" type="text/css" href="../css/admin-add-package.css?v=20261211-ui3">

</head>

<body>

<header class="package-admin-header">
    <a class="package-admin-brand" href="dashboard.php">Tourism<span>MS</span> <small>Admin</small></a>
    <nav>
        <a href="packages.php">Back to packages</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<div class="container">

    <div class="form-intro">
        <span>PACKAGE CATALOGUE</span>
        <h1>Add a tour package</h1>
        <p>Provide clear details to help travellers understand the experience.</p>
    </div>

    <?php if ($message != "") { ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php } ?>

    <form method="POST" enctype="multipart/form-data">

        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

        <label for="package-name">Package Name</label>

        <input
            id="package-name"
            type="text"
            name="package_name"
            placeholder="Enter package name"
            maxlength="150"
            required
        >

        <label for="destination">Destination</label>

        <input
            id="destination"
            type="text"
            name="destination"
            placeholder="Enter destination"
            maxlength="100"
            required
        >

        <label for="duration">Duration</label>

        <input
            id="duration"
            type="text"
            name="duration"
            placeholder="Example: 5 Days / 4 Nights"
            maxlength="50"
            required
        >

        <label for="price">Price</label>

        <input
            id="price"
            type="number"
            name="price"
            min="0.01"
            max="99999999.99"
            step="0.01"
            placeholder="Enter package price"
            required
        >

        <label for="description">Description</label>

        <textarea
            id="description"
            name="description"
            placeholder="Enter package description"
            maxlength="5000"
            required
        ></textarea>

        <label for="package-image">Package Image</label>

        <input id="package-image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp">
        <small class="upload-hint">JPG, PNG or WebP, up to 5 MB.</small>

        <button type="submit" name="add_package">
            Add Package
        </button>

    </form>

</div>

<script src="../js/script.js"></script>
</body>

</html>