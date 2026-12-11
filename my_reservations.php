
<?php
session_start();

if (!isset($_SESSION['userId']) || $_SESSION['role'] !== 'borrower') {
    header("Location: index.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "library_system");
$conn->set_charset("utf8mb4");

$userId = (int) $_SESSION['userId'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        exit("Invalid request");
    }

    $reservationId = (int) $_POST['reservationId'];

    $stmt = $conn->prepare("
        UPDATE reservation r
        JOIN borrower br ON r.borrowerId = br.borrowerId
        SET r.status = 'Cancelled'
        WHERE r.reservationId = ?
        AND br.userId = ?
        AND r.status IN ('Requested', 'Pending', 'Ready for Pickup')
    ");

    $stmt->bind_param("ii", $reservationId, $userId);
    $stmt->execute();

    header("Location: my_reservations.php");
    exit;
}

$stmt = $conn->prepare("
    SELECT r.reservationId, b.title,
           r.reservationDate, r.status
    FROM reservation r
    JOIN book b ON r.bookId = b.bookId
    JOIN borrower br ON r.borrowerId = br.borrowerId
    WHERE br.userId = ?
    ORDER BY r.reservationDate DESC
");

$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Reservations</title>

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

button {
    background: #dc2626;
    color: white;
    border: none;
    padding: 10px 15px;
    border-radius: 6px;
    cursor: pointer;
}
</style>
</head>

<body>

<div class="sidebar">
    <h2>📚 University Library</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="search_books.php">Search Books</a>
    <a href="my_borrowed_books.php">My Borrowed Books</a>
    <a class="active" href="my_reservations.php">My Reservations</a>
    <a href="my_fines.php">My Fines</a>
</div>

<div class="main">

<h1>My Reservations</h1>
<p>View and manage your book reservations.</p>

<table>
<tr>
    <th>Reservation ID</th>
    <th>Book Title</th>
    <th>Reservation Date</th>
    <th>Status</th>
    <th>Action</th>
</tr>

<?php if ($result->num_rows === 0): ?>
<tr>
    <td colspan="5">No reservations found.</td>
</tr>
<?php endif; ?>

<?php while ($row = $result->fetch_assoc()): ?>

<tr>
    <td><?= htmlspecialchars($row['reservationId']) ?></td>
    <td><?= htmlspecialchars($row['title']) ?></td>
    <td><?= htmlspecialchars($row['reservationDate']) ?></td>
    <td><?= htmlspecialchars($row['status']) ?></td>

    <td>
    <?php if (in_array($row['status'], ['Requested', 'Pending', 'Ready for Pickup'])): ?>

        <form method="POST" onsubmit="return confirm('Cancel this reservation?');">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="reservationId"
                   value="<?= (int) $row['reservationId'] ?>">

            <button type="submit">Cancel</button>

        </form>

    <?php else: ?>
        —
    <?php endif; ?>
    </td>
</tr>

<?php endwhile; ?>

</table>
</div>

</body>
</html>
