<?php
session_start();
require "db.php";

if (!isset($_SESSION["name"])) {
    header("Location: login.php");
    exit;
}
if ($_SESSION["role"] != "admin") {
    die("Access denied. Admins only.");
}
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name     = trim($_POST["name"]);
    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $check->bind_param("s", $username);
    $check->execute();

    if ($name == "" || $username == "" || strlen($password) < 8) {
        $message = "Fill all fields. Password needs at least 8 characters.";
    } elseif ($check->get_result()->num_rows > 0) {
        $message = "That username is already taken.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (full_name, username, password, role) VALUES (?, ?, ?, 'staff')");
        $stmt->bind_param("sss", $name, $username, $hash);
        $stmt->execute();
        $message = "Staff account created.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Add Staff</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dash">
<header>
    <strong>Add Staff</strong>
    <a href="dashboard.php">← Dashboard</a>
</header>

<p><?php echo $message; ?></p>

<div class="box">
    <form method="post" class="row">
        <input type="text" name="name" placeholder="Full name" required>
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password (8+ characters)" minlength="8" required>
        <button type="submit">Create Staff</button>
    </form>
</div>
</body>
</html>