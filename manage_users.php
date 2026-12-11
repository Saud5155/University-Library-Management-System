<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['userId']) ||
    strtolower($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: index.php");
    exit();
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

$message = '';
$error = '';
$currentUserId = (int)$_SESSION['userId'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        if (!hash_equals(
            $_SESSION['csrf'],
            $_POST['csrf'] ?? ''
        )) {
            throw new Exception('Invalid request.');
        }

        $action = $_POST['action'] ?? '';
        $userId = (int)($_POST['userId'] ?? 0);

        $conn->begin_transaction();

        if ($action === 'edit' || $action === 'delete') {

            $user = $conn->query("
                SELECT userId FROM users
                WHERE userId = $userId
                FOR UPDATE
            ")->fetch_assoc();

            if (!$user) {
                throw new Exception('User not found.');
            }
        }

        // Add or edit user

        if ($action === 'add' || $action === 'edit') {

            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($name === '' ||
                !filter_var($email, FILTER_VALIDATE_EMAIL)) {

                throw new Exception(
                    'Enter a valid name and email.'
                );
            }

            if ($action === 'add') {

                $role = $_POST['role'] ?? '';

                if (!in_array(
                    $role,
                    ['Admin', 'Librarian', 'Borrower'],
                    true
                )) {
                    throw new Exception('Invalid role.');
                }

                if (strlen($password) < 8) {
                    throw new Exception(
                        'Password must contain at least 8 characters.'
                    );
                }

                $hash = password_hash(
                    $password, PASSWORD_DEFAULT
                );

                $stmt = $conn->prepare("
                    INSERT INTO users
                    (name, email, password)
                    VALUES (?, ?, ?)
                ");

                $stmt->bind_param(
                    "sss", $name, $email, $hash
                );

                $stmt->execute();

                $userId = $conn->insert_id;

                if ($role === 'Admin') {

                    $stmt = $conn->prepare("
                        INSERT INTO admin (userId)
                        VALUES (?)
                    ");

                } elseif ($role === 'Librarian') {

                    $stmt = $conn->prepare("
                        INSERT INTO librarian (userId)
                        VALUES (?)
                    ");

                } else {

                    $stmt = $conn->prepare("
                        INSERT INTO borrower
                        (userId, maxBooks)
                        VALUES (?, 3)
                    ");
                }

                $stmt->bind_param("i", $userId);
                $stmt->execute();

                $message = 'User added successfully!';

            } else {

                if ($password !== '') {

                    if (strlen($password) < 8) {
                        throw new Exception(
                            'Password must contain at least 8 characters.'
                        );
                    }

                    $hash = password_hash(
                        $password, PASSWORD_DEFAULT
                    );

                    $stmt = $conn->prepare("
                        UPDATE users
                        SET name=?, email=?, password=?
                        WHERE userId=?
                    ");

                    $stmt->bind_param(
                        "sssi",
                        $name,
                        $email,
                        $hash,
                        $userId
                    );

                } else {

                    $stmt = $conn->prepare("
                        UPDATE users
                        SET name=?, email=?
                        WHERE userId=?
                    ");

                    $stmt->bind_param(
                        "ssi",
                        $name,
                        $email,
                        $userId
                    );
                }

                $stmt->execute();

                $message = 'User updated successfully!';
            }

        // Delete user

        } elseif ($action === 'delete') {

            if ($userId === $currentUserId) {
                throw new Exception(
                    'You cannot delete your own account.'
                );
            }

            // Check borrower records

            $borrower = $conn->query("
                SELECT borrowerId
                FROM borrower
                WHERE userId = $userId
                FOR UPDATE
            ")->fetch_assoc();

            if ($borrower) {

                $borrowerId = (int)$borrower['borrowerId'];

                $borrowRecords = $conn->query("
                    SELECT COUNT(*) AS total
                    FROM borrowrecord
                    WHERE borrowerId = $borrowerId
                ")->fetch_assoc();

                $reservations = $conn->query("
                    SELECT COUNT(*) AS total
                    FROM reservation
                    WHERE borrowerId = $borrowerId
                ")->fetch_assoc();

                $notifications = $conn->query("
                    SELECT COUNT(*) AS total
                    FROM notification
                    WHERE borrowerId = $borrowerId
                ")->fetch_assoc();

                if (
                    (int)$borrowRecords['total'] > 0 ||
                    (int)$reservations['total'] > 0 ||
                    (int)$notifications['total'] > 0
                ) {

                    throw new Exception(
                        'Cannot delete borrower with existing library records.'
                    );
                }
            }

            // Check librarian records

            $librarian = $conn->query("
                SELECT librarianId
                FROM librarian
                WHERE userId = $userId
                FOR UPDATE
            ")->fetch_assoc();

            if ($librarian) {

                $librarianId = (int)$librarian['librarianId'];

                $records = $conn->query("
                    SELECT COUNT(*) AS total
                    FROM borrowrecord
                    WHERE librarianId = $librarianId
                ")->fetch_assoc();

                if ((int)$records['total'] > 0) {

                    throw new Exception(
                        'Cannot delete librarian with existing borrowing records.'
                    );
                }
            }

            // Delete role records first

            $stmt = $conn->prepare("
                DELETE FROM borrower
                WHERE userId = ?
            ");

            $stmt->bind_param("i", $userId);
            $stmt->execute();

            $stmt = $conn->prepare("
                DELETE FROM librarian
                WHERE userId = ?
            ");

            $stmt->bind_param("i", $userId);
            $stmt->execute();

            $stmt = $conn->prepare("
                DELETE FROM admin
                WHERE userId = ?
            ");

            $stmt->bind_param("i", $userId);
            $stmt->execute();

            // Delete user account

            $stmt = $conn->prepare("
                DELETE FROM users
                WHERE userId = ?
            ");

            $stmt->bind_param("i", $userId);
            $stmt->execute();

            $message = 'User deleted successfully!';

        } else {

            throw new Exception('Invalid action.');
        }

        $conn->commit();

        if ($action === 'edit' &&
            $userId === $currentUserId) {
            $_SESSION['name'] = $name;
        }

        $_SESSION['users_message'] = $message;

        header("Location: manage_users.php");
        exit();

    } catch (Throwable $e) {

        $conn->rollback();

        $error = get_class($e) === Exception::class
            ? $e->getMessage()
            : 'Database error. Check user information and related records.';
    }
}

if (isset($_SESSION['users_message'])) {

    $message = $_SESSION['users_message'];

    unset($_SESSION['users_message']);
}

$sql = "
    SELECT u.userId, u.name, u.email,

    CASE
        WHEN a.adminId IS NOT NULL THEN 'Admin'
        WHEN l.librarianId IS NOT NULL THEN 'Librarian'
        WHEN b.borrowerId IS NOT NULL THEN 'Borrower'
        ELSE 'Unknown'
    END AS role

    FROM users u

    LEFT JOIN admin a
    ON u.userId = a.userId

    LEFT JOIN librarian l
    ON u.userId = l.userId

    LEFT JOIN borrower b
    ON u.userId = b.userId

    ORDER BY u.userId
";

$result = $conn->query($sql);

function e($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Manage Users</title>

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

.sidebar a:hover,
.sidebar .active {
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

.sidebar h2 {
    color: white;
}

p {
    color: #777;
}

table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    margin-top: 25px;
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

.form-box {
    background: white;
    padding: 25px;
    border-radius: 8px;
    margin-bottom: 30px;
}

input, select {
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 5px;
    margin: 5px;
}

button {
    background: #0b2948;
    color: white;
    padding: 12px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

button:hover {
    opacity: 0.85;
}

.edit {
    background: #2563eb;
}

.delete {
    background: #dc3545;
}

.cancel {
    background: #64748b;
}

.message {
    background: #dcfce7;
    color: #166534;
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
}

.actions {
    display: flex;
    justify-content: center;
    gap: 8px;
    flex-wrap: wrap;
}

.actions form {
    margin: 0;
}

.current-account {
    color: #64748b;
    font-size: 12px;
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

    <a href="manage_users.php" class="active">
        Manage Users
    </a>

    <a href="view_reports.php">View Reports</a>

    <a href="system_statistics.php">
        System Statistics
    </a>

    <a href="logout.php" class="logout">Logout</a>

</div>

<div class="main">

    <h1>Manage Users</h1>

    <p>View and manage library system users.</p>

    <?php if ($message !== ''): ?>

        <div class="message">
            <?= e($message) ?>
        </div>

    <?php endif; ?>

    <?php if ($error !== ''): ?>

        <div class="error">
            <?= e($error) ?>
        </div>

    <?php endif; ?>

    <div class="form-box">

        <h2 id="formTitle">Add New User</h2>

        <form method="POST">

            <input type="hidden" name="csrf"
                   value="<?= e($_SESSION['csrf']) ?>">

            <input type="hidden" name="action"
                   id="action" value="add">

            <input type="hidden" name="userId"
                   id="userId">

            <input type="text" name="name"
                   id="name"
                   placeholder="Full Name"
                   maxlength="100" required>

            <input type="email" name="email"
                   id="email"
                   placeholder="Email"
                   maxlength="100" required>

            <input type="password" name="password"
                   id="password"
                   placeholder="Password"
                   minlength="8" required>

            <select name="role" id="role">

                <option value="Borrower">
                    Borrower
                </option>

                <option value="Librarian">
                    Librarian
                </option>

                <option value="Admin">
                    Admin
                </option>

            </select>

            <button type="submit" id="submitButton">
                Add User
            </button>

            <button type="button"
                    class="cancel"
                    onclick="resetForm()">
                Cancel
            </button>

        </form>

    </div>

    <h2>User Records</h2>

    <div class="table-wrapper">

        <table>

            <tr>
                <th>User ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Actions</th>
            </tr>

            <?php while ($row = $result->fetch_assoc()): ?>

            <tr>

                <td><?= e($row['userId']) ?></td>

                <td><?= e($row['name']) ?></td>

                <td><?= e($row['email']) ?></td>

                <td><?= e($row['role']) ?></td>

                <td>

                    <div class="actions">

                        <button type="button"
                            class="edit"
                            data-id="<?= e($row['userId']) ?>"
                            data-name="<?= e($row['name']) ?>"
                            data-email="<?= e($row['email']) ?>"
                            data-role="<?= e($row['role']) ?>"
                            onclick="editUser(this)">

                            Edit

                        </button>

                        <?php if (
                            (int)$row['userId'] !== $currentUserId
                        ): ?>

                            <form method="POST"
                            onsubmit="return confirm('Are you sure you want to delete this user?');">

                                <input type="hidden"
                                    name="csrf"
                                    value="<?= e($_SESSION['csrf']) ?>">

                                <input type="hidden"
                                    name="action"
                                    value="delete">

                                <input type="hidden"
                                    name="userId"
                                    value="<?= e($row['userId']) ?>">

                                <button type="submit"
                                        class="delete">

                                    Delete

                                </button>

                            </form>

                        <?php else: ?>

                            <span class="current-account">
                                Your Account
                            </span>

                        <?php endif; ?>

                    </div>

                </td>

            </tr>

            <?php endwhile; ?>

        </table>

    </div>

</div>

<script>

function editUser(button) {

    document.getElementById('formTitle').textContent =
        'Edit User';

    document.getElementById('action').value =
        'edit';

    document.getElementById('userId').value =
        button.dataset.id;

    document.getElementById('name').value =
        button.dataset.name;

    document.getElementById('email').value =
        button.dataset.email;

    document.getElementById('role').value =
        button.dataset.role;

    document.getElementById('role').disabled =
        true;

    let password = document.getElementById('password');

    password.value = '';
    password.required = false;

    password.placeholder =
        'New Password (Optional)';

    document.getElementById('submitButton').textContent =
        'Update User';

    window.scrollTo(0, 0);
}

function resetForm() {

    window.location.href = 'manage_users.php';
}

</script>

</body>
</html>