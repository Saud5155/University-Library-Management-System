<?php
session_start();
require_once 'db.php';
require_once 'notification_functions.php';

if (!isset($_SESSION['userId']) ||
    strtolower($_SESSION['role'] ?? '') !== 'borrower') {
    header("Location: index.php");
    exit();
}

$userId = (int)$_SESSION['userId'];

$stmt = $conn->prepare("
    SELECT borrowerId FROM borrower
    WHERE userId = ?
");

$stmt->bind_param("i", $userId);
$stmt->execute();

$borrower = $stmt->get_result()->fetch_assoc();

if (!$borrower) {
    exit("Borrower not found.");
}

$borrowerId = (int)$borrower['borrowerId'];
generateDueNotifications($conn, $borrowerId);

if (empty($_SESSION['notification_csrf'])) {
    $_SESSION['notification_csrf'] =
        bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['notification_csrf'],
        $_POST['csrf_token'] ?? ''
    )) {
        http_response_code(403);
        exit("Invalid request.");
    }

    if (isset($_POST['notificationId'])) {

        $notificationId = (int)$_POST['notificationId'];

        markNotificationAsRead(
            $conn,
            $notificationId,
            $borrowerId
        );
    }

    header("Location: notifications.php");
    exit();
}

$notifications = getNotifications(
    $conn, $borrowerId
);

$unread = countUnreadNotifications(
    $conn, $borrowerId
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Notifications</title>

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
    background: #0b2948;
    color: white;
    padding: 20px;
}

.sidebar a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 15px 0;
    border-bottom: 1px solid #36516b;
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
    margin-left: 230px;
    padding: 35px;
}

h1 {
    color: #0b2948;
}

.subtitle {
    color: #777;
}

.notification {
    background: white;
    padding: 22px;
    border-radius: 8px;
    margin-top: 18px;
    border-left: 5px solid #ccc;
    box-shadow: 0 2px 6px rgba(0,0,0,0.05);
}

.notification.unread {
    border-left-color: #0b2948;
    background: #eef5ff;
}

.notification p {
    color: #333;
    line-height: 1.6;
}

.date {
    color: #777;
    font-size: 13px;
}

.badge {
    background: #dc3545;
    color: white;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 13px;
}

button {
    background: #0b2948;
    color: white;
    padding: 10px 16px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    margin-top: 12px;
}

button:hover {
    background: #174c7e;
}

.read-status {
    color: #198754;
    font-size: 14px;
}

.empty {
    background: white;
    padding: 40px;
    text-align: center;
    border-radius: 8px;
    color: #777;
    margin-top: 25px;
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

    <a href="notifications.php">
        Notifications (<?= $unread ?>)
    </a>

    <a href="logout.php" class="logout">Logout</a>

</div>

<div class="main">

    <h1>
        Notifications
        <span class="badge">
            <?= $unread ?> Unread
        </span>
    </h1>

    <p class="subtitle">
        View your library notifications and updates.
    </p>

    <?php if ($notifications->num_rows === 0): ?>

        <div class="empty">
            No notifications available.
        </div>

    <?php else: ?>

        <?php while ($row = $notifications->fetch_assoc()): ?>

            <div class="notification
                <?= !$row['isRead'] ? 'unread' : '' ?>">

                <strong>🔔 Library Notification</strong>

                <p>
                    <?= htmlspecialchars($row['message']) ?>
                </p>

                <div class="date">
                    <?= htmlspecialchars($row['notificationDate']) ?>
                </div>

                <?php if (!$row['isRead']): ?>

                    <form method="POST">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= htmlspecialchars($_SESSION['notification_csrf']) ?>">

                        <input type="hidden"
                               name="notificationId"
                               value="<?= (int)$row['notificationId'] ?>">

                        <button type="submit">
                            Mark as Read
                        </button>

                    </form>

                <?php else: ?>

                    <p class="read-status">✓ Read</p>

                <?php endif; ?>

            </div>

        <?php endwhile; ?>

    <?php endif; ?>

</div>

</body>
</html>