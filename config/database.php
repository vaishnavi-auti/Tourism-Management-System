<?php

$host = "localhost";
$username = "root";
$password = "";
$database = "tourism_management";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}

if (!mysqli_set_charset($conn, "utf8mb4")) {
    die("Database character set initialization failed: " . mysqli_error($conn));
}

?>