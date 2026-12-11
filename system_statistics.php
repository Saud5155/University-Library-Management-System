<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['userId']) ||
    strtolower($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: index.php");
    exit();
}

function getCount($conn, $sql) {
    $result = $conn->query($sql);
    return (int)$result->fetch_row()[0];
}

$stats = [
    'Total Users' => getCount($conn,
        "SELECT COUNT(*) FROM users"),

    'Total Borrowers' => getCount($conn,
        "SELECT COUNT(*) FROM borrower"),

    'Total Librarians' => getCount($conn,
        "SELECT COUNT(*) FROM librarian"),

    'Total Admins' => getCount($conn,
        "SELECT COUNT(*) FROM admin"),

    'Total Books' => getCount($conn,
        "SELECT COUNT(*) FROM book"),

    'Total Copies' => getCount($conn,
        "SELECT COUNT(*) FROM bookcopy"),

    'Available Copies' => getCount($conn,
        "SELECT COUNT(*) FROM bookcopy
         WHERE status = 'Available'"),

    'Borrowed Copies' => getCount($conn,
        "SELECT COUNT(*) FROM bookcopy
         WHERE status = 'Borrowed'"),

    'Total Borrowing Records' => getCount($conn,
        "SELECT COUNT(*) FROM borrowrecord"),

    'Returned Books' => getCount($conn,
        "SELECT COUNT(*) FROM borrowrecord
         WHERE status = 'Returned'"),

    'Total Reservations' => getCount($conn,
        "SELECT COUNT(*) FROM reservation"),

    'Pending Reservations' => getCount($conn,
        "SELECT COUNT(*) FROM reservation
         WHERE status = 'Pending'"),

    'Completed Reservations' => getCount($conn,
        "SELECT COUNT(*) FROM reservation
         WHERE status = 'Completed'"),

    'Cancelled Reservations' => getCount($conn,
        "SELECT COUNT(*) FROM reservation
         WHERE status = 'Cancelled'"),

    'Total Fines' => getCount($conn,
        "SELECT COUNT(*) FROM fine")
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>System Statistics</title>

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

p {
    color: #777;
}

.stats-grid {
    display: grid;
    grid-template-columns:
        repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-top: 30px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    border-left: 5px solid #0b2948;
    box-shadow: 0 3px 8px rgba(0,0,0,0.06);
}

.stat-card h3 {
    color: #555;
    font-size: 16px;
    margin: 0;
}

.stat-card .number {
    font-size: 36px;
    font-weight: bold;
    color: #0b2948;
    margin-top: 15px;
}

</style>
</head>

<body>

<div class="sidebar">

    <h2>📚 University Library</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="manage_users.php">Manage Users</a>
    <a href="view_reports.php">View Reports</a>
    <a href="system_statistics.php">System Statistics</a>
    <a href="logout.php" class="logout">Logout</a>

</div>

<div class="main">

    <h1>System Statistics</h1>

    <p>Monitor library system performance and activity.</p>

    <div class="stats-grid">

        <?php foreach ($stats as $label => $value): ?>

        <div class="stat-card">

            <h3><?= htmlspecialchars($label) ?></h3>

            <div class="number">
                <?= $value ?>
            </div>

        </div>

        <?php endforeach; ?>

    </div>

</div>

</body>
</html>