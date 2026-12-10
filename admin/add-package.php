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
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {

        $image_name = time() . "_" . basename($_FILES['image']['name']);

        $upload_path = "../images/" . $image_name;

        move_uploaded_file(
            $_FILES['image']['tmp_name'],
            $upload_path
        );
    }

    // Insert package
    $sql = "INSERT INTO packages
            (package_name, destination, duration, price, description, image)
            VALUES
            ('$package_name', '$destination', '$duration', '$price', '$description', '$image_name')";

    if (mysqli_query($conn, $sql)) {

        $message = "Package added successfully!";

    } else {

        $message = "Error adding package.";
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
    <link rel="stylesheet" type="text/css" href="../css/admin-add-package.css?v=2">

</head>

<body>

<div class="container">

    <h1>Add New Tour Package</h1>

    <?php if ($message != "") { ?>

        <div class="message">
            <?php echo $message; ?>
        </div>

    <?php } ?>

    <form method="POST" enctype="multipart/form-data">

        <label>Package Name</label>

        <input
            type="text"
            name="package_name"
            placeholder="Enter package name"
            required
        >

        <label>Destination</label>

        <input
            type="text"
            name="destination"
            placeholder="Enter destination"
            required
        >

        <label>Duration</label>

        <input
            type="text"
            name="duration"
            placeholder="Example: 5 Days / 4 Nights"
            required
        >

        <label>Price</label>

        <input
            type="number"
            name="price"
            placeholder="Enter package price"
            required
        >

        <label>Description</label>

        <textarea
            name="description"
            placeholder="Enter package description"
            required
        ></textarea>

        <label>Package Image</label>

        <input
            type="file"
            name="image"
            accept="image/*"
        >

        <button type="submit" name="add_package">
            Add Package
        </button>

    </form>

</div>

</body>

</html>