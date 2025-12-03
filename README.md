# Library Management System

A complete PHP + MySQL library management system for librarians to manage books, students, and book issuances.

## Features

- Librarian authentication
- Book management (add, edit, delete, search, view)
- Student management (add, edit, delete, search, view)
- Book issuing and returning
- Issue history tracking
- Dashboard with statistics
- Profile management

## Technologies

- PHP (procedural)
- MySQL
- HTML5, CSS3, Bootstrap 5
- JavaScript

## Setup Instructions

1. **Import Database**:
   - Create a MySQL database named `library_management`
   - Import the `database/library.sql` file

2. **Configure Database**:
   - Edit `config.php` and update database credentials if needed
   - Default: localhost, root, no password

3. **Run the Application**:
   - Place the project in your web server's document root (e.g., `htdocs/libraryManagementSystem`)
   - Access via browser: `http://localhost/libraryManagementSystem`
   - Login with username: `librarian`, password: `password`

4. **Default Login**:
   - Username: librarian
   - Password: password

## Project Structure

```
library-management-system/
├── index.php                 # Entry point, redirects to login
├── login.php                 # Librarian login
├── logout.php                # Logout
├── config.php                # Database configuration
├── sql-handler.php           # Database helper functions
├── librarian/                # Librarian pages
│   ├── dashboard.php         # Statistics dashboard
│   ├── manage-books.php      # Book listing and search
│   ├── add-book.php          # Add/edit books
│   ├── manage-students.php   # Student listing and search
│   ├── add-student.php       # Add/edit students
│   ├── issue-book.php        # Issue books
│   ├── return-book.php       # Return books
│   ├── issue-history.php     # View issue history
│   └── profile.php           # Librarian profile
├── includes/                 # Shared components
│   ├── header.php            # HTML head and Bootstrap
│   ├── sidebar.php           # Navigation sidebar
│   └── footer.php            # HTML footer
├── assets/                   # Static assets
│   ├── css/style.css         # Custom styles
│   ├── js/script.js          # Custom JavaScript
│   └── img/                  # Images (empty)
└── database/                 # Database files
    └── library.sql           # SQL dump
```

## Security Notes

- Uses prepared statements for all database queries
- Passwords are hashed with bcrypt
- Session-based authentication
- Input validation on forms

## Usage

1. Login as librarian
2. Use sidebar navigation to access different sections
3. Manage books and students
4. Issue and return books
5. View history and statistics

The system automatically updates book availability when issuing/returning books and prevents deletion of students with active book issues.
