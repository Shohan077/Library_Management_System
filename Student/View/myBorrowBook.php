<?php
session_start();

// -------------------- Check Login --------------------
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// -------------------- Database Connection --------------------
$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "library_system";

$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// -------------------- Get Current Student --------------------
// -------------------- Get Current Student ID --------------------
$userName = $_SESSION['username'];

$studentQuery = "SELECT user_id, name FROM users WHERE name='$userName' AND role='student' LIMIT 1";
$studentResult = $conn->query($studentQuery);
if(!$studentResult || $studentResult->num_rows==0){
    die("Student not found or not a student role in database. Cannot borrow books.");
}
$studentRow = $studentResult->fetch_assoc();
$student_id = $studentRow['user_id'];
$student_name = $studentRow['name'];


// -------------------- Handle Borrow Book --------------------
if (isset($_POST['borrow_book'])) {
    $book_id = intval($_POST['book_id']);
    $borrow_date = date("Y-m-d H:i:s");
    $due_date = date("Y-m-d", strtotime("+7 days"));

    $stmt = $conn->prepare("SELECT * FROM borrowed_books WHERE student_id=? AND book_id=? AND return_date IS NULL");
    $stmt->bind_param("ii", $student_id, $book_id);
    $stmt->execute();
    $checkResult = $stmt->get_result();
    $stmt->close();

    if ($checkResult->num_rows > 0) {
        $error = "You have already borrowed this book!";
    } else {
        $stmt = $conn->prepare("INSERT INTO borrowed_books (student_id, book_id, borrow_date, due_date, status) VALUES (?, ?, ?, ?, 'borrowed')");
        $stmt->bind_param("iiss", $student_id, $book_id, $borrow_date, $due_date);
        if ($stmt->execute()) {
            $success = "Book borrowed successfully!";
        } else {
            $error = "Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// -------------------- Fetch All Books --------------------
$books = [];
$bookResult = $conn->query("SELECT * FROM books");
if ($bookResult && $bookResult->num_rows > 0) {
    while ($row = $bookResult->fetch_assoc()) {
        $books[] = $row;
    }
}

// -------------------- Fetch Borrowed Books --------------------
$borrowedBooks = [];
$stmt = $conn->prepare("SELECT b.title, bb.borrow_date AS issue_date, bb.due_date
                        FROM borrowed_books bb
                        JOIN books b ON bb.book_id = b.book_id
                        WHERE bb.student_id=? AND bb.return_date IS NULL
                        ORDER BY bb.due_date ASC");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $borrowedBooks[] = $row;
}
$stmt->close();

// -------------------- Summary --------------------
$totalBooks = count($borrowedBooks);
$today = date("Y-m-d");
$pending = 0;
foreach ($borrowedBooks as $b) {
    if ($b['due_date'] < $today) $pending++;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Borrowed Books</title>
    <link rel="stylesheet" href="../CSS/myBorrowBook.css">
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <h2>Student: <?php echo htmlspecialchars($student_name); ?></h2>
    <a href="dashboard.php">🏠 Dashboard</a>
    <a href="book-cat.php">📚 Book Catalog</a>
    <a href="myBorrowBook.php" class="active">📖 My Borrowed</a>
    <a href="profile.php">👤 Profile</a>
    <a href="#" class="logout-link">🚪 Logout</a>
    <form id="logoutForm" method="post" action="logout.php" style="display:none;"></form>
</div>

<!-- Main Content -->
<div class="main">
    <h1>📖 My Borrowed Books</h1>

    <!-- Messages -->
    <?php if (isset($error)): ?>
        <p style="color:red;"><?php echo $error; ?></p>
    <?php elseif (isset($success)): ?>
        <p style="color:green;"><?php echo $success; ?></p>
    <?php endif; ?>

    <!-- Summary Cards -->
    <div class="cards">
        <div class="card">
            <h3>Total Borrowed Books</h3>
            <p><?php echo $totalBooks; ?></p>
        </div>
        <div class="card overdue">
            <h3>Pending Returns</h3>
            <p><?php echo $pending; ?></p>
        </div>
    </div>

    <!-- Available Books Table -->
    <h2>📚 Available Books</h2>
    <table>
        <thead>
            <tr>
                <th>Title</th>
                <th>Author</th>
                <th>Quantity</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($books as $b): ?>
                <tr>
                    <td><?php echo htmlspecialchars($b['title']); ?></td>
                    <td><?php echo htmlspecialchars($b['author']); ?></td>
                    <td><?php echo $b['copies']; ?></td>
                    <td>
                        <form method="post" class="borrow-form" data-title="<?php echo htmlspecialchars($b['title']); ?>">
                            <input type="hidden" name="book_id" value="<?php echo $b['book_id']; ?>">
                            <button type="submit" name="borrow_book">Borrow</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Borrowed Books Table -->
    <h2>📖 My Borrowed Books</h2>
    <table>
        <thead>
            <tr>
                <th>Book Title</th>
                <th>Issue Date</th>
                <th>Due Date</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($totalBooks > 0): ?>
                <?php foreach ($borrowedBooks as $book): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($book['title']); ?></td>
                        <td><?php echo htmlspecialchars($book['issue_date']); ?></td>
                        <td><?php echo htmlspecialchars($book['due_date']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="3" style="text-align:center;">No borrowed books</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Logout confirmation
    document.querySelectorAll('.logout-link').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            if(confirm("Are you sure you want to logout?")) {
                document.getElementById('logoutForm').submit();
            }
        });
    });

    // Borrow confirmation
    document.querySelectorAll('.borrow-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            if(!confirm(`Are you sure you want to borrow "${form.dataset.title}"?`)) e.preventDefault();
        });
    });
});
</script>
</body>
</html>
