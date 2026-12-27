<?php
session_start();
require "db.php";

if (!isset($_SESSION["id"])) {
    header("Location: login.php");
    exit;
}
$id = $_SESSION["id"];
$message = "";
$color = "red";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $current = $_POST["current"];
    $new     = $_POST["new"];
    $confirm = $_POST["confirm"];

    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (!$user || !password_verify($current, $user["password"])) {
        $message = "Your current password is wrong.";
    } elseif (strlen($new) < 8) {
        $message = "The new password needs at least 8 characters.";
    } elseif ($new != $confirm) {
        $message = "The new passwords don't match.";
    } elseif ($new == $current) {
        $message = "Choose a password different from the current one.";
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hash, $id);
        $stmt->execute();
        $message = "Password changed.";
        $color = "green";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Change Password</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dash">
<header>
    <strong>Change Password</strong>
    <a href="dashboard.php">← Dashboard</a>
</header>

<p style="color:<?php echo $color; ?>;"><?php echo $message; ?></p>

<div class="box">
    <form method="post" class="row">
        <input type="password" name="current" placeholder="Current password" required>
        <input type="password" name="new" placeholder="New password (8+ characters)" minlength="8" required>
        <input type="password" name="confirm" placeholder="Confirm new password" minlength="8" required>
        <button type="submit">Change Password</button>
    </form>
</div>
</body>
</html>