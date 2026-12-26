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

    $donor   = (int)$_POST["donor_id"];
    $amount  = (float)$_POST["amount"];
    $purpose = trim($_POST["purpose"]);
    $date    = $_POST["donated_on"];

    if ($donor == 0 || $amount <= 0 || $purpose == "" || $date == "") {
        $error = "Fill all fields. Amount must be more than 0.";
    } else {
        $stmt = $conn->prepare("INSERT INTO donations (donor_id, amount, purpose, donated_on) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("idss", $donor, $amount, $purpose, $date);
        $stmt->execute();
        header("Location: donations.php");
        exit;
    }
}

$donors = $conn->query("SELECT id, name FROM donors ORDER BY name");
// JOIN gets each donor's name from the donors table
$rows = $conn->query("SELECT donations.*, donors.name FROM donations JOIN donors ON donors.id = donations.donor_id ORDER BY donated_on DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Donations</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="dash">
<header>
    <strong>Donations</strong>
    <a href="dashboard.php">← Dashboard</a>
</header>
<p style="color:red;"><?php echo $error; ?></p>

<?php if ($isAdmin) { ?>
<div class="box">
    <form method="post" class="row">
        <select name="donor_id" required>
            <option value="">Choose donor</option>
            <?php foreach ($donors as $d) { ?>
                <option value="<?php echo $d["id"]; ?>"><?php echo htmlspecialchars($d["name"]); ?></option>
            <?php } ?>
        </select>
        <input type="number" name="amount" placeholder="Amount" step="0.01" min="0.01" required>
        <input type="text" name="purpose" placeholder="Purpose" required>
        <input type="date" name="donated_on" required>
        <button type="submit">Record</button>
    </form>
</div>
<?php } ?>

<div class="box">
    <table>
        <tr><th>Donor</th><th>Amount</th><th>Purpose</th><th>Date</th></tr>
        <?php foreach ($rows as $r) { ?>
        <tr>
            <td><?php echo htmlspecialchars($r["name"]); ?></td>
            <td><?php echo number_format($r["amount"], 2); ?></td>
            <td><?php echo htmlspecialchars($r["purpose"]); ?></td>
            <td><?php echo $r["donated_on"]; ?></td>
        </tr>
        <?php } ?>
    </table>
</div>
<script src="search.js"></script>
</body>
</html>