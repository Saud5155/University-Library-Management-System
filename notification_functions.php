<?php

function createNotification($conn, $borrowerId, $message) {

    $stmt = $conn->prepare("
        INSERT INTO notification
        (borrowerId, message, notificationDate, isRead)
        VALUES (?, ?, CURDATE(), 0)
    ");

    $stmt->bind_param("is", $borrowerId, $message);

    return $stmt->execute();
}

function getNotifications($conn, $borrowerId) {

    $stmt = $conn->prepare("
        SELECT * FROM notification
        WHERE borrowerId = ?
        ORDER BY notificationId DESC
    ");

    $stmt->bind_param("i", $borrowerId);
    $stmt->execute();

    return $stmt->get_result();
}

function markNotificationAsRead(
    $conn, $notificationId, $borrowerId
) {

    $stmt = $conn->prepare("
        UPDATE notification
        SET isRead = 1
        WHERE notificationId = ?
        AND borrowerId = ?
    ");

    $stmt->bind_param(
        "ii", $notificationId, $borrowerId
    );

    return $stmt->execute();
}

function countUnreadNotifications($conn, $borrowerId) {

    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM notification
        WHERE borrowerId = ?
        AND isRead = 0
    ");

    $stmt->bind_param("i", $borrowerId);
    $stmt->execute();

    $result = $stmt->get_result()->fetch_assoc();

    return (int)$result['total'];
}

function createUniqueNotification(
    $conn, $borrowerId, $message
) {

    $stmt = $conn->prepare("
        SELECT notificationId
        FROM notification
        WHERE borrowerId = ?
        AND message = ?
        LIMIT 1
    ");

    $stmt->bind_param("is", $borrowerId, $message);
    $stmt->execute();

    if ($stmt->get_result()->num_rows === 0) {

        return createNotification(
            $conn, $borrowerId, $message
        );
    }

    return true;
}

function generateDueNotifications($conn, $borrowerId) {

    $stmt = $conn->prepare("
        SELECT br.recordId, br.dueDate, b.title,
        DATEDIFF(br.dueDate, CURDATE()) AS daysLeft
        FROM borrowrecord br
        JOIN bookcopy bc ON br.copyId = bc.copyId
        JOIN book b ON bc.bookId = b.bookId
        WHERE br.borrowerId = ?
        AND br.status = 'Borrowed'
        AND br.returnDate IS NULL
    ");

    $stmt->bind_param("i", $borrowerId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $recordId = $row['recordId'];
        $title = $row['title'];
        $dueDate = $row['dueDate'];
        $daysLeft = (int)$row['daysLeft'];

        if ($daysLeft >= 0 && $daysLeft <= 2) {

            $message =
                "Reminder: '$title' is due on $dueDate. "
                . "Please return it on time. "
                . "(Record #$recordId)";

            createUniqueNotification(
                $conn, $borrowerId, $message
            );
        }

        if ($daysLeft < 0) {

            $message =
                "Overdue: '$title' was due on $dueDate. "
                . "Please return it as soon as possible. "
                . "(Record #$recordId)";

            createUniqueNotification(
                $conn, $borrowerId, $message
            );
        }
    }
}