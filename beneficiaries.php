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
        $stmt = $conn->prepare("DELETE FROM beneficiaries WHERE id = ? AND project_id NOT IN (SELECT id FROM projects WHERE status = 'Completed')");
        $stmt->bind_param("i", $_POST["delete_id"]);
        $stmt->execute();
    } else {
        $name     = trim($_POST["name"]);
        $location = trim($_POST["location"]);
        $support  = trim($_POST["support"]);
        $project  = (int)$_POST["project_id"];

        if ($name == "" || $location == "" || $support == "" || $project == 0) {
            $error = "Please fill in all the fields.";
        } else {
            // Saves only if the project is not completed
            $stmt = $conn->prepare("INSERT INTO beneficiaries (name, location, support, project_id) SELECT ?, ?, ?, id FROM projects WHERE id = ? AND status <> 'Completed'");
            $stmt->bind_param("sssi", $name, $location, $support, $project);
            $stmt->execute();
        }
    }
    if ($error == "") {
        header("Location: beneficiaries.php");
        exit;
    }
}

$projects = $conn->query("SELECT id, name FROM projects WHERE status <> 'Completed'");
$rows = $conn->query("SELECT beneficiaries.*, projects.name AS project, projects.status FROM beneficiaries JOIN projects ON projects.id = beneficiaries.project_id ORDER BY beneficiaries.id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Beneficiaries</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dash">
<header>
    <strong>Beneficiaries</strong>
    <a href="dashboard.php">← Dashboard</a>
</header>
<p style="color:red;"><?php echo $error; ?></p>

<?php if ($isAdmin) { ?>
<div class="box">
    <form method="post" class="row">
        <input type="text" name="name" placeholder="Full name or community" required>
        <input type="text" name="location" placeholder="Location" required>
        <input type="text" name="support" placeholder="Support received" required>
        <select name="project_id" required>
            <option value="">Choose project</option>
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
        <tr><th>Name</th><th>Location</th><th>Support</th><th>Project</th><th></th></tr>
        <?php foreach ($rows as $b) { ?>
        <tr>
            <td><?php echo htmlspecialchars($b["name"]); ?></td>
            <td><?php echo htmlspecialchars($b["location"]); ?></td>
            <td><?php echo htmlspecialchars($b["support"]); ?></td>
            <td>
                <?php echo htmlspecialchars($b["project"]); ?>
                <?php if ($b["status"] == "Completed") { ?>
                    <small style="color:#007a5e;">✔ Completed</small>
                <?php } ?>
            </td>
            <td>
            <?php if ($isAdmin && $b["status"] != "Completed") { ?>
                <form method="post" onsubmit="return confirm('Remove this beneficiary?');">
                    <input type="hidden" name="delete_id" value="<?php echo $b["id"]; ?>">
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