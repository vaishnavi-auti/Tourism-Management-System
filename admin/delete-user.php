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
$user_id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($csrf_token) || !hash_equals($_SESSION['csrf_token'], $csrf_token) || $user_id === false || $user_id < 1) {
    header("Location: users.php?deleted=error");
    exit();
}

// Delete user
$sql = "DELETE FROM users WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $user_id
);


if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    header("Location: users.php?deleted=success");
    exit();

} else {

    mysqli_stmt_close($stmt);

    header("Location: users.php?deleted=error");
    exit();
}

?>