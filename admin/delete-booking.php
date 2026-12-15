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

$csrf_token = $_POST['csrf_token'] ?? "";
$booking_id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($csrf_token) || !hash_equals($_SESSION['csrf_token'], $csrf_token) || $booking_id === false || $booking_id < 1) {
    header("Location: bookings.php?deleted=error");
    exit();
}

// Delete booking
$sql = "DELETE FROM bookings WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $booking_id
);


if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    header("Location: bookings.php?deleted=success");
    exit();

} else {

    mysqli_stmt_close($stmt);

    header("Location: bookings.php?deleted=error");
    exit();
}

?>
