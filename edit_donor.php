<?php
session_start();
require "db.php";

if (!isset($_SESSION["name"]) || $_SESSION["role"] != "admin") {
    die("Access denied. Admins only.");
}
$id = (int)($_GET["id"] ?? 0);   // which donor to edit
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name  = trim($_POST["name"]);
    $phone = trim($_POST["phone"]);
    $email = trim($_POST["email"]);

    if ($name == "" || $email == "" || !preg_match('/^[0-9]{10}$/', $phone)) {
        $error = "Fill all fields. Phone must be exactly 10 digits.";
    } else {
        $stmt = $conn->prepare("UPDATE donors SET name = ?, phone = ?, email = ? WHERE id = ?");
        $stmt->bind_param("sssi", $name, $phone, $email, $id);
        $stmt->execute();
        header("Location: donors.php");
        exit;
    }
}

// Load the donor's current details
$stmt = $conn->prepare("SELECT * FROM donors WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$d = $stmt->get_result()->fetch_assoc();
if (!$d) die("Donor not found.");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Edit Donor</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dash">
<header>
    <strong>Edit Donor</strong>
    <a href="donors.php">← Donors</a>
</header>
<p style="color:red;"><?php echo $error; ?></p>

<div class="box">
    <form method="post" class="row">
        <input type="text" name="name" value="<?php echo htmlspecialchars($d["name"]); ?>" required>
        <input type="tel" name="phone" value="<?php echo htmlspecialchars($d["phone"]); ?>" pattern="[0-9]{10}" maxlength="10" required>
        <input type="email" name="email" value="<?php echo htmlspecialchars($d["email"]); ?>" required>
        <button type="submit">Save Changes</button>
    </form>
</div>
</body>
</html>