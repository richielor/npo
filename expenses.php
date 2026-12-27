<?php
session_start();
require "db.php";

if (!isset($_SESSION["name"])) {
    header("Location: login.php");
    exit;
}
$isAdmin = ($_SESSION["role"] == "admin");
$error = "";

// Money left = donations for the project minus its expenses
$balance = "(SELECT COALESCE(SUM(amount),0) FROM donations WHERE purpose = p.name) - (SELECT COALESCE(SUM(amount),0) FROM expenses WHERE project_id = p.id) - (SELECT COALESCE(SUM(amount),0) FROM transfers WHERE from_id = p.id) + (SELECT COALESCE(SUM(amount),0) FROM transfers WHERE to_id = p.id)";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!$isAdmin) die("Access denied. Admins only.");

    if (isset($_POST["delete_id"])) {
        $stmt = $conn->prepare("DELETE FROM expenses WHERE id = ? AND project_id NOT IN (SELECT id FROM projects WHERE status = 'Completed')");
        $stmt->bind_param("i", $_POST["delete_id"]);
        $stmt->execute();
    } else {
        $project     = (int)$_POST["project_id"];
        $description = trim($_POST["description"]);
        $amount      = (float)$_POST["amount"];
        $date        = $_POST["spent_on"];

        if ($project == 0 || $description == "" || $amount <= 0 || $date == "") {
            $error = "Fill all fields. Amount must be more than 0.";
        } else {
            // Saves only if not Completed and there is enough money
            $stmt = $conn->prepare("INSERT INTO expenses (project_id, description, amount, spent_on) SELECT p.id, ?, ?, ? FROM projects p WHERE p.id = ? AND p.status <> 'Completed' AND CAST(? AS DECIMAL(10,2)) <= $balance");
            $stmt->bind_param("sdsid", $description, $amount, $date, $project, $amount);
            $stmt->execute();
            if ($stmt->affected_rows == 0) $error = "Not saved: not enough money left, or the project is completed.";
        }
    }
    if ($error == "") {
        header("Location: expenses.php");
        exit;
    }
}

$projects = $conn->query("SELECT p.id, p.name, $balance AS money_left FROM projects p WHERE p.status <> 'Completed'");
$rows = $conn->query("SELECT expenses.*, projects.name AS project, projects.status FROM expenses JOIN projects ON projects.id = expenses.project_id ORDER BY spent_on DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Expenses</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dash">
<header>
    <strong>Expenses</strong>
    <a href="dashboard.php">← Dashboard</a>
</header>
<p style="color:red;"><?php echo $error; ?></p>

<?php if ($isAdmin) { ?>
<div class="box">
    <form method="post" class="row">
        <select name="project_id" required>
            <option value="">Choose project</option>
            <?php foreach ($projects as $p) { ?>
                <option value="<?php echo $p["id"]; ?>"><?php echo htmlspecialchars($p["name"]) . " (left: " . number_format($p["money_left"], 2) . ")"; ?></option>
            <?php } ?>
        </select>
        <input type="text" name="description" placeholder="What was it spent on?" required>
        <input type="number" name="amount" placeholder="Amount" step="0.01" min="0.01" required>
        <input type="date" name="spent_on" required>
        <button type="submit">Record</button>
    </form>
</div>
<?php } ?>

<div class="box">
    <table>
        <tr><th>Project</th><th>Spent on</th><th>Amount</th><th>Date</th><th></th></tr>
        <?php foreach ($rows as $e) { ?>
        <tr>
            <td>
                <?php echo htmlspecialchars($e["project"]); ?>
                <?php if ($e["status"] == "Completed") { ?>
                    <small style="color:#007a5e;">✔ Completed</small>
                <?php } ?>
            </td>
            <td><?php echo htmlspecialchars($e["description"]); ?></td>
            <td><?php echo number_format($e["amount"], 2); ?></td>
            <td><?php echo $e["spent_on"]; ?></td>
            <td>
            <?php if ($isAdmin && $e["status"] != "Completed") { ?>
                <form method="post" onsubmit="return confirm('Delete this expense?');">
                    <input type="hidden" name="delete_id" value="<?php echo $e["id"]; ?>">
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