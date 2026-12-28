<?php
session_start();
require "db.php";

if (!isset($_SESSION["id"])) {
    header("Location: login.php");
    exit;
}
$id = $_SESSION["id"];
$isAdmin = ($_SESSION["role"] == "admin");
$error = "";

$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Save an uploaded photo (JPG or PNG, up to 2MB)
if (isset($_FILES["photo"]) && $_FILES["photo"]["error"] == 0) {
    $info = getimagesize($_FILES["photo"]["tmp_name"]);
    $types = ["image/jpeg" => "jpg", "image/png" => "png"];

    if ($info && isset($types[$info["mime"]]) && $_FILES["photo"]["size"] <= 2000000) {
        if (!is_dir("uploads")) mkdir("uploads");
        $path = "uploads/user" . $id . "_" . time() . "." . $types[$info["mime"]];

        if (move_uploaded_file($_FILES["photo"]["tmp_name"], $path)) {
            $stmt = $conn->prepare("UPDATE users SET photo = ? WHERE id = ?");
            $stmt->bind_param("si", $path, $id);
            $stmt->execute();
            header("Location: dashboard.php");
            exit;
        }
    }
    $error = "Please choose a JPG or PNG under 2MB.";
}

$totalDonors = $conn->query("SELECT COUNT(*) FROM donors")->fetch_row()[0];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dash">
<header>
    <strong>NPO Management System</strong>
    <div class="right">
        <form method="post" enctype="multipart/form-data">
            <label class="avatar" title="Change photo">
                <?php if ($user["photo"]) { ?>
                    <img src="<?php echo htmlspecialchars($user["photo"]); ?>" alt="Profile">
                <?php } else { echo "👤"; } ?>
                <input type="file" name="photo" accept="image/jpeg,image/png" onchange="this.form.submit()" hidden>
            </label>
        </form>

        <details>
            <summary>☰</summary>
            <div class="menu">
                <p><b><?php echo htmlspecialchars($user["full_name"]); ?></b></p>
                <p>Username: <?php echo htmlspecialchars($user["username"]); ?></p>
                <p>Role: <?php echo ucfirst($user["role"]); ?></p>
                <p>Joined: <?php echo date("d M Y", strtotime($user["created_at"])); ?></p>
                <a href="logout.php">Logout</a>
                <p><a href="password.php" style="background:#007a5e;">Change password</a></p>
            </div>
        </details>
    </div>
</header>

<h2>Welcome, <?php echo htmlspecialchars($user["full_name"]); ?>!</h2>
<p style="color:red;"><?php echo $error; ?></p>

<?php
// Gets a single number from the database
function total($conn, $sql) {
    return $conn->query($sql)->fetch_row()[0] ?? 0;
}
$donated = total($conn, "SELECT SUM(amount) FROM donations");
$spent   = total($conn, "SELECT SUM(amount) FROM expenses");
?>
<div class="box stats">
    <div><b><?php echo number_format($donated, 2); ?></b>Donated</div>
    <div><b><?php echo number_format($spent, 2); ?></b>Spent</div>
    <div><b><?php echo number_format($donated - $spent, 2); ?></b>Available</div>
    <div><b><?php echo total($conn, "SELECT COUNT(*) FROM projects"); ?></b>Projects</div>
    <div><b><?php echo total($conn, "SELECT COUNT(*) FROM volunteers"); ?></b>Volunteers</div>
    <div><b><?php echo total($conn, "SELECT COUNT(*) FROM beneficiaries"); ?></b>Beneficiaries</div>
</div>

<div class="cards">
    <div class="card">
        <div class="inner">
            <div class="face"><h1><?php echo $totalDonors; ?></h1>Total Donors</div>
            <div class="face back">Registered donors</div>
        </div>
    </div>

    <a class="card" href="donors.php">
        <div class="inner">
            <div class="face"><h1>🤝</h1><?php echo $isAdmin ? "Add Donor" : "View Donors"; ?></div>
            <div class="face back">Click to open</div>
        </div>
    </a>
    <a class="card" href="donations.php">
    <div class="inner">
        <div class="face"><h1>💰</h1>Donations</div>
        <div class="face back">Click to open</div>
    </div>
    </a>
    <a class="card" href="projects.php">
    <div class="inner">
        <div class="face"><h1>📁</h1>Projects</div>
        <div class="face back">Click to open</div>
    </div>
    </a>
    <a class="card" href="volunteers.php">
    <div class="inner">
        <div class="face"><h1>🙋</h1>Volunteers</div>
        <div class="face back">Click to open</div>
    </div>
    </a>
    <a class="card" href="beneficiaries.php">
    <div class="inner">
        <div class="face"><h1>👨‍👩‍👧</h1>Beneficiaries</div>
        <div class="face back">Click to open</div>
    </div>
    </a>
    <a class="card" href="expenses.php">
    <div class="inner">
        <div class="face"><h1>🧾</h1>Expenses</div>
        <div class="face back">Click to open</div>
    </div>
    </a>
    <a class="card" href="transfer.php">
    <div class="inner">
        <div class="face"><h1>🔁</h1>Transfers</div>
        <div class="face back">Click to open</div>
    </div>
    </a>
    <a class="card" href="reports.php">
    <div class="inner">
        <div class="face"><h1>📊</h1>Reports</div>
        <div class="face back">Click to open</div>
    </div>
    </a>
    <?php if ($isAdmin) { ?>
    <a class="card" href="staff.php">
        <div class="inner">
            <div class="face"><h1>🧑‍💼</h1>Add Staff</div>
            <div class="face back">Click to open</div>
        </div>
    </a>
    <?php } ?>
</div>
</body>
</html>