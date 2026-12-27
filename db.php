<?php
$conn = mysqli_connect("localhost", "root", "", "npo_db");

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Log out anyone whose account no longer exists
if (isset($_SESSION["id"])) {
    $found = $conn->query("SELECT id FROM users WHERE id = " . (int)$_SESSION["id"]);
    if ($found->num_rows == 0) {
        session_destroy();
        header("Location: login.php");
        exit;
    }
}