<?php
session_start();
require "db.php";

if (!isset($_SESSION["name"])) {
    header("Location: login.php");
    exit;
}

// Dates from the filter; empty means "all time"
$from = $_GET["from"] ?? "";
$to   = $_GET["to"] ?? "";
$start = $from ?: "1000-01-01";
$end   = $to ?: "9999-12-31";

$sql = "SELECT d.purpose, p.status,
    SUM(CASE WHEN d.donated_on BETWEEN ? AND ? THEN d.amount ELSE 0 END) AS donated,
    (SELECT COALESCE(SUM(amount),0) FROM expenses WHERE project_id = p.id AND spent_on BETWEEN ? AND ?) AS spent,
    (SELECT COALESCE(SUM(amount),0) FROM transfers WHERE to_id = p.id AND moved_on BETWEEN ? AND ?) AS money_in,
    (SELECT COALESCE(SUM(amount),0) FROM transfers WHERE from_id = p.id AND moved_on BETWEEN ? AND ?) AS money_out
  FROM donations d LEFT JOIN projects p ON p.name = d.purpose
  GROUP BY d.purpose, p.id, p.status
  ORDER BY d.purpose";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ssssssss", $start, $end, $start, $end, $start, $end, $start, $end);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$totalDonated = array_sum(array_column($rows, "donated"));
$totalSpent   = array_sum(array_column($rows, "spent"));
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Reports</title>
    <link rel="stylesheet" href="style.css">
    <style>
        @media print { form, header a, input, button { display: none; } }
    </style>
</head>
<body class="dash">
<header>
    <strong>Reports</strong>
    <a href="dashboard.php">← Dashboard</a>
</header>

<div class="box">
    <form method="get" class="row">
        <label>From <input type="date" name="from" value="<?php echo htmlspecialchars($from); ?>"></label>
        <label>To <input type="date" name="to" value="<?php echo htmlspecialchars($to); ?>"></label>
        <button type="submit">Show</button>
        <button type="button" onclick="window.print()">Print</button>
    </form>
</div>

<div class="box">
    <p><b>Period:</b>
    <?php echo htmlspecialchars($from ?: "Beginning"); ?>
    to
    <?php echo htmlspecialchars($to ?: "Today"); ?>
    </p>
    <p><b>Total donated:</b> <?php echo number_format($totalDonated, 2); ?> |
       <b>Total spent:</b> <?php echo number_format($totalSpent, 2); ?> |
       <b>Difference:</b> <?php echo number_format($totalDonated - $totalSpent, 2); ?></p>

    <table>
        <tr><th>Project</th><th>Status</th><th>Donated</th><th>Spent</th><th>Moved in</th><th>Moved out</th><th>Net</th></tr>
        <?php foreach ($rows as $r) { ?>
        <tr>
            <td><?php echo htmlspecialchars($r["purpose"]); ?></td>
            <td><?php echo $r["status"] ?? "Not a project yet"; ?></td>
            <td><?php echo number_format($r["donated"], 2); ?></td>
            <td><?php echo number_format($r["spent"], 2); ?></td>
            <td><?php echo number_format($r["money_in"], 2); ?></td>
            <td><?php echo number_format($r["money_out"], 2); ?></td>
            <td><?php echo number_format($r["donated"] - $r["spent"] + $r["money_in"] - $r["money_out"], 2); ?></td>
        </tr>
        <?php } ?>
    </table>
</div>
<script src="search.js"></script>
</body>
</html>