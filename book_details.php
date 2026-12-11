<?php
session_start();

if (!isset($_SESSION['userId']) || 
    ($_SESSION['role'] ?? '') !== 'borrower') {
    header("Location: index.php");
    exit;
}

require 'db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$bookId = (int)($_GET['id'] ?? 0);

$sql = "SELECT b.*,
        COUNT(c.copyId) AS totalCopies,
        SUM(CASE WHEN c.status = 'Available'
        THEN 1 ELSE 0 END) AS availableCopies
        FROM book b
        LEFT JOIN bookcopy c ON b.bookId = c.bookId
        WHERE b.bookId = ?
        GROUP BY b.bookId";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $bookId);
$stmt->execute();

$book = $stmt->get_result()->fetch_assoc();

if (!$book) {
    exit("Book not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Book Details</title>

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
    background: #102c4c;
    color: white;
    position: fixed;
    padding: 25px;
}

.sidebar a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 15px 0;
    border-bottom: 1px solid #ffffff25;
}

.main {
    margin-left: 250px;
    padding: 35px;
}

.card {
    background: white;
    padding: 30px;
    border-radius: 10px;
    border-left: 5px solid #102c4c;
    box-shadow: 0 2px 8px #00000010;
}

h1, h2 {
    color: #102c4c;
}

.sidebar h2 {
    color: white;
}

.available {
    color: green;
    font-weight: bold;
}

.unavailable {
    color: #dc2626;
    font-weight: bold;
}

.btn {
    display: inline-block;
    background: #102c4c;
    color: white;
    padding: 12px 25px;
    border-radius: 6px;
    text-decoration: none;
    border: none;
}

button:disabled {
    opacity: 0.6;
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
    <a href="my_fines.php">My Fines</a>
</div>

<div class="main">

    <h1>Book Details</h1>

    <div class="card">

        <h2>📖 <?= htmlspecialchars($book['title']) ?></h2>

        <p><strong>Author:</strong>
        <?= htmlspecialchars($book['author']) ?></p>

        <p><strong>ISBN:</strong>
        <?= htmlspecialchars($book['ISBN']) ?></p>

        <p><strong>Category:</strong>
        <?= htmlspecialchars($book['category']) ?></p>

        <p><strong>Total Copies:</strong>
        <?= (int)$book['totalCopies'] ?></p>

        <p><strong>Available Copies:</strong>
        <?= (int)$book['availableCopies'] ?></p>

        <?php if ($book['availableCopies'] > 0): ?>

            <p class="available">● Available</p>

            <p>You can borrow this book from the library.</p>

        <?php else: ?>

            <p class="unavailable">● Unavailable</p>

            <p>You can reserve this book.</p>

            <form action="reserve_book.php" method="POST">

    <input type="hidden" name="bookId"
           value="<?= (int)$book['bookId'] ?>">

    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <button type="submit" class="btn">
        Reserve Book
    </button>

</form>

        <?php endif; ?>

        <a class="btn" href="search_books.php">
            Back to Search
        </a>

    </div>
</div>

</body>
</html>