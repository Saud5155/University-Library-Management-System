# University Library Management System

## Project Overview

The University Library Management System is a web-based
application designed to automate library operations,
manage books, borrowing, reservations, fines, users,
and notifications.

## Technologies Used

- HTML
- CSS
- JavaScript
- PHP
- MySQL
- XAMPP
- Visual Studio Code
- StarUML

## User Roles

### Borrower
- Search and view books.
- Reserve unavailable books.
- View borrowed books.
- Track reservations.
- View fines.
- Receive and read notifications.

### Librarian
- Add, edit, and delete books.
- Manage book copies.
- Process borrowing and returning.
- Manage book reservations.
- Calculate late return fines.

### Administrator
- Add, edit, and delete users.
- Manage user accounts.
- View system reports.
- View library statistics.

## System Features

- User authentication.
- Role-based access control.
- Password hashing.
- Book inventory management.
- Automatic late return fine calculation.
- Reservation management.
- Due date and overdue notifications.
- Database transaction management.
- CSRF protection.

## Database Tables

- Users
- Admin
- Librarian
- Borrower
- Book
- BookCopy
- BorrowRecord
- Reservation
- Fine
- Notification

## System Architecture

The system uses a layered architecture:

1. Presentation Layer
2. Business Logic Layer
3. Data Access Layer
4. Database Layer

## Installation and Setup

1. Install XAMPP.
2. Copy the library_system folder into C:/xampp/htdocs/.
3. Start Apache and MySQL using XAMPP Control Panel.
4. Open http://localhost/phpmyadmin.
5. Create a database named library_system.
6. Import the library_system.sql file.
7. Configure the database connection in db.php.
8. Open http://localhost/library_system/ in your browser.
9. Log in using a configured user account.

## System Testing

The main system functions were tested successfully,
including authentication, access control, book management,
borrowing, returning, reservations, fines, notifications,
user management, reports, and statistics.

## Limitations

Due date and overdue notifications are generated when
the borrower opens the dashboard or notifications page.

## Project Status

Implementation and functional testing completed.

## Project Purpose

This project was developed for academic purposes as
a university software development project.