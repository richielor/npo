<?php
session_start();
require "db.php";
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $_POST["username"]);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($_POST["password"], $user["password"])) {
        session_regenerate_id(true);
        $_SESSION["id"] = $user["id"];
        $_SESSION["name"] = $user["full_name"];
        $_SESSION["role"] = $user["role"];
        header("Location: dashboard.php");
        exit;
    }
    $error = "Wrong username or password";
}
?>
<link rel="stylesheet" href="style.css">
<h2>Non-Profit Organization Management System Login</h2>
<p style="color:red;"><?php echo $error; ?></p>
<form method="post">
    <input type="text" name="username" placeholder="Enter Your Username" required><br><br>
    <input type="password" name="password" placeholder="Enter Your Password" required><br><br>
    <button type="submit">Login</button>
</form>