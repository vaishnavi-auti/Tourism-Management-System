<?php

session_start();

include "../config/database.php";

// Check admin login
if (!isset($_SESSION['admin_id'])) {
    header("Location: contact-messages.php");
    exit();
}


if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_POST['csrf_token'] ?? "";
$message_id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($csrf_token) || !hash_equals($_SESSION['csrf_token'], $csrf_token) || $message_id === false || $message_id < 1) {
    header("Location: contact-messages.php?deleted=error");
    exit();
}

// Delete contact message
$sql = "DELETE FROM contact_messages WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $message_id
);


if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    header("Location: contact-messages.php?deleted=success");
    exit();

} else {

    mysqli_stmt_close($stmt);

    header("Location: contact-messages.php?deleted=error");
    exit();
}

?>
