<?php
session_start();
require_once 'db.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare(
        "SELECT * FROM users WHERE email = ?"
    );
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {

        $userId = $user['userId'];
        $roles = [];

        foreach (['admin', 'librarian', 'borrower'] as $role) {
            $check = $conn->prepare(
                "SELECT userId FROM $role WHERE userId = ?"
            );
            $check->bind_param("i", $userId);
            $check->execute();

            if ($check->get_result()->num_rows > 0) {
                $roles[] = $role;
            }
            $check->close();
        }

        if (count($roles) === 1) {
            session_regenerate_id(true);

            $_SESSION['userId'] = $userId;
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $roles[0];

            header("Location: dashboard.php");
            exit;
        }

        $error = "Invalid account role.";

    } else {
        $error = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library System - Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="login-container">

    <div class="left-panel">
        <div class="logo">&#128218;</div>
        <h1>University Library<br>Management System</h1>
        <p>Discover, Borrow, and Learn.</p>
    </div>

    <div class="right-panel">
        <form method="POST" class="login-form">

            <h2>Welcome Back</h2>
            <p>Sign in to access your account.</p>

            <?php if ($error): ?>
                <div class="error">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <label>Email Address</label>
            <input type="email" name="email"
                   placeholder="Enter your email" required>

            <label>Password</label>
            <input type="password" name="password"
                   placeholder="Enter your password" required>

            <button type="submit">Sign In</button>

            <div class="footer">
                University Library Management System
            </div>

        </form>
    </div>

</div>

</body>
</html>