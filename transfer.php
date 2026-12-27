<?php
session_start();
require "db.php";

if (!isset($_SESSION["name"])) {
    header("Location: login.php");
    exit;
}
$isAdmin = ($_SESSION["role"] == "admin");
$error = "";

$balance = "(SELECT COALESCE(SUM(amount),0) FROM donations WHERE purpose = p.name) - (SELECT COALESCE(SUM(amount),0) FROM expenses WHERE project_id = p.id) - (SELECT COALESCE(SUM(amount),0) FROM transfers WHERE from_id = p.id) + (SELECT COALESCE(SUM(amount),0) FROM transfers WHERE to_id = p.id)";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!$isAdmin) die("Access denied. Admins only.");
    $from = (int)$_POST["from_id"];
    $to   = (int)$_POST["to_id"];

    // Money left in the completed project
    $stmt = $conn->prepare("SELECT $balance AS money_left FROM projects p WHERE p.id = ? AND p.status = 'Completed'");
    $stmt->bind_param("i", $from);
    $stmt->execute();
    $source = $stmt->get_result()->fetch_assoc();

    // The receiving project must be unfinished
    $stmt = $conn->prepare("SELECT id FROM projects WHERE id = ? AND status <> 'Completed'");
    $stmt->bind_param("i", $to);
    $stmt->execute();
    $target = $stmt->get_result()->fetch_assoc();

    if ($source && $target && $source["money_left"] > 0) {
        $stmt = $conn->prepare("INSERT INTO transfers (from_id, to_id, amount, moved_on) VALUES (?, ?, ?, CURDATE())");
        $stmt->bind_param("iis", $from, $to, $source["money_left"]);
        $stmt->execute();
        header("Location: transfer.php");
        exit;
    }
    $error = "Transfer not possible. Check both projects.";
}

$sources = $conn->query("SELECT p.id, p.name, $balance AS money_left FROM projects p WHERE p.status = 'Completed' HAVING money_left > 0");
$targets = $conn->query("SELECT id, name FROM projects WHERE status <> 'Completed'");
$rows = $conn->query("SELECT t.*, a.name AS from_name, b.name AS to_name FROM transfers t JOIN projects a ON a.id = t.from_id JOIN projects b ON b.id = t.to_id ORDER BY t.id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Transfers</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dash">
<header>
    <strong>Transfers</strong>
    <a href="dashboard.php">← Dashboard</a>
</header>
<p style="color:red;"><?php echo $error; ?></p>

<?php if ($isAdmin) { ?>
<div class="box">
    <form method="post" class="row" onsubmit="return confirm('Move all the leftover money? This cannot be undone.');">
        <select name="from_id" required>
            <option value="">From completed project</option>
            <?php foreach ($sources as $s) { ?>
                <option value="<?php echo $s["id"]; ?>"><?php echo htmlspecialchars($s["name"]) . " (left: " . number_format($s["money_left"], 2) . ")"; ?></option>
            <?php } ?>
        </select>
        <select name="to_id" required>
            <option value="">To unfinished project</option>
            <?php foreach ($targets as $t) { ?>
                <option value="<?php echo $t["id"]; ?>"><?php echo htmlspecialchars($t["name"]); ?></option>
            <?php } ?>
        </select>
        <button type="submit">Transfer</button>
    </form>
</div>
<?php } ?>

<div class="box">
    <table>
        <tr><th>From</th><th>To</th><th>Amount</th><th>Date</th></tr>
        <?php foreach ($rows as $r) { ?>
        <tr>
            <td><?php echo htmlspecialchars($r["from_name"]); ?></td>
            <td><?php echo htmlspecialchars($r["to_name"]); ?></td>
            <td><?php echo number_format($r["amount"], 2); ?></td>
            <td><?php echo $r["moved_on"]; ?></td>
        </tr>
        <?php } ?>
    </table>
</div>
<script src="search.js"></script>
</body>
</html>