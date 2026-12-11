<?php
session_start();
require_once 'db.php';
require_once 'notification_functions.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'librarian') {
    header("Location: index.php");
    exit();
}

if (empty($_SESSION['reservation_token'])) {
    $_SESSION['reservation_token'] = bin2hex(random_bytes(32));
}

$message = "";

$transitions = [
    'Requested' => ['Pending', 'Cancelled'],
    'Pending' => ['Ready for Pickup', 'Cancelled'],
    'Ready for Pickup' => ['Completed', 'Cancelled']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = (int)($_POST['reservationId'] ?? 0);
    $status = $_POST['status'] ?? '';
    $token = $_POST['token'] ?? '';

    if (hash_equals($_SESSION['reservation_token'], $token)) {

        $stmt = $conn->prepare("
            SELECT r.status, r.borrowerId, b.title AS bookTitle
            FROM reservation r
            JOIN book b ON r.bookId = b.bookId
            WHERE r.reservationId = ?
        ");

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $row = $stmt->get_result()->fetch_assoc();

        if ($row && in_array($status, $transitions[$row['status']] ?? [], true)) {

            $oldStatus = $row['status'];
            $borrowerId = (int)$row['borrowerId'];
            $bookTitle = $row['bookTitle'];

            $conn->begin_transaction();

            try {

                $stmt = $conn->prepare("
                    UPDATE reservation
                    SET status = ?
                    WHERE reservationId = ?
                    AND status = ?
                ");

                $stmt->bind_param("sis", $status, $id, $oldStatus);
                $stmt->execute();

                if ($stmt->affected_rows !== 1) {
                    throw new Exception("Unable to update reservation.");
                }

                if ($status === 'Ready for Pickup') {

                    $notificationMessage =
                        "Your reserved book '$bookTitle' is ready for pickup.";

                    if (!createNotification(
                        $conn,
                        $borrowerId,
                        $notificationMessage
                    )) {
                        throw new Exception("Unable to send notification.");
                    }
                }

                $conn->commit();

                $message = "Reservation updated successfully!";

                if ($status === 'Ready for Pickup') {
                    $message .= " Notification sent to borrower.";
                }

            } catch (Throwable $e) {

                $conn->rollback();

                $message = "Unable to update reservation or send notification.";
            }

        } else {
            $message = "Invalid status change.";
        }

    } else {
        $message = "Invalid request.";
    }
}

$result = $conn->query("
    SELECT r.*, b.title AS bookTitle
    FROM reservation r
    JOIN book b ON r.bookId = b.bookId
    ORDER BY r.reservationId DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Reservations</title>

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
    width: 230px;
    height: 100vh;
    position: fixed;
    background: #123354;
    color: white;
    padding: 25px 15px;
}

.sidebar a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 15px;
    border-bottom: 1px solid #34516e;
}

.sidebar a:hover {
    background: #234b70;
}

.sidebar .logout {
    background: #dc3545;
    text-align: center;
    margin-top: 20px;
    border-radius: 5px;
}

.main {
    margin-left: 230px;
    padding: 30px;
}

h1 {
    color: #123354;
}

.description {
    color: #777;
}

table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    margin-top: 25px;
}

th {
    background: #123354;
    color: white;
}

th, td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

select {
    padding: 8px;
    border: 1px solid #ccc;
    border-radius: 4px;
}

button {
    background: #123354;
    color: white;
    border: none;
    padding: 9px 15px;
    border-radius: 5px;
    cursor: pointer;
}

.message {
    background: #e8f0f8;
    padding: 15px;
    color: #123354;
    border-radius: 5px;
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

<h1>Manage Reservations</h1>

<p class="description">
    View and manage library book reservations.
</p>

<?php if ($message !== ""): ?>
    <div class="message">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<h2>Reservation Records</h2>

<table>
<thead>
<tr>
    <th>Reservation ID</th>
    <th>Borrower ID</th>
    <th>Book Title</th>
    <th>Reservation Date</th>
    <th>Status</th>
    <th>Action</th>
</tr>
</thead>

<tbody>

<?php if ($result->num_rows > 0): ?>

<?php while ($row = $result->fetch_assoc()): ?>

<tr>
    <td><?= (int)$row['reservationId'] ?></td>
    <td><?= (int)$row['borrowerId'] ?></td>
    <td><?= htmlspecialchars($row['bookTitle']) ?></td>
    <td><?= htmlspecialchars($row['reservationDate']) ?></td>
    <td><?= htmlspecialchars($row['status']) ?></td>

    <td>
    <?php if (!empty($transitions[$row['status']])): ?>

        <form method="POST">

            <input type="hidden" name="reservationId"
                   value="<?= (int)$row['reservationId'] ?>">

            <input type="hidden" name="token"
                   value="<?= htmlspecialchars($_SESSION['reservation_token']) ?>">

            <select name="status" required>

                <?php foreach ($transitions[$row['status']] as $option): ?>

                    <option value="<?= htmlspecialchars($option) ?>">
                        <?= htmlspecialchars($option) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit">Update</button>

        </form>

    <?php else: ?>

        No action

    <?php endif; ?>

    </td>
</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
    <td colspan="6">No reservations found.</td>
</tr>

<?php endif; ?>

</tbody>
</table>

</div>
</body>
</html>