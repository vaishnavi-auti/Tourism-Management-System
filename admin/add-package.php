<?php

session_start();

include "../config/database.php";

// Check admin login
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";

if (isset($_POST['add_package'])) {

    $package_name = trim($_POST['package_name']);
    $destination = trim($_POST['destination']);
    $duration = trim($_POST['duration']);
    $price = trim($_POST['price']);
    $description = trim($_POST['description']);

    $image_name = "";

    // Upload image
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $message = "The image could not be uploaded. Please try another file.";
        } else {
            $allowed_types = ["image/jpeg", "image/png", "image/webp"];
            $image_info = getimagesize($_FILES['image']['tmp_name']);
            $mime_type = $image_info ? $image_info['mime'] : "";
            if (!in_array($mime_type, $allowed_types, true) || $_FILES['image']['size'] > 5 * 1024 * 1024) {
                $message = "Upload a JPG, PNG or WebP image smaller than 5 MB.";
            } else {
                $extensions = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];
                $image_name = time() . "_" . bin2hex(random_bytes(6)) . "." . $extensions[$mime_type];
                $upload_path = "../images/" . $image_name;
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $message = "The image could not be saved. Please try again.";
                    $image_name = "";
                }
            }
        }
    }

    if (
        empty($package_name) ||
        empty($destination) ||
        empty($duration) ||
        !is_numeric($price) ||
        (float)$price < 0
    ) {
        $message = "Please enter valid package information.";
    } elseif ($message === "") {
        $sql = "INSERT INTO packages
                (package_name, destination, duration, price, description, image)
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param(
            $stmt,
            "ssssss",
            $package_name,
            $destination,
            $duration,
            $price,
            $description,
            $image_name
        );
        if (mysqli_stmt_execute($stmt)) {
            $message = "Package added successfully!";
        } else {
            $message = "Error adding package.";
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
            <?php echo $message; ?>
        </div>

    <?php } ?>

    <form method="POST" enctype="multipart/form-data">

        <label for="package-name">Package Name</label>

        <input
            id="package-name"
            type="text"
            name="package_name"
            placeholder="Enter package name"
            required
        >

        <label for="destination">Destination</label>

        <input
            id="destination"
            type="text"
            name="destination"
            placeholder="Enter destination"
            required
        >

        <label for="duration">Duration</label>

        <input
            id="duration"
            type="text"
            name="duration"
            placeholder="Example: 5 Days / 4 Nights"
            required
        >

        <label for="price">Price</label>

        <input
            id="price"
            type="number"
            name="price"
            placeholder="Enter package price"
            required
        >

        <label for="description">Description</label>

        <textarea
            id="description"
            name="description"
            placeholder="Enter package description"
            required
        ></textarea>

        <label for="package-image">Package Image</label>

        <input
            id="package-image"
            type="file"
            name="image"
            accept=".jpg,.jpeg,.png,.webp"
        >
        <small class="upload-hint">JPG, PNG or WebP, up to 5 MB.</small>

        <button type="submit" name="add_package">
            Add Package
        </button>

    </form>

</div>

<script src="../js/script.js"></script>
</body>

</html>