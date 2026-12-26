<?php
session_start();
require "db.php";

// Must be logged in
if (!isset($_SESSION["name"])) {
    header("Location: login.php");
    exit;
}
$isAdmin = ($_SESSION["role"] == "admin");
$error = "";

// Adding and deleting (admin only)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!$isAdmin) {
        die("Access denied. Admins only.");
    }

    if (isset($_POST["delete_id"])) {
        $stmt = $conn->prepare("DELETE FROM donors WHERE id = ?");
        $stmt->bind_param("i", $_POST["delete_id"]);
        try {
        $stmt->execute();
     } catch (mysqli_sql_exception $e) {
        die("This donor has donations and can't be deleted. <a href='donors.php'>Back</a>");
     }

        header("Location: donors.php");
        exit;
    }

    $name  = trim($_POST["name"]);
    $phone = trim($_POST["phone"]);
    $email = trim($_POST["email"]);

    if ($name == "" || $phone == "" || $email == "") {
        $error = "Please fill in all the fields.";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error = "Phone number must be exactly 10 digits.";
    } else {
        $stmt = $conn->prepare("INSERT INTO donors (name, phone, email) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $phone, $email);
        $stmt->execute();
        header("Location: donors.php");
        exit;
    }
}

// Search (an empty search shows everyone)
$search = trim($_GET["search"] ?? "");
$like = "%" . $search . "%";
$stmt = $conn->prepare("SELECT * FROM donors WHERE name LIKE ? OR phone LIKE ? ORDER BY id DESC");
$stmt->bind_param("ss", $like, $like);
$stmt->execute();
$donors = $stmt->get_result();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Donors</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dash">
<header>
    <strong>Donors</strong>
    <a href="dashboard.php">← Dashboard</a>
</header>
<p style="color:red;"><?php echo $error; ?></p>

<?php if ($isAdmin) { ?>
<div class="box">
    <h3>Add Donor</h3>
    <form method="post" class="row">
        <input type="text" name="name" placeholder="Full name" required>
        <input type="tel" name="phone" placeholder="Phone (10 digits)" pattern="[0-9]{10}" maxlength="10" title="Enter exactly 10 digits" required>
        <input type="email" name="email" placeholder="Email" required>
        <button type="submit">Add</button>
    </form>
</div>
<?php } ?>

<div class="box">
    <form method="get" class="row">
        <input type="text" name="search" placeholder="Search name or phone" value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit">Search</button>
    </form>

    <table>
        <tr><th>Name</th><th>Phone</th><th>Email</th><?php if ($isAdmin) echo "<th>Action</th>"; ?></tr>
        <?php foreach ($donors as $d) { ?>
        <tr>
            <td><?php echo htmlspecialchars($d["name"]); ?></td>
            <td><?php echo htmlspecialchars($d["phone"]); ?></td>
            <td><?php echo htmlspecialchars($d["email"]); ?></td>
            <?php if ($isAdmin) { ?>
            <td>
                <a href="edit_donor.php?id=<?php echo $d["id"]; ?>">Edit</a>
                <form method="post" onsubmit="return confirm('Delete this donor?');">
                    <input type="hidden" name="delete_id" value="<?php echo $d["id"]; ?>">
                    <button type="submit" class="delete">Delete</button>
                </form>
            </td>
            <?php } ?>
        </tr>
        <?php } ?>
    </table>
</div>
</body>
</html>