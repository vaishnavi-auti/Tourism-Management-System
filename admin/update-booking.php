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
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($csrf_token) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
    header("Location: bookings.php?updated=error");
    exit();
}

$booking_id = filter_var($_POST['booking_id'] ?? null, FILTER_VALIDATE_INT);
$action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : "";
$admin_note = isset($_POST['admin_note']) && is_string($_POST['admin_note']) ? trim($_POST['admin_note']) : "";

if ($booking_id === false || $booking_id < 1 || strlen($admin_note) > 2000) {
    header("Location: bookings.php?updated=error");
    exit();
}

mysqli_begin_transaction($conn);
$lock_stmt = mysqli_prepare($conn, "SELECT status FROM bookings WHERE id = ? FOR UPDATE");
mysqli_stmt_bind_param($lock_stmt, "i", $booking_id);
mysqli_stmt_execute($lock_stmt);
$booking_result = mysqli_stmt_get_result($lock_stmt);
$booking = $booking_result ? mysqli_fetch_assoc($booking_result) : null;
mysqli_stmt_close($lock_stmt);

$transitions = array(
    'pending' => array(
        'confirm' => 'confirmed',
        'reject' => 'rejected'
    ),
    'confirmed' => array(
        'complete' => 'completed'
    ),
    'cancellation_requested' => array(
        'approve_cancellation' => 'cancelled',
        'deny_cancellation' => 'confirmed'
    )
);

$current_status = $booking['status'] ?? "";
$new_status = $transitions[$current_status][$action] ?? null;
$note_required = $action === 'reject' || $action === 'deny_cancellation';

if (!$booking || $new_status === null || ($note_required && $admin_note === "")) {
    mysqli_rollback($conn);
    header("Location: view-booking.php?id=" . (int)$booking_id . "&updated=invalid");
    exit();
}

$update_stmt = mysqli_prepare(
    $conn,
    "UPDATE bookings SET status = ?, admin_note = ?, status_updated_at = CURRENT_TIMESTAMP WHERE id = ?"
);
mysqli_stmt_bind_param($update_stmt, "ssi", $new_status, $admin_note, $booking_id);
$updated = mysqli_stmt_execute($update_stmt);
mysqli_stmt_close($update_stmt);

if ($updated) {
    $admin_id = (int)$_SESSION['admin_id'];
    $history_stmt = mysqli_prepare(
        $conn,
        "INSERT INTO booking_status_history (booking_id, old_status, new_status, changed_by, changed_by_id, note)
         VALUES (?, ?, ?, 'admin', ?, ?)"
    );
    mysqli_stmt_bind_param($history_stmt, "issis", $booking_id, $current_status, $new_status, $admin_id, $admin_note);
    $history_saved = mysqli_stmt_execute($history_stmt);
    mysqli_stmt_close($history_stmt);

    if ($history_saved) {
        mysqli_commit($conn);
        header("Location: view-booking.php?id=" . (int)$booking_id . "&updated=success");
        exit();
    }
}

mysqli_rollback($conn);
error_log("Booking status update failed for booking #" . (int)$booking_id . ": " . mysqli_error($conn));
header("Location: view-booking.php?id=" . (int)$booking_id . "&updated=error");
exit();

?>
