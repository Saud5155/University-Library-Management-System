<?php
session_start();
require_once 'db.php';
require_once 'notification_functions.php';

if (!isset($_SESSION['userId']) ||
    ($_SESSION['role'] ?? '') !== 'librarian') {
    header("Location: index.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";
$fineRate = 5;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        exit("Invalid request");
    }

    $recordId = (int)($_POST['recordId'] ?? 0);

    try {
        $conn->begin_transaction();

        $stmt = $conn->prepare("
            SELECT br.copyId, br.dueDate,
                   br.borrowerId, b.title
            FROM borrowrecord br
            JOIN bookcopy bc ON br.copyId = bc.copyId
            JOIN book b ON bc.bookId = b.bookId
            WHERE br.recordId = ?
            AND br.status = 'Borrowed'
            FOR UPDATE
        ");

        $stmt->bind_param("i", $recordId);
        $stmt->execute();

        $record = $stmt->get_result()->fetch_assoc();

        if (!$record) {
            throw new Exception("Invalid borrowing record.");
        }

        $copyId = (int)$record['copyId'];
        $borrowerId = (int)$record['borrowerId'];
        $bookTitle = $record['title'];

        $returnDate = date('Y-m-d');

        $dueDate = new DateTime($record['dueDate']);
        $today = new DateTime($returnDate);

        $lateDays = $dueDate < $today
            ? $dueDate->diff($today)->days
            : 0;

        $fineAmount = $lateDays * $fineRate;

        $stmt = $conn->prepare("
            UPDATE borrowrecord
            SET returnDate = ?, status = 'Returned'
            WHERE recordId = ?
        ");

        $stmt->bind_param("si", $returnDate, $recordId);
        $stmt->execute();

        $stmt = $conn->prepare("
            UPDATE bookcopy
            SET status = 'Available'
            WHERE copyId = ?
        ");

        $stmt->bind_param("i", $copyId);
        $stmt->execute();

        // Return notification

        $returnMessage =
            "You have successfully returned '$bookTitle' "
            . "on $returnDate.";

        if (!createNotification(
            $conn,
            $borrowerId,
            $returnMessage
        )) {
            throw new Exception("Unable to send return notification.");
        }

        // Fine registration

        if ($fineAmount > 0) {

            $stmt = $conn->prepare("
                INSERT INTO fine
                (recordId, amount, fineDate, status)
                VALUES (?, ?, ?, 'Unpaid')
            ");

            $stmt->bind_param(
                "ids",
                $recordId,
                $fineAmount,
                $returnDate
            );

            $stmt->execute();

            // Fine notification

            $fineMessage =
                "A late return fine of "
                . number_format($fineAmount, 2)
                . " SAR has been added for '$bookTitle'. "
                . "The book was returned $lateDays day(s) late.";

            if (!createNotification(
                $conn,
                $borrowerId,
                $fineMessage
            )) {
                throw new Exception("Unable to send fine notification.");
            }
        }

        $conn->commit();

        $message = "Book returned successfully! Notification sent.";

        if ($fineAmount > 0) {
            $message .= " Late fine: " .
                number_format($fineAmount, 2) . " SAR.";
        }

    } catch (Throwable $e) {

        $conn->rollback();
        $error = "Unable to return book.";
    }
}

$result = $conn->query("
    SELECT
        br.recordId,
        br.borrowerId,
        b.title,
        br.copyId,
        br.borrowDate,
        br.dueDate,
        br.status
    FROM borrowrecord br
    JOIN bookcopy bc ON br.copyId = bc.copyId
    JOIN book b ON bc.bookId = b.bookId
    WHERE br.status = 'Borrowed'
    ORDER BY br.recordId DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Return Books</title>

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

.sidebar h2 {
    font-size: 21px;
    margin-bottom: 40px;
}

.sidebar a {
    display: block;
    padding: 15px 0;
    color: white;
    text-decoration: none;
    border-bottom: 1px solid #ffffff25;
}

.sidebar a:hover,
.sidebar .active {
    color: #93c5fd;
}

.sidebar .logout {
    background: #dc3545;
    text-align: center;
    margin-top: 25px;
    border-radius: 5px;
}

.main {
    margin-left: 250px;
    padding: 35px;
}

h1 {
    color: #102c4c;
}

.subtitle {
    color: #64748b;
}

.container {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-top: 25px;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background: #102c4c;
    color: white;
    padding: 15px;
    text-align: left;
}

td {
    padding: 15px;
    border-bottom: 1px solid #e5e7eb;
}

button {
    background: #102c4c;
    color: white;
    border: none;
    padding: 10px 18px;
    border-radius: 5px;
    cursor: pointer;
}

button:hover {
    background: #1e4975;
}

.success {
    background: #dcfce7;
    color: #166534;
    padding: 15px;
    border-radius: 6px;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 15px;
    border-radius: 6px;
}

.overdue {
    color: #dc2626;
    font-weight: bold;
}

</style>
</head>

<body>

<div class="sidebar">

    <h2>📚 University Library</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="manage_books.php">Manage Books</a>
    <a href="borrow_books.php">Borrow Books</a>

    <a href="return_books.php" class="active">
        Return Books
    </a>

    <a href="manage_reservations.php">
        Manage Reservations
    </a>

    <a href="logout.php" class="logout">Logout</a>

</div>

<div class="main">

    <h1>Return Books</h1>

    <p class="subtitle">
        Manage book returns and overdue fines.
    </p>

    <?php if ($message): ?>

        <p class="success">
            <?= htmlspecialchars($message) ?>
        </p>

    <?php endif; ?>

    <?php if ($error): ?>

        <p class="error">
            <?= htmlspecialchars($error) ?>
        </p>

    <?php endif; ?>

    <div class="container">

        <h2>Active Borrowing Records</h2>

        <table>

            <tr>
                <th>Record ID</th>
                <th>Borrower ID</th>
                <th>Book Title</th>
                <th>Copy ID</th>
                <th>Borrow Date</th>
                <th>Due Date</th>
                <th>Status</th>
                <th>Action</th>
            </tr>

            <?php if ($result->num_rows === 0): ?>

                <tr>
                    <td colspan="8">
                        No borrowed books found.
                    </td>
                </tr>

            <?php endif; ?>

            <?php while ($row = $result->fetch_assoc()): ?>

                <tr>

                    <td><?= (int)$row['recordId'] ?></td>

                    <td><?= (int)$row['borrowerId'] ?></td>

                    <td>
                        <?= htmlspecialchars($row['title']) ?>
                    </td>

                    <td><?= (int)$row['copyId'] ?></td>

                    <td><?= htmlspecialchars($row['borrowDate']) ?></td>

                    <td><?= htmlspecialchars($row['dueDate']) ?></td>

                    <td>

                        <?php if ($row['dueDate'] < date('Y-m-d')): ?>

                            <span class="overdue">
                                Overdue
                            </span>

                        <?php else: ?>

                            Borrowed

                        <?php endif; ?>

                    </td>

                    <td>

                        <form method="POST"
                        onsubmit="return confirm('Confirm book return?');">

                            <input type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                            <input type="hidden"
                            name="recordId"
                            value="<?= (int)$row['recordId'] ?>">

                            <button type="submit">
                                Return Book
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endwhile; ?>

        </table>

    </div>

</div>

</body>
</html>