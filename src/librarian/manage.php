<?php
session_start();

// Disable browser caching to prevent access after logout
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Check if librarian is logged in, redirect to login if not
if (!isset($_SESSION['librarian_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Include the database helper file that contains all database functions
require_once '../../database/helper.php';

$conn = getDBConnection();

// Get the action parameter from URL query string to determine which page to show
// Default to 'dashboard' if no action is specified
$action = $_GET['action'] ?? 'dashboard';
$message = '';

// Main application logic using switch statement to handle different page actions
switch ($action) {
    // ---------- DASHBOARD CASE ----------
    case 'dashboard':
        // Get total count of all books in the library
        $total_books = count(selectData($conn, 'books')['data']);
        // Get count of books currently issued (not returned)
        $total_issued = count(selectData($conn, 'issue_history', ['status' => 'issued'])['data']);
        // Get total count of all students
        $total_students = count(selectData($conn, 'students')['data']);
        // Get all books data for recent books display
        $recent_books_result = selectData($conn, 'books');
        usort($recent_books_result['data'], function($a, $b) { return strtotime($b['created_at']) - strtotime($a['created_at']); });
        $recent_books = array_slice($recent_books_result['data'], 0, 5);
        break;

    // ---------- PROFILE CASE ----------
    case 'profile':
        // Retrieve current librarian's data from database using session ID
        $librarians = selectData($conn, 'librarian', ['id' => $_SESSION['librarian_id']])['data'];
        $librarian = $librarians[0];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';

            // VALIDATION: Check if required fields are filled
            if (empty($name) || empty($email)) {
                $message = 'Name and email are required.';
            }
            // VALIDATION: Verify current password is correct using password_verify
            elseif (!password_verify($current_password, $librarian['password'])) {
                $message = 'Current password is incorrect.';
            } else {
                // Prepare data for database update
                $update_data = ['name' => $name, 'email' => $email];

                // If new password is provided, hash it and add to update data
                if (!empty($new_password)) {
                    $update_data['password'] = password_hash($new_password, PASSWORD_DEFAULT);
                }

                // Update librarian record in database
                $update_result = updateData($conn, 'librarian', $update_data, ['id' => $librarian['id']]);

                // Check if update was successful
                if ($update_result['status']) {
                    $message = 'Profile updated successfully.';
                    // Update session name to reflect changes
                    $_SESSION['librarian_name'] = $name;
                    // Redirect back to profile page with success message
                    header('Location: manage.php?action=profile&message=' . urlencode($message));
                    exit;
                } else {
                    $message = 'Update failed.';
                }
            }
        }
        break;

    // ---------- MANAGE-BOOKS CASE ----------
    case 'manage-books':
        if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
            $delete_result = deleteData($conn, 'books', ['id' => $_GET['delete']]);

            if ($delete_result['status']) {
                header('Location: manage.php?action=manage-books');
                exit;
            } else {
                $message = 'Delete failed.';
            }
        }

        // SEARCH FUNCTIONALITY: Get search term and category filter from URL parameters
        $search = $_GET['search'] ?? '';
        $category_filter = $_GET['category'] ?? '';

        $books = selectData($conn, 'books')['data'];

        // Filter by category if selected
        if ($category_filter) {
            $books = array_filter($books, function($book) use ($category_filter) {
                return ($book['category'] ?? '') === $category_filter;
            });
        }

        // If search term is provided, filter the books array further
        if ($search) {
            $books = array_filter($books, function($book) use ($search) {
                // Search in title, author, or ISBN fields
                return stripos($book['title'], $search) !== false ||
                       stripos($book['author'], $search) !== false ||
                       stripos($book['isbn'], $search) !== false;
            });
        }
        break;

    // ---------- ADD-BOOK CASE ----------
    case 'add-book':
        $book = null;

        if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
            $books_data = selectData($conn, 'books', ['id' => $_GET['edit']])['data'];
            if (count($books_data) === 1) {
                $book = $books_data[0];
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $title = trim($_POST['title'] ?? '');
            $author = trim($_POST['author'] ?? '');
            $isbn = trim($_POST['isbn'] ?? '');
            $quantity = (int)($_POST['quantity'] ?? 0);
            $category = trim($_POST['category'] ?? '');
            $published_year = (int)($_POST['published_year'] ?? 0);

            // VALIDATION: Check if all required fields are filled and quantity is positive
            if (empty($title) || empty($author) || empty($isbn) || $quantity < 1) {
                $message = 'Please fill in all required fields.';
            } else {
                $data = [
                    'title' => $title,
                    'author' => $author,
                    'isbn' => $isbn,
                    'quantity' => $quantity,
                    'available' => $quantity,
                    'category' => $category,
                    'published_year' => $published_year,
                    'created_at' => date('Y-m-d H:i:s')
                ];

                if ($book) {
                    $update_result = updateData($conn, 'books', $data, ['id' => $book['id']]);
                    if ($update_result['status']) {
                        $message = 'Book updated successfully.';
                    } else {
                        $message = 'Update failed.';
                    }
                } else {
                    $insert_result = insertData($conn, 'books', $data);
                    if ($insert_result['status']) {
                        $message = 'Book added successfully.';
                    } else {
                        $message = 'Insert failed.';
                    }
                }
                header('Location: manage.php?action=manage-books');
                exit;
            }
        }
        break;

    // ---------- MANAGE-STUDENTS CASE ----------
    case 'manage-students':
        if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
            $active_issues = selectData($conn, 'issue_history', ['student_id' => $_GET['delete'], 'status' => 'issued'])['data'];

            if (count($active_issues) > 0) {
                $message = 'Cannot delete student with active book issues.';
            } else {
                $delete_result = deleteData($conn, 'students', ['id' => $_GET['delete']]);
                if ($delete_result['status']) {
                    $message = 'Student deleted successfully.';
                } else {
                    $message = 'Delete failed.';
                }
            }
            header('Location: manage.php?action=manage-students&message=' . urlencode($message));
            exit;
        }

        // SEARCH FUNCTIONALITY: Get search term from URL parameters
        $search = $_GET['search'] ?? '';

        $students = selectData($conn, 'students')['data'];

        // If search term is provided, filter the students array
        if ($search) {
            $students = array_filter($students, function($student) use ($search) {
                return stripos($student['name'], $search) !== false ||
                       stripos($student['email'], $search) !== false;
            });
        }
        break;

    // ---------- ADD-STUDENT CASE ----------
    case 'add-student':
        $student = null;

        if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
            $students_data = selectData($conn, 'students', ['id' => $_GET['edit']])['data'];
            if (count($students_data) === 1) {
                $student = $students_data[0];
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $enrollment_date = $_POST['enrollment_date'] ?? date('Y-m-d');
            $status = $_POST['status'] ?? 'active';

            // VALIDATION: Check if required fields (name and email) are filled
            if (empty($name) || empty($email)) {
                $message = 'Please fill in name and email.';
            } else {
                $data = [
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'address' => $address,
                    'enrollment_date' => $enrollment_date,
                    'status' => $status
                ];

                if ($student) {
                    $update_result = updateData($conn, 'students', $data, ['id' => $student['id']]);
                    if ($update_result['status']) {
                        $message = 'Student updated successfully.';
                    } else {
                        $message = 'Update failed.';
                    }
                } else {
                    $insert_result = insertData($conn, 'students', $data);
                    if ($insert_result['status']) {
                        $message = 'Student added successfully.';
                    } else {
                        $message = 'Insert failed.';
                    }
                }
                header('Location: manage.php?action=manage-students');
                exit;
            }
        }
        break;

    // ---------- ISSUE-BOOK CASE ----------
    case 'issue-book':
        $students = selectData($conn, 'students', ['status' => 'active'])['data'];

        $books_data = selectData($conn, 'books')['data'];

        $books = array_filter($books_data, function($book) {
            return $book['available'] > 0;
        });

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $student_id = (int)($_POST['student_id'] ?? 0);
            $book_id = (int)($_POST['book_id'] ?? 0);
            $issue_date = $_POST['issue_date'] ?? date('Y-m-d');
            $due_date = $_POST['due_date'] ?? date('Y-m-d', strtotime('+14 days'));

            // VALIDATION: Check if both student and book are selected
            if (!$student_id || !$book_id) {
                $message = 'Please select a student and a book.';
            } else {
                $book_check = selectData($conn, 'books', ['id' => $book_id])['data'];

                if (count($book_check) === 1 && $book_check[0]['available'] > 0) {
                    $insert_result = insertData($conn, 'issue_history', [
                        'book_id' => $book_id,
                        'student_id' => $student_id,
                        'issue_date' => $issue_date,
                        'due_date' => $due_date,
                        'issued_by' => $_SESSION['librarian_id']
                    ]);

                    if ($insert_result['status']) {
                        $new_available = $book_check[0]['available'] - 1;
                        updateData($conn, 'books', ['available' => $new_available], ['id' => $book_id]);

                        $message = 'Book issued successfully.';
                        header('Location: manage.php?action=issue-book&message=' . urlencode($message));
                        exit;
                    } else {
                        $message = 'Issue failed.';
                    }
                } else {
                    $message = 'Book is no longer available.';
                }
            }
        }
        break;

    // ---------- RETURN-BOOK CASE ----------
    case 'return-book':
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_id'])) {
            $return_id = (int)$_POST['return_id'];
            $fine_amount = isset($_POST['fine_yes']) && $_POST['fine_yes'] === 'yes' ? (float)$_POST['fine_amount'] : 0;

            $update_result = updateData($conn, 'issue_history', [
                'status' => 'returned',
                'return_date' => date('Y-m-d'),
                'fine' => $fine_amount
            ], ['id' => $return_id]);

            if ($update_result['status']) {
                $issue_data = selectData($conn, 'issue_history', ['id' => $return_id])['data'];
                if (count($issue_data) === 1) {
                    $book_id = $issue_data[0]['book_id'];
                    $book_data = selectData($conn, 'books', ['id' => $book_id])['data'];
                    if (count($book_data) === 1) {
                        $new_available = $book_data[0]['available'] + 1;
                        updateData($conn, 'books', ['available' => $new_available], ['id' => $book_id]);
                    }
                }

                $message = 'Book returned successfully.';
                header('Location: manage.php?action=return-book&message=' . urlencode($message));
                exit;
            } else {
                $message = 'Return failed.';
            }
        }

        $show_fine_form = isset($_GET['return']) && is_numeric($_GET['return']);
        if ($show_fine_form) {
            $return_id = $_GET['return'];
            $issue_data = selectData($conn, 'issue_history', ['id' => $return_id])['data'];
            if (count($issue_data) === 1) {
                $book_data = selectData($conn, 'books', ['id' => $issue_data[0]['book_id']])['data'];
                $student_data = selectData($conn, 'students', ['id' => $issue_data[0]['student_id']])['data'];
                if (count($book_data) === 1 && count($student_data) === 1) {
                    $book_title = $book_data[0]['title'];
                    $student_name = $student_data[0]['name'];
                }
            }
        } else {
            $issued_books = executeSelect('
                SELECT ih.id, b.title, s.name as student_name, ih.issue_date, ih.due_date
                FROM issue_history ih
                JOIN books b ON ih.book_id = b.id
                JOIN students s ON ih.student_id = s.id
                WHERE ih.status = "issued"
                ORDER BY ih.issue_date DESC
            ');
        }
        break;

    // ---------- ISSUE-HISTORY CASE ----------
    case 'issue-history':
        if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
            $delete_result = deleteData($conn, 'issue_history', ['id' => $_GET['delete']]);

            if ($delete_result['status']) {
                header('Location: manage.php?action=issue-history');
                exit;
            } else {
                $message = 'Delete failed.';
            }
        }

        $history = executeSelect('
            SELECT ih.id, b.title, s.name as student_name, ih.issue_date, ih.due_date, ih.return_date, ih.status, ih.fine
            FROM issue_history ih
            JOIN books b ON ih.book_id = b.id
            JOIN students s ON ih.student_id = s.id
            ORDER BY ih.issue_date DESC
        ');
        break;

    // ---------- LOGOUT CASE ----------
    // Handle librarian logout by destroying session and redirecting to login page
    case 'logout':
        // Clear all session variables
        session_unset();
        // Destroy the session completely
        session_destroy();
        // Redirect to login page after logout
        header('Location: ../auth/login.php');
        exit;

}

// Include header template to start HTML output
include '../../src/templates/header.php';
?>

<?php switch ($action): ?>
<?php case 'dashboard': ?>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-900 mb-6">Dashboard</h1>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="bg-blue-500 text-white p-6 rounded-lg shadow-md">
            <h3 class="text-lg font-semibold">Total Books</h3>
            <p class="text-3xl font-bold"><?php echo $total_books; ?></p>
        </div>
        <div class="bg-green-500 text-white p-6 rounded-lg shadow-md">
            <h3 class="text-lg font-semibold">Books Issued</h3>
            <p class="text-3xl font-bold"><?php echo $total_issued; ?></p>
        </div>
        <div class="bg-purple-500 text-white p-6 rounded-lg shadow-md">
            <h3 class="text-lg font-semibold">Total Students</h3>
            <p class="text-3xl font-bold"><?php echo $total_students; ?></p>
        </div>
        <div class="bg-yellow-500 text-white p-6 rounded-lg shadow-md">
            <h3 class="text-lg font-semibold">Available Books</h3>
            <p class="text-3xl font-bold"><?php echo $total_books - $total_issued; ?></p>
        </div>
    </div>

    <div class="bg-white p-6 rounded-lg shadow-md">
        <h2 class="text-2xl font-bold mb-4">Recently Added Books</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full table-auto">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Title</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Author</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Added Date</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($recent_books as $book): ?>
                    <tr>
                        <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($book['title']); ?></td>
                        <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($book['author']); ?></td>
                        <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($book['created_at']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php break; ?>
<?php case 'profile': ?>

<div class="max-w-2xl mx-auto">
    <h1 class="text-3xl font-bold text-gray-900 mb-6">My Profile</h1>

    <?php if (isset($_GET['message']) || $message): ?>
        <div class="bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded mb-4">
            <?php echo htmlspecialchars($_GET['message'] ?? $message); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white p-6 rounded-lg shadow-md">
        <form method="post" class="space-y-6">
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Name</label>
                <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="name" name="name" value="<?php echo htmlspecialchars($librarian['name']); ?>" required>
            </div>
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                <input type="email" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="email" name="email" value="<?php echo htmlspecialchars($librarian['email']); ?>" required>
            </div>
            <div>
                <label for="current_password" class="block text-sm font-medium text-gray-700 mb-2">Current Password *</label>
                <input type="password" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="current_password" name="current_password" required>
            </div>
            <div>
                <label for="new_password" class="block text-sm font-medium text-gray-700 mb-2">New Password (leave blank to keep current)</label>
                <input type="password" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="new_password" name="new_password">
            </div>
            <button type="submit" class="w-full bg-blue-500 text-white py-2 px-4 rounded-md hover:bg-blue-600 transition-colors">Update Profile</button>
        </form>
    </div>
</div>

<?php break; ?>
<?php case 'manage-books': ?>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-900 mb-6">Manage Books</h1>

    <?php if (isset($_GET['message'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?php echo htmlspecialchars($_GET['message']); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white p-6 rounded-lg shadow-md mb-6">
        <h2 class="text-2xl font-bold mb-4">Search & Filter Books</h2>
        <form method="get" class="flex gap-4 flex-wrap">
            <input type="hidden" name="action" value="manage-books">
            <input type="text" class="flex-1 px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" name="search" placeholder="Search by title, author, or ISBN" value="<?php echo htmlspecialchars($search); ?>">
            <select class="px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" name="category">
                <option value="">All Categories</option>
                <option value="Fiction" <?php echo $category_filter === 'Fiction' ? 'selected' : ''; ?>>Fiction</option>
                <option value="Non-Fiction" <?php echo $category_filter === 'Non-Fiction' ? 'selected' : ''; ?>>Non-Fiction</option>
                <option value="Science" <?php echo $category_filter === 'Science' ? 'selected' : ''; ?>>Science</option>
                <option value="History" <?php echo $category_filter === 'History' ? 'selected' : ''; ?>>History</option>
                <option value="Biography" <?php echo $category_filter === 'Biography' ? 'selected' : ''; ?>>Biography</option>
                <option value="Children's" <?php echo $category_filter === 'Children\'s' ? 'selected' : ''; ?>>Children's</option>
                <option value="Reference" <?php echo $category_filter === 'Reference' ? 'selected' : ''; ?>>Reference</option>
                <option value="Other" <?php echo $category_filter === 'Other' ? 'selected' : ''; ?>>Other</option>
            </select>
            <input type="submit" class="bg-blue-500 text-white px-6 py-2 rounded-md hover:bg-blue-600 transition-colors" value="Search">
            <a href="manage.php?action=manage-books" class="bg-gray-500 text-white px-6 py-2 rounded-md hover:bg-gray-600 transition-colors">Clear</a>
        </form>
    </div>

    <div class="bg-white p-6 rounded-lg shadow-md">
        <h2 class="text-2xl font-bold mb-4">Books Collection</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full table-auto">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Title</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Author</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ISBN</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Quantity</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Available</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($books)): ?>
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-gray-500">No books found.</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($books as $book): ?>
                        <tr>
                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($book['title']); ?></td>
                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($book['author']); ?></td>
                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($book['isbn']); ?></td>
                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($book['category'] ?? 'N/A'); ?></td>
                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($book['quantity']); ?></td>
                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($book['available']); ?></td>
                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900">
                                <a href="manage.php?action=add-book&edit=<?php echo $book['id']; ?>" class="text-blue-600 hover:text-blue-800 mr-4">Edit</a>
                                <a href="?action=manage-books&delete=<?php echo $book['id']; ?>" onclick="return confirm('Are you sure you want to delete this book?')" class="text-red-600 hover:text-red-800">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php break; ?>
<?php case 'add-book': ?>

<div class="max-w-2xl mx-auto">
    <h1 class="text-3xl font-bold text-gray-900 mb-6"><?php echo $book ? 'Edit Book' : 'Add Book'; ?></h1>

    <?php if ($message): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white p-6 rounded-lg shadow-md">
        <form method="post" class="space-y-6">
            <div>
                <label for="title" class="block text-sm font-medium text-gray-700 mb-2">Title *</label>
                <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="title" name="title" value="<?php echo htmlspecialchars($book['title'] ?? ''); ?>" required>
            </div>
            <div>
                <label for="author" class="block text-sm font-medium text-gray-700 mb-2">Author *</label>
                <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="author" name="author" value="<?php echo htmlspecialchars($book['author'] ?? ''); ?>" required>
            </div>
            <div>
                <label for="isbn" class="block text-sm font-medium text-gray-700 mb-2">ISBN *</label>
                <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="isbn" name="isbn" value="<?php echo htmlspecialchars($book['isbn'] ?? ''); ?>" required>
            </div>
            <div>
                <label for="quantity" class="block text-sm font-medium text-gray-700 mb-2">Quantity *</label>
                <input type="number" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="quantity" name="quantity" value="<?php echo htmlspecialchars($book['quantity'] ?? 1); ?>" min="1" required>
            </div>
            <div>
                <label for="category" class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                <select class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="category" name="category">
                    <option value="" <?php echo empty($book['category']) ? 'selected' : ''; ?>>-- Select Category --</option>
                    <option value="Fiction" <?php echo ($book['category'] ?? '') === 'Fiction' ? 'selected' : ''; ?>>Fiction</option>
                    <option value="Non-Fiction" <?php echo ($book['category'] ?? '') === 'Non-Fiction' ? 'selected' : ''; ?>>Non-Fiction</option>
                    <option value="Science" <?php echo ($book['category'] ?? '') === 'Science' ? 'selected' : ''; ?>>Science</option>
                    <option value="History" <?php echo ($book['category'] ?? '') === 'History' ? 'selected' : ''; ?>>History</option>
                    <option value="Biography" <?php echo ($book['category'] ?? '') === 'Biography' ? 'selected' : ''; ?>>Biography</option>
                    <option value="Children's" <?php echo ($book['category'] ?? '') === 'Children\'s' ? 'selected' : ''; ?>>Children's</option>
                    <option value="Reference" <?php echo ($book['category'] ?? '') === 'Reference' ? 'selected' : ''; ?>>Reference</option>
                    <option value="Other" <?php echo ($book['category'] ?? '') === 'Other' ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
            <div>
                <label for="published_year" class="block text-sm font-medium text-gray-700 mb-2">Published Year</label>
                <input type="number" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="published_year" name="published_year" value="<?php echo htmlspecialchars($book['published_year'] ?? ''); ?>">
            </div>
            <button type="submit" class="w-full bg-blue-500 text-white py-2 px-4 rounded-md hover:bg-blue-600 transition-colors"><?php echo $book ? 'Update Book' : 'Add Book'; ?></button>
        </form>
    </div>
</div>

<?php break; ?>
<?php case 'manage-students': ?>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-900 mb-6">Manage Students</h1>

    <?php if (isset($_GET['message'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?php echo htmlspecialchars($_GET['message']); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white p-6 rounded-lg shadow-md mb-6">
        <h2 class="text-2xl font-bold mb-4">Search Students</h2>
        <form method="get" class="flex gap-4">
            <input type="hidden" name="action" value="manage-students">
            <input type="text" class="flex-1 px-4 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" name="search" placeholder="Search by name or email" value="<?php echo htmlspecialchars($search); ?>">
            <input type="submit" class="bg-blue-500 text-white px-6 py-2 rounded-md hover:bg-blue-600 transition-colors" value="Search">
            <a href="manage.php?action=manage-students" class="bg-gray-500 text-white px-6 py-2 rounded-md hover:bg-gray-600 transition-colors">Clear</a>
        </form>
    </div>

    <div class="bg-white p-6 rounded-lg shadow-md">
        <h2 class="text-2xl font-bold mb-4">Students List</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full table-auto">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Phone</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Enrollment Date</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($students)): ?>
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">No students found.</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($students as $student): ?>
                        <tr>
                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($student['name']); ?></td>
                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($student['email']); ?></td>
                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($student['phone'] ?? 'N/A'); ?></td>
                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($student['enrollment_date']); ?></td>
                            <td class="px-4 py-2 whitespace-nowrap">
                                <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo $student['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                    <?php echo htmlspecialchars($student['status']); ?>
                                </span>
                            </td>
                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900">
                                <a href="manage.php?action=add-student&edit=<?php echo $student['id']; ?>" class="text-blue-600 hover:text-blue-800 mr-4">Edit</a>
                                <a href="?action=manage-students&delete=<?php echo $student['id']; ?>" onclick="return confirm('Are you sure you want to delete this student?')" class="text-red-600 hover:text-red-800">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php break; ?>
<?php case 'add-student': ?>

<div class="max-w-2xl mx-auto">
    <h1 class="text-3xl font-bold text-gray-900 mb-6"><?php echo $student ? 'Edit Student' : 'Add Student'; ?></h1>

    <?php if ($message): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white p-6 rounded-lg shadow-md">
        <form method="post" class="space-y-6">
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-2">Name *</label>
                <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="name" name="name" value="<?php echo htmlspecialchars($student['name'] ?? ''); ?>" required>
            </div>
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                <input type="email" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="email" name="email" value="<?php echo htmlspecialchars($student['email'] ?? ''); ?>" required>
            </div>
            <div>
                <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                <input type="text" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="phone" name="phone" value="<?php echo htmlspecialchars($student['phone'] ?? ''); ?>">
            </div>
            <div>
                <label for="address" class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                <textarea class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="address" name="address"><?php echo htmlspecialchars($student['address'] ?? ''); ?></textarea>
            </div>
            <div>
                <label for="enrollment_date" class="block text-sm font-medium text-gray-700 mb-2">Enrollment Date</label>
                <input type="date" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="enrollment_date" name="enrollment_date" value="<?php echo htmlspecialchars($student['enrollment_date'] ?? date('Y-m-d')); ?>">
            </div>
            <div>
                <label for="status" class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <select class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="status" name="status">
                    <option value="active" <?php echo ($student['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo ($student['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            <button type="submit" class="w-full bg-blue-500 text-white py-2 px-4 rounded-md hover:bg-blue-600 transition-colors"><?php echo $student ? 'Update Student' : 'Add Student'; ?></button>
        </form>
    </div>
</div>

<?php break; ?>
<?php case 'issue-book': ?>

<div class="max-w-2xl mx-auto">
    <h1 class="text-3xl font-bold text-gray-900 mb-6">Issue Book</h1>

    <?php if (isset($_GET['message']) || $message): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?php echo htmlspecialchars($_GET['message'] ?? $message); ?>
        </div>
    <?php endif; ?>

    <div class="bg-white p-6 rounded-lg shadow-md">
        <form method="post" class="space-y-6">
            <div>
                <label for="student_id" class="block text-sm font-medium text-gray-700 mb-2">Select Student *</label>
                <select class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="student_id" name="student_id" required>
                    <option value="">-- Select Student --</option>
                    <?php foreach ($students as $student): ?>
                        <option value="<?php echo $student['id']; ?>"><?php echo htmlspecialchars($student['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="book_id" class="block text-sm font-medium text-gray-700 mb-2">Select Book *</label>
                <select class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="book_id" name="book_id" required>
                    <option value="">-- Select Book --</option>
                    <?php foreach ($books as $book): ?>
                        <option value="<?php echo $book['id']; ?>"><?php echo htmlspecialchars($book['title']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="issue_date" class="block text-sm font-medium text-gray-700 mb-2">Issue Date</label>
                <input type="date" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="issue_date" name="issue_date" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div>
                <label for="due_date" class="block text-sm font-medium text-gray-700 mb-2">Due Date</label>
                <input type="date" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="due_date" name="due_date" value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>" required>
            </div>
            <button type="submit" class="w-full bg-blue-500 text-white py-2 px-4 rounded-md hover:bg-blue-600 transition-colors">Issue Book</button>
        </form>
    </div>
</div>

<?php break; ?>
<?php case 'return-book': ?>

<?php if ($show_fine_form): ?>
    <!-- Fine handling form when returning a specific book -->
    <div class="max-w-2xl mx-auto">
        <h1 class="text-3xl font-bold text-gray-900 mb-6">Return Book</h1>
        <div class="bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-xl font-semibold mb-4">Returning: <?php echo htmlspecialchars($book_title); ?> to <?php echo htmlspecialchars($student_name); ?></h2>

            <?php if ($message): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="post" class="space-y-6">
                <input type="hidden" name="return_id" value="<?php echo $return_id; ?>">

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Is there any fine for this return?</label>
                    <div class="space-y-2">
                        <label class="flex items-center">
                            <input type="radio" name="fine_yes" value="no" id="fine_no" checked class="mr-2">
                            No fine
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="fine_yes" value="yes" id="fine_yes" class="mr-2">
                            Yes, there is a fine
                        </label>
                    </div>
                </div>

                <div id="fine_amount_div" class="hidden">
                    <label for="fine_amount" class="block text-sm font-medium text-gray-700 mb-2">Fine Amount (₹)</label>
                    <input type="number" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" id="fine_amount" name="fine_amount" step="0.01" min="0" value="0">
                </div>

                <button type="submit" class="w-full bg-green-500 text-white py-2 px-4 rounded-md hover:bg-green-600 transition-colors">Complete Return</button>
                <a href="manage.php?action=return-book" class="block text-center mt-2 text-blue-600 hover:text-blue-800">Cancel</a>
            </form>
        </div>
    </div>

    <!-- JavaScript to show/hide fine amount input -->
    <script>
        document.getElementById('fine_yes').addEventListener('change', function() {
            document.getElementById('fine_amount_div').classList.remove('hidden');
        });
        document.getElementById('fine_no').addEventListener('change', function() {
            document.getElementById('fine_amount_div').classList.add('hidden');
        });
    </script>
<?php else: ?>
    <!-- Display issued books table when not processing a specific return -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-6">Return Book</h1>

        <?php if (isset($_GET['message'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <?php echo htmlspecialchars($_GET['message']); ?>
            </div>
        <?php endif; ?>

        <div class="bg-white p-6 rounded-lg shadow-md">
            <h2 class="text-2xl font-bold mb-4">Issued Books</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full table-auto">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Book Title</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student Name</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Issue Date</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due Date</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($issued_books)): ?>
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-500">No issued books to return.</td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($issued_books as $issue): ?>
                            <tr>
                                <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($issue['title']); ?></td>
                                <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($issue['student_name']); ?></td>
                                <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($issue['issue_date']); ?></td>
                                <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($issue['due_date']); ?></td>
                                <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900">
                                    <a href="?action=return-book&return=<?php echo $issue['id']; ?>" class="bg-green-500 text-white px-4 py-2 rounded-md hover:bg-green-600 transition-colors">Return</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php break; ?>
<?php case 'issue-history': ?>

<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-900 mb-6">Issue History</h1>

    <div class="bg-white p-6 rounded-lg shadow-md">
        <h2 class="text-2xl font-bold mb-4">All Issue Records</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full table-auto">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Book Title</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student Name</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Issue Date</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due Date</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Return Date</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fine</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($history)): ?>
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-gray-500">No issue history found.</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($history as $record): ?>
                        <tr>
                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($record['title']); ?></td>
                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($record['student_name']); ?></td>
                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($record['issue_date']); ?></td>
                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($record['due_date']); ?></td>
                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($record['return_date'] ?? 'Not returned'); ?></td>
                            <td class="px-4 py-2 whitespace-nowrap">
                                <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo $record['status'] === 'returned' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                    <?php echo htmlspecialchars($record['status']); ?>
                                </span>
                            </td>
                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($record['fine'] ?? 'N/A'); ?></td>
                            <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-900">
                                <a href="?action=issue-history&delete=<?php echo $record['id']; ?>" onclick="return confirm('Are you sure you want to delete this issue history record?')" class="text-red-600 hover:text-red-800">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php break; ?>
<?php endswitch; ?>

<?php
include '../../src/templates/footer.php';
?>
