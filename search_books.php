
<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['userId'], $_SESSION['role'])) {
    header("Location: index.php");
    exit;
}

if ($_SESSION['role'] !== 'borrower') {
    http_response_code(403);
    exit("Access Denied");
}

$userId = (int)$_SESSION['userId'];
$search = trim($_GET['search'] ?? '');
$keyword = "%" . $search . "%";

$message = "";
$messageType = "success";

if (empty($_SESSION['reserve_token'])) {
    $_SESSION['reserve_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $bookId = (int)($_POST['bookId'] ?? 0);

    if (!hash_equals(
        $_SESSION['reserve_token'],
        $_POST['token'] ?? ''
    )) {
        exit("Invalid request");
    }

    try {
        $conn->begin_transaction();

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

        $borrowerId = (int)$borrower['borrowerId'];

        $stmt = $conn->prepare(
            "SELECT bookId FROM book WHERE bookId = ?"
        );

        $stmt->bind_param("i", $bookId);
        $stmt->execute();

        if (!$stmt->get_result()->fetch_assoc()) {
            throw new Exception("Book not found.");
        }

        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS available
             FROM bookcopy
             WHERE bookId = ?
             AND status = 'Available'"
        );

        $stmt->bind_param("i", $bookId);
        $stmt->execute();

        $available = $stmt->get_result()->fetch_assoc();

        if ($available['available'] > 0) {
            throw new Exception(
                "Book is available. Please borrow it instead."
            );
        }

        $stmt = $conn->prepare(
            "SELECT reservationId FROM reservation
             WHERE borrowerId = ?
             AND bookId = ?
             AND status IN
             ('Requested', 'Pending', 'Ready for Pickup')"
        );

        $stmt->bind_param("ii", $borrowerId, $bookId);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            throw new Exception(
                "You already have an active reservation."
            );
        }

        $stmt = $conn->prepare(
            "INSERT INTO reservation
             (borrowerId, bookId, reservationDate, status)
             VALUES (?, ?, CURDATE(), 'Requested')"
        );

        $stmt->bind_param("ii", $borrowerId, $bookId);
        $stmt->execute();

        $conn->commit();

        $message = "Book reserved successfully!";

    } catch (Exception $e) {

        $conn->rollback();
        $message = $e instanceof mysqli_sql_exception
            ? "Unable to reserve book."
            : $e->getMessage();

        $messageType = "error";
    }
}

$sql = "SELECT b.bookId, b.title, b.author,
        b.ISBN, b.category,
        COUNT(c.copyId) AS totalCopies,
        SUM(CASE WHEN c.status = 'Available'
        THEN 1 ELSE 0 END) AS availableCopies
        FROM book b
        LEFT JOIN bookcopy c ON b.bookId = c.bookId
        WHERE b.title LIKE ?
        OR b.author LIKE ?
        OR b.ISBN LIKE ?
        GROUP BY b.bookId, b.title, b.author,
        b.ISBN, b.category
        ORDER BY b.title";

$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $keyword, $keyword, $keyword);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Search Books</title>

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

        .menu {
            display: block;
            padding: 15px 0;
            border-bottom: 1px solid #ffffff25;
            color: white;
            text-decoration: none;
        }

        .menu:hover {
            color: #93c5fd;
        }

        .active {
            font-weight: bold;
            color: #93c5fd;
        }

        .logout {
            display: block;
            background: #dc3545;
            color: white;
            text-align: center;
            text-decoration: none;
            padding: 12px;
            margin-top: 25px;
            border-radius: 6px;
        }

        .main {
            margin-left: 250px;
            padding: 35px;
        }

        .header {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        h1, h3 {
            color: #102c4c;
        }

        .search-form {
            display: flex;
            gap: 10px;
        }

        input {
            flex: 1;
            padding: 14px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 15px;
        }

        button {
            background: #102c4c;
            color: white;
            padding: 14px 25px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        button:hover {
            background: #234b70;
        }

        .cards {
            display: grid;
            grid-template-columns:
                repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            border-left: 5px solid #102c4c;
            box-shadow: 0 2px 8px #00000010;
        }

        .available {
            color: #15803d;
            font-weight: bold;
        }

        .unavailable {
            color: #dc2626;
            font-weight: bold;
        }

        .reserve-btn {
            width: 100%;
            margin-top: 10px;
        }

        .success {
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
    </style>
</head>

<body>

<div class="sidebar">
    <h2>📚 University Library</h2>

    <a class="menu" href="dashboard.php">
        Dashboard
    </a>

    <a class="menu active" href="search_books.php">
        Search Books
    </a>

    <a class="menu" href="my_borrowed_books.php">
        My Borrowed Books
    </a>

    <a class="menu" href="my_reservations.php">
        My Reservations
    </a>

    <a class="menu" href="my_fines.php">
        My Fines
    </a>

    <a class="logout" href="logout.php">
        Logout
    </a>
</div>

<div class="main">

    <div class="header">
        <h1>Search Books</h1>

        <p>Discover books in the university library.</p>

        <form method="GET" class="search-form">

            <input type="text" name="search"
                placeholder="Search by title, author, or ISBN"
                value="<?= htmlspecialchars($search) ?>">

            <button type="submit">Search</button>

        </form>
    </div>

    <?php if ($message !== ""): ?>

        <div class="<?= $messageType ?>">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>

    <p><?= $result->num_rows ?> book(s) found</p>

    <div class="cards">

        <?php while ($book = $result->fetch_assoc()): ?>

            <div class="card">

                <h3>
                    📖 <?= htmlspecialchars($book['title']) ?>
                </h3>

                <p>
                    Author:
                    <?= htmlspecialchars($book['author']) ?>
                </p>

                <p>
                    ISBN:
                    <?= htmlspecialchars($book['ISBN']) ?>
                </p>

                <p>
                    Category:
                    <?= htmlspecialchars($book['category']) ?>
                </p>

                <p>
                    Total Copies:
                    <?= (int)$book['totalCopies'] ?>
                </p>

                <p>
                    Available Copies:
                    <?= (int)$book['availableCopies'] ?>
                </p>

                <?php if ($book['availableCopies'] > 0): ?>

                    <p class="available">
                        ● Available
                    </p>

                <?php else: ?>

                    <p class="unavailable">
                        ● Unavailable
                    </p>

                    <form method="POST">

                        <input type="hidden" name="bookId"
                            value="<?= (int)$book['bookId'] ?>">

                        <input type="hidden" name="token"
                            value="<?= htmlspecialchars(
                                $_SESSION['reserve_token']
                            ) ?>">

                        <button type="submit"
                                class="reserve-btn">
                            Reserve Book
                        </button>

                    </form>

                <?php endif; ?>

            </div>

        <?php endwhile; ?>

    </div>

    <?php if ($result->num_rows === 0): ?>
        <p>No books found.</p>
    <?php endif; ?>

</div>

</body>
</html>
