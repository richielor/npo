<?php
$conn = mysqli_connect("localhost", "root", "", "npo_db");

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>