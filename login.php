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
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login">
    <div class="box">
        <h1>🤝</h1>
        <h2>NPO Management System</h2>
        <p style="color:red;"><?php echo $error; ?></p>

        <form method="post">
            <input type="text" name="username" placeholder="Username" required autofocus>
            <input type="password" name="password" id="password" placeholder="Password" required>
            <label>
                <input type="checkbox" onclick="document.getElementById('password').type = this.checked ? 'text' : 'password';">
                Show password
            </label>
            <button type="submit">Login</button>
        </form>
    </div>
</body>
</html>