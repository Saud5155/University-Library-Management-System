<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['userId']) ||
    strtolower($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: index.php");
    exit();
}

$borrowings = $conn->query("
    SELECT * FROM borrowrecord
    ORDER BY recordId DESC
");

$returns = $conn->query("
    SELECT * FROM borrowrecord
    WHERE status = 'Returned'
    ORDER BY returnDate DESC
");

$reservations = $conn->query("
    SELECT * FROM reservation
    ORDER BY reservationId DESC
");

$fines = $conn->query("
    SELECT * FROM fine
");

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function showReport($result) {

    if (!$result) {
        echo '<p>Unable to load report.</p>';
        return;
    }

    if ($result->num_rows === 0) {
        echo '<p>No records found.</p>';
        return;
    }

    echo '<table><thead><tr>';

    foreach ($result->fetch_fields() as $field) {
        echo '<th>' . e($field->name) . '</th>';
    }

    echo '</tr></thead><tbody>';

    while ($row = $result->fetch_assoc()) {
        echo '<tr>';

        foreach ($row as $value) {
            echo '<td>' . e($value ?? '-') . '</td>';
        }

        echo '</tr>';
    }

    echo '</tbody></table>';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>View Reports</title>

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

h1, h2 {
    color: #0b2948;
}

p {
    color: #777;
}

.report {
    background: white;
    padding: 25px;
    border-radius: 8px;
    margin-top: 25px;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

th {
    background: #0b2948;
    color: white;
    padding: 15px;
}

td {
    padding: 15px;
    text-align: center;
    border-bottom: 1px solid #ddd;
}

tr:hover {
    background: #f1f5f9;
}

button {
    background: #0b2948;
    color: white;
    padding: 12px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

@media print {
    .sidebar, button {
        display: none;
    }

    .main {
        margin-left: 0;
        padding: 0;
    }

    .report {
        break-inside: avoid;
    }
}

</style>
</head>

<body>

<div class="sidebar">

    <h2 style="color:white;">📚 University Library</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="manage_users.php">Manage Users</a>
    <a href="view_reports.php">View Reports</a>
    <a href="system_statistics.php">System Statistics</a>
    <a href="logout.php" class="logout">Logout</a>

</div>

<div class="main">

    <h1>View Reports</h1>

    <p>View library borrowing, return, reservation and fine reports.</p>

    <button onclick="window.print()">Print Reports</button>

    <div class="report">

        <h2>Borrowing Report</h2>

        <?php showReport($borrowings); ?>

    </div>

    <div class="report">

        <h2>Returned Books Report</h2>

        <?php showReport($returns); ?>

    </div>

    <div class="report">

        <h2>Reservations Report</h2>

        <?php showReport($reservations); ?>

    </div>

    <div class="report">

        <h2>Fines Report</h2>

        <?php showReport($fines); ?>

    </div>

</div>

</body>
</html>