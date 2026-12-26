<?php
session_start();
require "db.php";

if (!isset($_SESSION["name"])) {
    header("Location: login.php");
    exit;
}
$isAdmin = ($_SESSION["role"] == "admin");
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!$isAdmin) die("Access denied. Admins only.");

    if (isset($_POST["delete_id"])) {
        // Volunteers on a Completed project can't be removed
        $stmt = $conn->prepare("DELETE FROM volunteers WHERE id = ? AND (project_id IS NULL OR project_id NOT IN (SELECT id FROM projects WHERE status = 'Completed'))");
        $stmt->bind_param("i", $_POST["delete_id"]);
        $stmt->execute();
    } else {
        $name    = trim($_POST["name"]);
        $phone   = trim($_POST["phone"]);
        $project = $_POST["project_id"] ?: null;   // may be left empty

        // Is the chosen project already completed?
        $check = $conn->prepare("SELECT id FROM projects WHERE id = ? AND status = 'Completed'");
        $check->bind_param("i", $project);
        $check->execute();

        if ($name == "" || !preg_match('/^[0-9]{10}$/', $phone)) {
            $error = "Enter a name and a 10-digit phone number.";
        } elseif ($check->get_result()->num_rows > 0) {
            $error = "That project is already completed.";
        } else {
            $stmt = $conn->prepare("INSERT INTO volunteers (name, phone, project_id) VALUES (?, ?, ?)");
            $stmt->bind_param("ssi", $name, $phone, $project);
            $stmt->execute();
        }
    }
    if ($error == "") {
        header("Location: volunteers.php");
        exit;
    }
}

$projects = $conn->query("SELECT id, name FROM projects WHERE status <> 'Completed'");
$rows = $conn->query("SELECT volunteers.*, projects.name AS project, projects.status FROM volunteers LEFT JOIN projects ON projects.id = volunteers.project_id ORDER BY volunteers.id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Volunteers</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dash">
<header>
    <strong>Volunteers</strong>
    <a href="dashboard.php">← Dashboard</a>
</header>
<p style="color:red;"><?php echo $error; ?></p>

<?php if ($isAdmin) { ?>
<div class="box">
    <form method="post" class="row">
        <input type="text" name="name" placeholder="Full name" required>
        <input type="tel" name="phone" placeholder="Phone (10 digits)" pattern="[0-9]{10}" maxlength="10" required>
        <select name="project_id">
            <option value="">No project yet</option>
            <?php foreach ($projects as $p) { ?>
                <option value="<?php echo $p["id"]; ?>"><?php echo htmlspecialchars($p["name"]); ?></option>
            <?php } ?>
        </select>
        <button type="submit">Add</button>
    </form>
</div>
<?php } ?>

<div class="box">
    <table>
        <tr><th>Name</th><th>Phone</th><th>Project</th><th></th></tr>
        <?php foreach ($rows as $v) { ?>
        <tr>
            <td><?php echo htmlspecialchars($v["name"]); ?></td>
            <td><?php echo htmlspecialchars($v["phone"]); ?></td>
            <td>
                <?php echo htmlspecialchars($v["project"] ?? "None"); ?>
                <?php if ($v["status"] == "Completed") { ?>
                    <small style="color:#007a5e;">✔ Completed</small>
                <?php } ?>
            </td>
            <td>
            <?php if ($isAdmin && $v["status"] != "Completed") { ?>
                <form method="post" onsubmit="return confirm('Remove this volunteer?');">
                    <input type="hidden" name="delete_id" value="<?php echo $v["id"]; ?>">
                    <button type="submit" class="delete">Delete</button>
                </form>
            <?php } ?>
            </td>
        </tr>
        <?php } ?>
    </table>
</div>
<script src="search.js"></script>
</body>
</html>