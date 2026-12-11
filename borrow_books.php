<?php
session_start();
require_once 'db.php';
require_once 'notification_functions.php';

if (!isset($_SESSION['userId']) ||
    ($_SESSION['role'] ?? '') !== 'librarian') {
    header("Location: index.php");
    exit;
}

$userId = (int) $_SESSION['userId'];
$message = "";

if (empty($_SESSION['borrow_token'])) {
    $_SESSION['borrow_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $borrowerId = (int) ($_POST['borrowerId'] ?? 0);
    $copyId = (int) ($_POST['copyId'] ?? 0);
    $borrowDate = $_POST['borrowDate'] ?? '';
    $dueDate = $_POST['dueDate'] ?? '';

    if (!hash_equals(
        $_SESSION['borrow_token'],
        $_POST['token'] ?? ''
    )) {
        exit("Invalid request.");
    }

    try {
        $conn->begin_transaction();

        if (!$borrowDate || !$dueDate ||
            $dueDate <= $borrowDate) {
            throw new Exception("Invalid due date.");
        }

        $librarian = $conn->query(
            "SELECT librarianId FROM librarian
             WHERE userId = $userId"
        )->fetch_assoc();

        if (!$librarian) {
            throw new Exception("Librarian not found.");
        }

        $librarianId = $librarian['librarianId'];

        $borrower = $conn->query(
            "SELECT maxBooks FROM borrower
             WHERE borrowerId = $borrowerId
             FOR UPDATE"
        )->fetch_assoc();

        if (!$borrower) {
            throw new Exception("Borrower not found.");
        }

        $activeBooks = $conn->query(
            "SELECT COUNT(*) AS total
             FROM borrowrecord
             WHERE borrowerId = $borrowerId
             AND returnDate IS NULL"
        )->fetch_assoc();

        if ((int)$activeBooks['total'] >=
            (int)$borrower['maxBooks']) {

            throw new Exception(
                "Borrower has reached the maximum borrowing limit."
            );
        }

        $copy = $conn->query(
            "SELECT c.status, b.title
             FROM bookcopy c
             JOIN book b ON c.bookId = b.bookId
             WHERE c.copyId = $copyId
             FOR UPDATE"
        )->fetch_assoc();

        if (!$copy || $copy['status'] !== 'Available') {
            throw new Exception("Book is not available.");
        }

        $bookTitle = $copy['title'];

        $stmt = $conn->prepare(
            "INSERT INTO borrowrecord
             (borrowerId, librarianId, copyId,
              borrowDate, dueDate, status)
             VALUES (?, ?, ?, ?, ?, 'Borrowed')"
        );

        $stmt->bind_param(
            "iiiss",
            $borrowerId,
            $librarianId,
            $copyId,
            $borrowDate,
            $dueDate
        );

        if (!$stmt->execute()) {
            throw new Exception("Unable to borrow book.");
        }

        if (!$conn->query(
            "UPDATE bookcopy SET status = 'Borrowed'
             WHERE copyId = $copyId"
        )) {
            throw new Exception("Unable to update book.");
        }

        $notificationMessage =
            "You have successfully borrowed '$bookTitle'. "
            . "Please return the book by $dueDate.";

        if (!createNotification(
            $conn,
            $borrowerId,
            $notificationMessage
        )) {
            throw new Exception("Unable to send notification.");
        }

        $conn->commit();

        header("Location: borrow_books.php?success=1");
        exit;

    } catch (Throwable $e) {

        $conn->rollback();

        $message = get_class($e) === Exception::class
            ? $e->getMessage()
            : "Unable to borrow book. Check the information.";
    }
}

if (isset($_GET['success'])) {
    $message = "Book borrowed successfully! Notification sent.";
}

$borrowers = $conn->query(
    "SELECT b.borrowerId, u.name
     FROM borrower b
     JOIN users u ON b.userId = u.userId"
);

$copies = $conn->query(
    "SELECT c.copyId, b.title, c.shelfLocation
     FROM bookcopy c
     JOIN book b ON c.bookId = b.bookId
     WHERE c.status = 'Available'
     ORDER BY b.title"
);

$records = $conn->query(
    "SELECT r.recordId, u.name, b.title,
            r.copyId, r.borrowDate, r.dueDate, r.status
     FROM borrowrecord r
     JOIN borrower br ON r.borrowerId = br.borrowerId
     JOIN users u ON br.userId = u.userId
     JOIN bookcopy c ON r.copyId = c.copyId
     JOIN book b ON c.bookId = b.bookId
     ORDER BY r.recordId DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Borrow Books</title>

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
    color: white;
}

.sidebar a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 15px 0;
    border-bottom: 1px solid #ffffff25;
}

.sidebar a:hover {
    color: #93c5fd;
}

.sidebar .logout {
    background: #dc3545;
    text-align: center;
    border-radius: 6px;
    margin-top: 25px;
}

.main {
    margin-left: 250px;
    padding: 35px;
}

h1, h2 {
    color: #102c4c;
}

.panel {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px #00000010;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    color: #334155;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
}

button {
    background: #102c4c;
    color: white;
    border: none;
    padding: 12px 25px;
    border-radius: 6px;
    cursor: pointer;
    margin-top: 20px;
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
    border-bottom: 1px solid #e2e8f0;
}

.message {
    background: #e2e8f0;
    color: #102c4c;
    padding: 15px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.status {
    color: #2563eb;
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
    <a href="return_books.php">Return Books</a>
    <a href="manage_reservations.php">Manage Reservations</a>
    <a href="logout.php" class="logout">Logout</a>

</div>

<div class="main">

    <h1>Borrow Books</h1>
    <p>Register and manage book borrowing transactions.</p>

    <?php if ($message): ?>

        <div class="message">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <div class="panel">

        <h2>New Borrowing Transaction</h2>

        <form method="POST">

            <input type="hidden" name="token"
                   value="<?= htmlspecialchars($_SESSION['borrow_token']) ?>">

            <div class="form-grid">

                <div>
                    <label>Select Borrower</label>

                    <select name="borrowerId" required>

                        <option value="">Select borrower</option>

                        <?php while ($row = $borrowers->fetch_assoc()): ?>

                            <option value="<?= (int)$row['borrowerId'] ?>">
                                <?= htmlspecialchars($row['name']) ?>
                            </option>

                        <?php endwhile; ?>

                    </select>
                </div>

                <div>
                    <label>Select Available Book</label>

                    <select name="copyId" required>

                        <option value="">Select book copy</option>

                        <?php while ($row = $copies->fetch_assoc()): ?>

                            <option value="<?= (int)$row['copyId'] ?>">

                                <?= htmlspecialchars($row['title']) ?>
                                - Copy #<?= (int)$row['copyId'] ?>

                            </option>

                        <?php endwhile; ?>

                    </select>
                </div>

                <div>
                    <label>Borrow Date</label>

                    <input type="date" name="borrowDate"
                           value="<?= date('Y-m-d') ?>" required>
                </div>

                <div>
                    <label>Due Date</label>

                    <input type="date" name="dueDate"
                           value="<?= date('Y-m-d', strtotime('+7 days')) ?>"
                           required>
                </div>

            </div>

            <button type="submit">Borrow Book</button>

        </form>

    </div>

    <div class="panel">

        <h2>Borrowing Records</h2>

        <table>

            <tr>
                <th>Record ID</th>
                <th>Borrower</th>
                <th>Book Title</th>
                <th>Copy ID</th>
                <th>Borrow Date</th>
                <th>Due Date</th>
                <th>Status</th>
            </tr>

            <?php while ($row = $records->fetch_assoc()): ?>

                <tr>

                    <td><?= (int)$row['recordId'] ?></td>
                    <td><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= htmlspecialchars($row['title']) ?></td>
                    <td><?= (int)$row['copyId'] ?></td>
                    <td><?= htmlspecialchars($row['borrowDate']) ?></td>
                    <td><?= htmlspecialchars($row['dueDate']) ?></td>

                    <td class="status">
                        <?= htmlspecialchars($row['status']) ?>
                    </td>

                </tr>

            <?php endwhile; ?>

        </table>

    </div>

</div>

</body>
</html>