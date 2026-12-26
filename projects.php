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

    if (isset($_POST["status"])) {
        // A Completed project can no longer be changed
        if ($_POST["status"] == "Ongoing" || $_POST["status"] == "Completed") {
            $stmt = $conn->prepare("UPDATE projects SET status = ? WHERE id = ? AND status <> 'Completed'");
            $stmt->bind_param("si", $_POST["status"], $_POST["id"]);
            $stmt->execute();
        }
    } else {
        $start = $_POST["start_date"];
        $end   = $_POST["end_date"];

        if ($start == "" || $end == "" || $end < $start) {
            $error = "Enter both dates. The end date can't be before the start date.";
        } elseif (isset($_POST["id"])) {   // change dates, unless Completed
            $stmt = $conn->prepare("UPDATE projects SET start_date = ?, end_date = ? WHERE id = ? AND status <> 'Completed'");
            $stmt->bind_param("ssi", $start, $end, $_POST["id"]);
            $stmt->execute();
        } else {                           // add, only if donations exist for it
            $stmt = $conn->prepare("INSERT IGNORE INTO projects (name, start_date, end_date) SELECT purpose, ?, ? FROM donations WHERE purpose = ? LIMIT 1");
            $stmt->bind_param("sss", $start, $end, $_POST["name"]);
            $stmt->execute();
        }
    }
    if ($error == "") {
        header("Location: projects.php");
        exit;
    }
}

$options = $conn->query("SELECT purpose, SUM(amount) AS total FROM donations WHERE purpose NOT IN (SELECT name FROM projects) GROUP BY purpose");
$rows = $conn->query("SELECT *, (SELECT SUM(amount) FROM donations WHERE purpose = projects.name) AS money FROM projects ORDER BY id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Projects</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dash">
<header>
    <strong>Projects</strong>
    <a href="dashboard.php">← Dashboard</a>
</header>
<p style="color:red;"><?php echo $error; ?></p>

<?php if ($isAdmin) { ?>
<div class="box">
    <form method="post" class="row">
        <select name="name" required>
            <option value="">Choose donated project</option>
            <?php foreach ($options as $o) { ?>
                <option value="<?php echo htmlspecialchars($o["purpose"]); ?>">
                    <?php echo htmlspecialchars($o["purpose"]) . " - " . number_format($o["total"], 2); ?>
                </option>
            <?php } ?>
        </select>
        <label>Start <input type="date" name="start_date" required></label>
        <label>End <input type="date" name="end_date" required></label>
        <button type="submit">Add Project</button>
    </form>
</div>
<?php } ?>

<div class="box">
    <table>
        <tr><th>Project</th><th>Money</th><th>Start</th><th>End</th><th></th><th>Status</th></tr>
        <?php foreach ($rows as $p) {
            $canEdit = $isAdmin && $p["status"] != "Completed";
            $form = "dates" . $p["id"];
        ?>
        <tr>
            <td><?php echo htmlspecialchars($p["name"]); ?></td>
            <td><?php echo number_format($p["money"] ?? 0, 2); ?></td>

            <?php if ($canEdit) { ?>
                <td><input type="date" name="start_date" form="<?php echo $form; ?>" value="<?php echo $p["start_date"]; ?>" required></td>
                <td><input type="date" name="end_date" form="<?php echo $form; ?>" value="<?php echo $p["end_date"]; ?>" required></td>
                <td>
                    <form method="post" id="<?php echo $form; ?>">
                        <input type="hidden" name="id" value="<?php echo $p["id"]; ?>">
                        <button type="submit">Save dates</button>
                    </form>
                </td>
            <?php } else { ?>
                <td><?php echo $p["start_date"]; ?></td>
                <td><?php echo $p["end_date"]; ?></td>
                <td></td>
            <?php } ?>

            <td>
            <?php if ($canEdit) { ?>
                <form method="post" onsubmit="return this.status.value != 'Completed' || confirm('Once Completed, this cannot be changed. Save?');">
                    <input type="hidden" name="id" value="<?php echo $p["id"]; ?>">
                    <select name="status">
                        <?php if ($p["status"] == "Planned") echo "<option>Planned</option>"; ?>
                        <option <?php if ($p["status"] == "Ongoing") echo "selected"; ?>>Ongoing</option>
                        <option>Completed</option>
                    </select>
                    <button type="submit">Save</button>
                </form>
            <?php } else { echo $p["status"]; } ?>
            </td>
        </tr>
        <?php } ?>
    </table>
</div>
<script src="search.js"></script>
</body>
</html>