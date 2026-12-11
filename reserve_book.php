<?php
session_start();

if (!isset($_SESSION['userId']) ||
    ($_SESSION['role'] ?? '') !== 'borrower') {
    header("Location: index.php");
    exit;
}

require 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit("Invalid request.");
}

if (empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'],
    $_POST['csrf_token'] ?? '')) {
    exit("Invalid request token.");
}

$userId = (int)$_SESSION['userId'];
$bookId = (int)($_POST['bookId'] ?? 0);

$conn->begin_transaction();

try {
    $stmt = $conn->prepare(
        "SELECT borrowerId FROM borrower
         WHERE userId = ? FOR UPDATE"
    );

    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $borrower = $stmt->get_result()->fetch_assoc();

    if (!$borrower) {
        throw new Exception("Borrower not found.");
    }

    $borrowerId = $borrower['borrowerId'];

    $stmt = $conn->prepare(
        "SELECT bookId FROM book
         WHERE bookId = ? FOR UPDATE"
    );

    $stmt->bind_param("i", $bookId);
    $stmt->execute();

    if (!$stmt->get_result()->fetch_assoc()) {
        throw new Exception("Book not found.");
    }

    $stmt = $conn->prepare(
        "SELECT copyId FROM bookcopy
         WHERE bookId = ? AND status = 'Available'
         FOR UPDATE"
    );

    $stmt->bind_param("i", $bookId);
    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        throw new Exception("Book is already available.");
    }

    $stmt = $conn->prepare(
        "SELECT reservationId FROM reservation
         WHERE borrowerId = ? AND bookId = ?
         AND status IN
         ('Requested', 'Pending', 'Ready for Pickup')"
    );

    $stmt->bind_param("ii", $borrowerId, $bookId);
    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        throw new Exception("You already reserved this book.");
    }

    $stmt = $conn->prepare(
        "INSERT INTO reservation
         (borrowerId, bookId, reservationDate, status)
         VALUES (?, ?, CURDATE(), 'Requested')"
    );

    $stmt->bind_param("ii", $borrowerId, $bookId);
    $stmt->execute();

    $conn->commit();

    echo "Book reserved successfully!";

} catch (Throwable $e) {
    $conn->rollback();

    echo $e instanceof mysqli_sql_exception
        ? "Database error."
        : htmlspecialchars($e->getMessage());
}

echo '<br><br>';
echo '<a href="search_books.php">Back to Search</a>';
?>