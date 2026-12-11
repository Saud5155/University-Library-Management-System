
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
    SELECT r.recordId, b.title, b.author,
           r.borrowDate, r.dueDate,
           r.returnDate, r.status
    FROM borrowrecord r
    JOIN borrower br ON r.borrowerId = br.borrowerId
    JOIN bookcopy bc ON r.copyId = bc.copyId
    JOIN book b ON bc.bookId = b.bookId
    WHERE br.userId = ?
    ORDER BY r.borrowDate DESC
");

$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Borrowed Books</title>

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

.status {
    font-weight: bold;
    color: #2563eb;
}

.overdue {
    color: #dc2626;
}

.returned {
    color: #16a34a;
}
</style>
</head>

<body>

<div class="sidebar">
    <h2>📚 University Library</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="search_books.php">Search Books</a>
    <a class="active" href="my_borrowed_books.php">My Borrowed Books</a>
    <a href="my_reservations.php">My Reservations</a>
    <a href="my_fines.php">My Fines</a>
</div>

<div class="main">

<h1>My Borrowed Books</h1>
<p>View your borrowed books and return dates.</p>

<table>
<tr>
    <th>Record ID</th>
    <th>Book Title</th>
    <th>Author</th>
    <th>Borrow Date</th>
    <th>Due Date</th>
    <th>Return Date</th>
    <th>Status</th>
</tr>

<?php if ($result->num_rows === 0): ?>
<tr>
    <td colspan="7">No borrowed books found.</td>
</tr>
<?php endif; ?>

<?php while ($row = $result->fetch_assoc()): ?>

<?php
$status = $row['status'];
$class = "status";

if ($status === "Returned") {
    $class = "status returned";
} elseif ($status === "Overdue" ||
    ($status === "Borrowed" &&
    empty($row['returnDate']) &&
    $row['dueDate'] < date("Y-m-d"))) {
    $status = "Overdue";
    $class = "status overdue";
}
?>

<tr>
    <td><?= htmlspecialchars($row['recordId']) ?></td>
    <td><?= htmlspecialchars($row['title']) ?></td>
    <td><?= htmlspecialchars($row['author']) ?></td>
    <td><?= htmlspecialchars($row['borrowDate']) ?></td>
    <td><?= htmlspecialchars($row['dueDate']) ?></td>
    <td><?= htmlspecialchars($row['returnDate'] ?? '—') ?></td>
    <td class="<?= $class ?>">
        <?= htmlspecialchars($status) ?>
    </td>
</tr>

<?php endwhile; ?>

</table>
</div>

</body>
</html>
