<?php
session_start();

require_once 'db.php';
require_once 'notification_functions.php';

if (!isset($_SESSION['userId'], $_SESSION['name'], $_SESSION['role'])) {
    header("Location: index.php");
    exit;
}

$name = $_SESSION['name'];
$role = $_SESSION['role'];
$userId = (int)$_SESSION['userId'];

$unreadCount = 0;

switch ($role) {

    case 'borrower':

        $title = "Borrower Dashboard";

        $stmt = $conn->prepare("
            SELECT borrowerId
            FROM borrower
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

        $unreadCount = countUnreadNotifications(
            $conn, $borrowerId
        );

        $services = [
            "Search Books" => "search_books.php",
            "My Borrowed Books" => "my_borrowed_books.php",
            "My Reservations" => "my_reservations.php",
            "My Fines" => "my_fines.php",
            "Notifications" => "notifications.php"
        ];

        break;

    case 'librarian':

        $title = "Librarian Dashboard";

        $services = [
            "Manage Books" => "manage_books.php",
            "Borrow Books" => "borrow_books.php",
            "Return Books" => "return_books.php",
            "Manage Reservations" => "manage_reservations.php"
        ];

        break;

    case 'admin':

        $title = "Admin Dashboard";

        $services = [
            "Manage Users" => "manage_users.php",
            "View Reports" => "view_reports.php",
            "System Statistics" => "system_statistics.php"
        ];

        break;

    default:

        http_response_code(403);
        exit("Access Denied");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($title) ?></title>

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
            padding: 15px 10px;
            border-bottom: 1px solid #ffffff25;
            color: white;
            text-decoration: none;
            transition: 0.2s;
        }

        .menu:hover {
            background: #24486d;
            border-radius: 5px;
        }

        .main {
            margin-left: 250px;
            padding: 35px;
        }

        .header {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
        }

        .header h1 {
            color: #102c4c;
            margin-top: 0;
        }

        .cards {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .card {
            display: block;
            background: white;
            padding: 30px;
            border-radius: 10px;
            border-left: 5px solid #102c4c;
            box-shadow: 0 2px 8px #00000010;
            text-decoration: none;
            color: #64748b;
            transition: 0.2s;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px #00000020;
            background: #eef4fa;
        }

        .card h3 {
            color: #102c4c;
        }

        .role {
            color: #64748b;
        }

        .logout {
            display: block;
            margin-top: 30px;
            padding: 12px;
            background: #dc3545;
            color: white;
            text-decoration: none;
            text-align: center;
            border-radius: 5px;
        }

        .logout:hover {
            background: #b52a37;
        }

        .badge {
            display: inline-block;
            background: #dc3545;
            color: white;
            padding: 4px 9px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            margin-left: 5px;
        }

        .notification-text {
            color: #dc3545;
            font-weight: bold;
        }

    </style>

</head>

<body>

<div class="sidebar">

    <h2>📚 University Library</h2>

    <a class="menu" href="dashboard.php">
        Dashboard
    </a>

    <?php foreach ($services as $service => $link): ?>

        <a class="menu" href="<?= htmlspecialchars($link) ?>">

            <?= htmlspecialchars($service) ?>

            <?php if (
                $link === 'notifications.php' &&
                $unreadCount > 0
            ): ?>

                <span class="badge">
                    <?= $unreadCount ?>
                </span>

            <?php endif; ?>

        </a>

    <?php endforeach; ?>

    <a class="logout" href="logout.php">
        Logout
    </a>

</div>

<div class="main">

    <div class="header">

        <h1><?= htmlspecialchars($title) ?></h1>

        <h2>Welcome, <?= htmlspecialchars($name) ?>!</h2>

        <p class="role">

            Account Role:
            <?= htmlspecialchars(ucfirst($role)) ?>

        </p>

    </div>

    <div class="cards">

        <?php foreach ($services as $service => $link): ?>

            <a class="card" href="<?= htmlspecialchars($link) ?>">

                <h3>

                    <?= htmlspecialchars($service) ?>

                    <?php if (
                        $link === 'notifications.php' &&
                        $unreadCount > 0
                    ): ?>

                        <span class="badge">
                            <?= $unreadCount ?>
                        </span>

                    <?php endif; ?>

                </h3>

                <?php if ($link === 'notifications.php'): ?>

                    <?php if ($unreadCount > 0): ?>

                        <p class="notification-text">

                            <?= $unreadCount ?>
                            unread notification(s)

                        </p>

                    <?php else: ?>

                        <p>No unread notifications</p>

                    <?php endif; ?>

                <?php else: ?>

                    <p>Library Management System</p>

                <?php endif; ?>

            </a>

        <?php endforeach; ?>

    </div>

</div>

</body>
</html>