-- Library Management System Database
-- Create database
CREATE DATABASE IF NOT EXISTS library_management;
USE library_management;

-- Librarian table
CREATE TABLE librarian (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Books table
CREATE TABLE books (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    isbn VARCHAR(20) UNIQUE NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    available INT NOT NULL DEFAULT 1,
    category VARCHAR(100),
    published_year YEAR,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Students table
CREATE TABLE students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    enrollment_date DATE DEFAULT CURDATE(),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Issue history table
CREATE TABLE issue_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    book_id INT NOT NULL,
    student_id INT NOT NULL,
    issue_date DATE NOT NULL,
    return_date DATE NULL,
    due_date DATE NULL,
    status ENUM('issued', 'returned', 'overdue') DEFAULT 'issued',
    fine DECIMAL(10,2) DEFAULT 0.00,
    issued_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (issued_by) REFERENCES librarian(id)
);

-- Indexes for better performance
CREATE INDEX idx_books_title ON books(title);
CREATE INDEX idx_books_author ON books(author);
CREATE INDEX idx_books_isbn ON books(isbn);
CREATE INDEX idx_students_name ON students(name);
CREATE INDEX idx_students_email ON students(email);
CREATE INDEX idx_issue_book_student ON issue_history(book_id, student_id);
CREATE INDEX idx_issue_status ON issue_history(status);

-- Sample data
-- Insert sample librarian
INSERT INTO librarian (username, password, name, email) VALUES
('librarian', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Library Admin', 'librarian@library.com');
-- Password is 'password' hashed with bcrypt

-- Insert sample books
INSERT INTO books (title, author, isbn, quantity, available, category, published_year) VALUES
('The Great Gatsby', 'F. Scott Fitzgerald', '978-0743273565', 5, 5, 'Fiction', 1925),
('To Kill a Mockingbird', 'Harper Lee', '978-0061120084', 3, 3, 'Fiction', 1960),
('1984', 'George Orwell', '978-0451524935', 4, 4, 'Dystopian', 1949),
('Pride and Prejudice', 'Jane Austen', '978-0141439518', 2, 2, 'Romance', 1813),
('The Catcher in the Rye', 'J.D. Salinger', '978-0316769488', 3, 3, 'Fiction', 1951),
('Harry Potter and the Sorcerer\'s Stone', 'J.K. Rowling', '978-0590353427', 6, 6, 'Fantasy', 1997),
('The Lord of the Rings', 'J.R.R. Tolkien', '978-0544003415', 2, 2, 'Fantasy', 1954),
('Dune', 'Frank Herbert', '978-0441172719', 3, 3, 'Science Fiction', 1965),
('The Hitchhiker\'s Guide to the Galaxy', 'Douglas Adams', '978-0345391803', 4, 4, 'Science Fiction', 1979),
('Sapiens: A Brief History of Humankind', 'Yuval Noah Harari', '978-0062316097', 2, 2, 'Non-Fiction', 2014);

-- Insert sample students
INSERT INTO students (name, email, phone, address) VALUES
('John Doe', 'john.doe@example.com', '123-456-7890', '123 Main St, City, State'),
('Jane Smith', 'jane.smith@example.com', '098-765-4321', '456 Oak Ave, City, State'),
('Bob Johnson', 'bob.johnson@example.com', '555-123-4567', '789 Pine Rd, City, State'),
('Alice Brown', 'alice.brown@example.com', '444-987-6543', '321 Elm St, City, State'),
('Charlie Wilson', 'charlie.wilson@example.com', '777-555-8888', '654 Maple Dr, City, State');

-- Insert sample issue history
INSERT INTO issue_history (book_id, student_id, issue_date, due_date, status, issued_by) VALUES
(1, 1, '2024-01-15', '2024-02-15', 'returned', 1),
(2, 2, '2024-01-20', '2024-02-20', 'returned', 1),
(3, 3, '2024-02-01', '2024-03-01', 'issued', 1),
(4, 4, '2024-02-05', '2024-03-05', 'issued', 1),
(5, 5, '2024-02-10', '2024-03-10', 'overdue', 1);
