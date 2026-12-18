<?php

session_start();

include "../config/database.php";

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_POST['csrf_token'] ?? "";
$package_id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($csrf_token) || !hash_equals($_SESSION['csrf_token'], $csrf_token) || $package_id === false || $package_id < 1) {
    header("Location: packages.php?deleted=error");
    exit();
}

$select_stmt = mysqli_prepare($conn, "SELECT image FROM packages WHERE id = ?");
mysqli_stmt_bind_param($select_stmt, "i", $package_id);
mysqli_stmt_execute($select_stmt);
$package_result = mysqli_stmt_get_result($select_stmt);
$package = $package_result ? mysqli_fetch_assoc($package_result) : null;
mysqli_stmt_close($select_stmt);

if (!$package) {
    header("Location: packages.php?deleted=notfound");
    exit();
}

$delete_stmt = mysqli_prepare($conn, "DELETE FROM packages WHERE id = ?");
mysqli_stmt_bind_param($delete_stmt, "i", $package_id);
$deleted = mysqli_stmt_execute($delete_stmt);
mysqli_stmt_close($delete_stmt);

if (!$deleted) {
    header("Location: packages.php?deleted=error");
    exit();
}

$image_name = $package['image'];
if ($image_name !== "" && preg_match('/^[a-f0-9]{24}\.(jpg|png|webp)$/', $image_name)) {
    $reference_stmt = mysqli_prepare($conn, "SELECT id FROM packages WHERE image = ? LIMIT 1");
    mysqli_stmt_bind_param($reference_stmt, "s", $image_name);
    mysqli_stmt_execute($reference_stmt);
    $reference_result = mysqli_stmt_get_result($reference_stmt);
    $is_referenced = $reference_result && mysqli_num_rows($reference_result) > 0;
    mysqli_stmt_close($reference_stmt);

    $image_directory = realpath(__DIR__ . "/../images");
    $image_path = $image_directory ? realpath($image_directory . DIRECTORY_SEPARATOR . $image_name) : false;
    if (!$is_referenced && $image_path && is_file($image_path) && strpos($image_path, $image_directory . DIRECTORY_SEPARATOR) === 0) {
        unlink($image_path);
    }
}

header("Location: packages.php?deleted=success");
exit();

?>
