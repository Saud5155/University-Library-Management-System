
<?php
session_start();

if (!isset($_SESSION['userId']) || ($_SESSION['role'] ?? '') !== 'borrower') {
    header("Location: index.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "library_system");
$conn->set_charset("utf8mb4");

$userId = (int) $_SESSION['userId'];

$stmt = $conn->prepare("
    SELECT f.fineId, b.title, f.amount,
           f.fineDate, f.status
    FROM fine f
    JOIN borrowrecord r ON f.recordId = r.recordId
    JOIN borrower br ON r.borrowerId = br.borrowerId
    JOIN bookcopy bc ON r.copyId = bc.copyId
    JOIN book b ON bc.bookId = b.bookId
    WHERE br.userId = ?
    ORDER BY f.fineDate DESC
");

$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$fines = [];
$total = 0;
$paid = 0;
$unpaid = 0;

while ($row = $result->fetch_assoc()) {
    $fines[] = $row;
    $total += $row['amount'];

    if ($row['status'] === 'Paid') {
        $paid += $row['amount'];
    } elseif ($row['status'] === 'Unpaid') {
        $unpaid += $row['amount'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Fines</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f6f9;
}

.sidebar {
    width: 250px;
    height: 100vh;
    position: fixed;
    background: #102c4c;
    color: white;
    padding: 25px;
}

.sidebar a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 15px 0;
    border-bottom: 1px solid #ffffff25;
}

.sidebar a.active {
    color: #93c5fd;
}

.main {
    margin-left: 250px;
    padding: 35px;
}

h1 {
    color: #102c4c;
}

.cards {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin: 25px 0;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    border-left: 5px solid #102c4c;
    box-shadow: 0 2px 8px #00000010;
}

.card h3 {
    color: #102c4c;
}

.amount {
    font-size: 25px;
    font-weight: bold;
}

.paid {
    color: #16a34a;
}

.unpaid {
    color: #dc2626;
}

table {
    width: 100%;
    background: white;
    border-collapse: collapse;
    margin-top: 25px;
}

th, td {
    padding: 18px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

th {
    background: #102c4c;
    color: white;
}
</style>
</head>

<body>

<div class="sidebar">
    <h2>📚 University Library</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="search_books.php">Search Books</a>
    <a href="my_borrowed_books.php">My Borrowed Books</a>
    <a href="my_reservations.php">My Reservations</a>
    <a class="active" href="my_fines.php">My Fines</a>
</div>

<div class="main">

<h1>My Fines</h1>
<p>View your library fines and payment status.</p>

<div class="cards">

    <div class="card">
        <h3>Total Fines</h3>
        <p class="amount">
            <?= number_format($total, 2) ?> SAR
        </p>
    </div>

    <div class="card">
        <h3>Paid Fines</h3>
        <p class="amount paid">
            <?= number_format($paid, 2) ?> SAR
        </p>
    </div>

    <div class="card">
        <h3>Unpaid Fines</h3>
        <p class="amount unpaid">
            <?= number_format($unpaid, 2) ?> SAR
        </p>
    </div>

</div>

<table>
<tr>
    <th>Fine ID</th>
    <th>Book Title</th>
    <th>Amount</th>
    <th>Fine Date</th>
    <th>Status</th>
</tr>

<?php if (empty($fines)): ?>
<tr>
    <td colspan="5">No fines found.</td>
</tr>
<?php endif; ?>

<?php foreach ($fines as $row): ?>

<tr>
    <td><?= htmlspecialchars($row['fineId']) ?></td>
    <td><?= htmlspecialchars($row['title']) ?></td>
    <td><?= number_format($row['amount'], 2) ?> SAR</td>
    <td><?= htmlspecialchars($row['fineDate']) ?></td>

    <td class="<?= $row['status'] === 'Paid' ? 'paid' : ($row['status'] === 'Unpaid' ? 'unpaid' : '') ?>">
        <?= htmlspecialchars($row['status']) ?>
    </td>
</tr>

<?php endforeach; ?>

</table>
</div>

</body>
</html>
