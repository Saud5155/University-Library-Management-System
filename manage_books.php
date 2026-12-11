<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['userId']) ||
    ($_SESSION['role'] ?? '') !== 'librarian') {
    header("Location: index.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (empty($_SESSION['books_token'])) {
    $_SESSION['books_token'] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";
$editBook = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['books_token'],
        $_POST['token'] ?? ''
    )) {
        exit("Invalid request.");
    }

    $action = $_POST['action'] ?? '';
    $bookId = (int)($_POST['bookId'] ?? 0);

    try {

        $conn->begin_transaction();

        if (in_array($action, ['edit', 'delete', 'copies'], true)) {

            $book = $conn->query(
                "SELECT bookId FROM book
                 WHERE bookId = $bookId FOR UPDATE"
            )->fetch_assoc();

            if (!$book) {
                throw new Exception("Book not found.");
            }
        }

        // Add or edit book

        if ($action === 'add' || $action === 'edit') {

            $title = trim($_POST['title'] ?? '');
            $author = trim($_POST['author'] ?? '');
            $isbn = trim($_POST['isbn'] ?? '');
            $category = trim($_POST['category'] ?? '');

            if (!$title || !$author || !$isbn || !$category) {
                throw new Exception("Invalid book information.");
            }

            if ($action === 'add') {

                $stmt = $conn->prepare("
                    INSERT INTO book
                    (title, author, ISBN, category)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "ssss",
                    $title,
                    $author,
                    $isbn,
                    $category
                );

                $stmt->execute();

                $bookId = $conn->insert_id;

            } else {

                $stmt = $conn->prepare("
                    UPDATE book
                    SET title = ?, author = ?,
                        ISBN = ?, category = ?
                    WHERE bookId = ?
                ");

                $stmt->bind_param(
                    "ssssi",
                    $title,
                    $author,
                    $isbn,
                    $category,
                    $bookId
                );

                $stmt->execute();
            }
        }

        // Add book copies

        if ($action === 'add' || $action === 'copies') {

            $copies = filter_var(
                $_POST['copies'] ?? '',
                FILTER_VALIDATE_INT
            );

            $shelf = trim($_POST['shelf'] ?? '');

            if (!$shelf || $copies < 1 || $copies > 100) {
                throw new Exception("Invalid copy information.");
            }

            $stmt = $conn->prepare("
                INSERT INTO bookcopy
                (bookId, status, shelfLocation)
                VALUES (?, 'Available', ?)
            ");

            $stmt->bind_param("is", $bookId, $shelf);

            for ($i = 0; $i < $copies; $i++) {
                $stmt->execute();
            }
        }

        // Delete book

        if ($action === 'delete') {

            $borrowRecords = $conn->query("
                SELECT COUNT(*) AS total
                FROM borrowrecord br
                JOIN bookcopy bc
                ON br.copyId = bc.copyId
                WHERE bc.bookId = $bookId
            ")->fetch_assoc();

            $reservations = $conn->query("
                SELECT COUNT(*) AS total
                FROM reservation
                WHERE bookId = $bookId
            ")->fetch_assoc();

            if ((int)$borrowRecords['total'] > 0 ||
                (int)$reservations['total'] > 0) {

                throw new Exception(
                    "Cannot delete this book because it has borrowing or reservation records."
                );
            }

            $unavailable = $conn->query("
                SELECT COUNT(*) AS total
                FROM bookcopy
                WHERE bookId = $bookId
                AND status <> 'Available'
            ")->fetch_assoc();

            if ((int)$unavailable['total'] > 0) {
                throw new Exception(
                    "Cannot delete unavailable book copies."
                );
            }

            $stmt = $conn->prepare("
                DELETE FROM bookcopy
                WHERE bookId = ?
            ");

            $stmt->bind_param("i", $bookId);
            $stmt->execute();

            $stmt = $conn->prepare("
                DELETE FROM book
                WHERE bookId = ?
            ");

            $stmt->bind_param("i", $bookId);
            $stmt->execute();
        }

        $messages = [
            'add' => 'Book added successfully!',
            'edit' => 'Book updated successfully!',
            'copies' => 'New copies added successfully!',
            'delete' => 'Book deleted successfully!'
        ];

        if (!isset($messages[$action])) {
            throw new Exception("Invalid action.");
        }

        $conn->commit();

        $_SESSION['books_message'] = $messages[$action];

        header("Location: manage_books.php");
        exit;

    } catch (Throwable $e) {

        $conn->rollback();

        $error = get_class($e) === Exception::class
            ? $e->getMessage()
            : "Unable to complete operation. Check the information and ISBN.";
    }
}

if (isset($_SESSION['books_message'])) {

    $message = $_SESSION['books_message'];
    unset($_SESSION['books_message']);
}

// Load book for editing

if (isset($_GET['edit'])) {

    $bookId = (int)$_GET['edit'];

    $stmt = $conn->prepare("
        SELECT * FROM book
        WHERE bookId = ?
    ");

    $stmt->bind_param("i", $bookId);
    $stmt->execute();

    $editBook = $stmt->get_result()->fetch_assoc();
}

// Load book for adding copies

$copyBook = null;

if (isset($_GET['copies'])) {

    $bookId = (int)$_GET['copies'];

    $stmt = $conn->prepare("
        SELECT * FROM book
        WHERE bookId = ?
    ");

    $stmt->bind_param("i", $bookId);
    $stmt->execute();

    $copyBook = $stmt->get_result()->fetch_assoc();
}

$result = $conn->query("
    SELECT b.bookId, b.title, b.author,
           b.ISBN, b.category,

    COUNT(c.copyId) AS totalCopies,

    SUM(
        CASE WHEN c.status = 'Available'
        THEN 1 ELSE 0 END
    ) AS availableCopies

    FROM book b

    LEFT JOIN bookcopy c
    ON b.bookId = c.bookId

    GROUP BY b.bookId, b.title,
             b.author, b.ISBN, b.category

    ORDER BY b.bookId DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Manage Books</title>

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

.sidebar a:hover,
.sidebar .active {
    color: #93c5fd;
}

.sidebar .logout {
    background: #dc3545;
    text-align: center;
    margin-top: 25px;
    border-radius: 6px;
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
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    color: #334155;
}

input {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
}

button, .btn {
    display: inline-block;
    background: #102c4c;
    color: white;
    border: none;
    padding: 10px 15px;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
    font-size: 13px;
}

.submit {
    margin-top: 20px;
    padding: 12px 25px;
}

.edit {
    background: #2563eb;
}

.copies {
    background: #15803d;
}

.delete {
    background: #dc3545;
}

.cancel {
    background: #64748b;
}

button:hover, .btn:hover {
    opacity: 0.85;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background: #102c4c;
    color: white;
    padding: 12px;
    text-align: left;
}

td {
    padding: 12px;
    border-bottom: 1px solid #e2e8f0;
}

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

.actions form {
    margin: 0;
}

.message {
    background: #dcfce7;
    color: #166534;
    padding: 15px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 15px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.table-wrapper {
    overflow-x: auto;
}

</style>
</head>

<body>

<div class="sidebar">

    <h2>📚 University Library</h2>

    <a href="dashboard.php">Dashboard</a>

    <a href="manage_books.php" class="active">
        Manage Books
    </a>

    <a href="borrow_books.php">Borrow Books</a>

    <a href="return_books.php">Return Books</a>

    <a href="manage_reservations.php">
        Manage Reservations
    </a>

    <a href="logout.php" class="logout">Logout</a>

</div>

<div class="main">

    <h1>Manage Books</h1>

    <p>Add books and manage library inventory.</p>

    <?php if ($message): ?>

        <div class="message">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <?php if ($error): ?>

        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>

    <?php if ($copyBook): ?>

        <div class="panel">

            <h2>
                Add Copies:
                <?= htmlspecialchars($copyBook['title']) ?>
            </h2>

            <form method="POST">

                <input type="hidden" name="token"
                value="<?= htmlspecialchars($_SESSION['books_token']) ?>">

                <input type="hidden"
                       name="action" value="copies">

                <input type="hidden" name="bookId"
                value="<?= (int)$copyBook['bookId'] ?>">

                <div class="form-grid">

                    <div>
                        <label>Number of New Copies</label>

                        <input type="number" name="copies"
                               min="1" max="100" required>
                    </div>

                    <div>
                        <label>Shelf Location</label>

                        <input type="text" name="shelf"
                               maxlength="100" required>
                    </div>

                </div>

                <button class="submit" type="submit">
                    Add Copies
                </button>

                <a href="manage_books.php" class="btn cancel">
                    Cancel
                </a>

            </form>

        </div>

    <?php else: ?>

        <div class="panel">

            <h2>
                <?= $editBook ? 'Edit Book' : 'Add New Book' ?>
            </h2>

            <form method="POST">

                <input type="hidden" name="token"
                value="<?= htmlspecialchars($_SESSION['books_token']) ?>">

                <input type="hidden" name="action"
                value="<?= $editBook ? 'edit' : 'add' ?>">

                <?php if ($editBook): ?>

                    <input type="hidden" name="bookId"
                    value="<?= (int)$editBook['bookId'] ?>">

                <?php endif; ?>

                <div class="form-grid">

                    <div>
                        <label>Book Title</label>

                        <input type="text" name="title"
                        maxlength="200"
                        value="<?= htmlspecialchars($editBook['title'] ?? '') ?>"
                        required>
                    </div>

                    <div>
                        <label>Author</label>

                        <input type="text" name="author"
                        maxlength="100"
                        value="<?= htmlspecialchars($editBook['author'] ?? '') ?>"
                        required>
                    </div>

                    <div>
                        <label>ISBN</label>

                        <input type="text" name="isbn"
                        maxlength="20"
                        value="<?= htmlspecialchars($editBook['ISBN'] ?? '') ?>"
                        required>
                    </div>

                    <div>
                        <label>Category</label>

                        <input type="text" name="category"
                        maxlength="100"
                        value="<?= htmlspecialchars($editBook['category'] ?? '') ?>"
                        required>
                    </div>

                    <?php if (!$editBook): ?>

                        <div>
                            <label>Number of Copies</label>

                            <input type="number"
                                   name="copies"
                                   min="1" max="100"
                                   required>
                        </div>

                        <div>
                            <label>Shelf Location</label>

                            <input type="text"
                                   name="shelf"
                                   maxlength="100"
                                   required>
                        </div>

                    <?php endif; ?>

                </div>

                <button type="submit" class="submit">

                    <?= $editBook ? 'Save Changes' : 'Add Book' ?>

                </button>

                <?php if ($editBook): ?>

                    <a href="manage_books.php"
                       class="btn cancel">

                        Cancel

                    </a>

                <?php endif; ?>

            </form>

        </div>

    <?php endif; ?>

    <div class="panel">

        <h2>Library Books</h2>

        <div class="table-wrapper">

            <table>

                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Author</th>
                    <th>ISBN</th>
                    <th>Category</th>
                    <th>Total Copies</th>
                    <th>Available</th>
                    <th>Actions</th>
                </tr>

                <?php while ($row = $result->fetch_assoc()): ?>

                    <tr>

                        <td><?= (int)$row['bookId'] ?></td>

                        <td><?= htmlspecialchars($row['title']) ?></td>

                        <td><?= htmlspecialchars($row['author']) ?></td>

                        <td><?= htmlspecialchars($row['ISBN']) ?></td>

                        <td><?= htmlspecialchars($row['category']) ?></td>

                        <td><?= (int)$row['totalCopies'] ?></td>

                        <td><?= (int)$row['availableCopies'] ?></td>

                        <td>

                            <div class="actions">

                                <a class="btn edit"
                                href="manage_books.php?edit=<?= (int)$row['bookId'] ?>">

                                    Edit

                                </a>

                                <a class="btn copies"
                                href="manage_books.php?copies=<?= (int)$row['bookId'] ?>">

                                    Add Copies

                                </a>

                                <form method="POST"
                                onsubmit="return confirm('Delete this book and all its copies?');">

                                    <input type="hidden"
                                    name="token"
                                    value="<?= htmlspecialchars($_SESSION['books_token']) ?>">

                                    <input type="hidden"
                                    name="action"
                                    value="delete">

                                    <input type="hidden"
                                    name="bookId"
                                    value="<?= (int)$row['bookId'] ?>">

                                    <button type="submit"
                                            class="delete">

                                        Delete

                                    </button>

                                </form>

                            </div>

                        </td>

                    </tr>

                <?php endwhile; ?>

            </table>

        </div>

    </div>

</div>

</body>
</html>