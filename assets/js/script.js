// Custom JavaScript for Library Management System

// Execute when DOM is fully loaded
$(document).ready(function() {
    // AJAX search for books - handles form submission
    $('#search-books-form').on('submit', function(e) {
        e.preventDefault(); // Prevent default form submission
        const searchValue = $(this).find('input[name="search"]').val();
        // Make AJAX GET request to fetch filtered books
        $.getJSON('../ajax-get-books.php', { search: searchValue })
            .done(function(books) {
                updateBooksTable(books); // Update table with results
            })
            .fail(function(jqXHR, textStatus, errorThrown) {
                console.error('Error:', textStatus, errorThrown);
                alert('Error loading books. Please try again.');
            });
    });

    // AJAX search for students - handles form submission
    $('#search-students-form').on('submit', function(e) {
        e.preventDefault(); // Prevent default form submission
        const searchValue = $(this).find('input[name="search"]').val();
        // Make AJAX GET request to fetch filtered students
        $.getJSON('../ajax-get-students.php', { search: searchValue })
            .done(function(students) {
                updateStudentsTable(students); // Update table with results
            })
            .fail(function(jqXHR, textStatus, errorThrown) {
                console.error('Error:', textStatus, errorThrown);
                alert('Error loading students. Please try again.');
            });
    });
});

// Function to update books table with AJAX data
function updateBooksTable(books) {
    const $tbody = $('#books-table-body');
    if ($tbody.length === 0) return; // Exit if table doesn't exist
    
    $tbody.empty(); // Clear existing rows
    if (books.length === 0) {
        $tbody.html('<tr><td colspan="6" class="text-center">No books found.</td></tr>');
    } else {
        // Loop through books and create table rows
        books.forEach(book => {
            const row = `
                <tr>
                    <td>${escapeHtml(book.title)}</td>
                    <td>${escapeHtml(book.author)}</td>
                    <td>${escapeHtml(book.isbn)}</td>
                    <td>${escapeHtml(book.quantity)}</td>
                    <td>${escapeHtml(book.available)}</td>
                    <td>
                        <a href="add-book.php?edit=${book.id}" class="btn btn-sm btn-primary">Edit</a>
                        <a href="?delete=${book.id}" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this book?')">Delete</a>
                    </td>
                </tr>`;
            $tbody.append(row);
        });
    }
}

// Function to update students table with AJAX data
function updateStudentsTable(students) {
    const $tbody = $('#students-table-body');
    if ($tbody.length === 0) return; // Exit if table doesn't exist
    
    $tbody.empty(); // Clear existing rows
    if (students.length === 0) {
        $tbody.html('<tr><td colspan="5" class="text-center">No students found.</td></tr>');
    } else {
        // Loop through students and create table rows
        students.forEach(student => {
            const row = `
                <tr>
                    <td>${escapeHtml(student.name)}</td>
                    <td>${escapeHtml(student.email)}</td>
                    <td>${escapeHtml(student.phone || '')}</td>
                    <td>${escapeHtml(student.status)}</td>
                    <td>
                        <a href="add-student.php?edit=${student.id}" class="btn btn-sm btn-primary">Edit</a>
                        <a href="?delete=${student.id}" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this student?')">Delete</a>
                    </td>
                </tr>`;
            $tbody.append(row);
        });
    }
}

// Function to escape HTML characters for security
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Example: Additional JS can be added here
