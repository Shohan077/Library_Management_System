<?php
session_start();

if(!isset($_SESSION['username'])){
    header("Location: login.php");
    exit();
}

// -------------------- Database Connection --------------------
$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "library_system";

$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// -------------------- Get current student --------------------
$userName = $_SESSION['username']; // now username is unique identifier

$studentQuery = "SELECT user_id, name FROM users WHERE name='$userName' AND role='student' LIMIT 1";
$studentResult = $conn->query($studentQuery);
if(!$studentResult || $studentResult->num_rows==0){
    die("Student not found or not a student role in database.");
}
$studentRow = $studentResult->fetch_assoc();
$student_id = $studentRow['user_id'];
$student_name = $studentRow['name']; // for sidebar display


// -------------------- Total Borrowed Books --------------------
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM borrowed_books WHERE student_id=? AND return_date IS NULL");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$totalBooksResult = $stmt->get_result();
$totalBooks = $totalBooksResult->fetch_assoc()['total'] ?? 0;
$stmt->close();

// -------------------- Pending Requests --------------------
$stmt = $conn->prepare("SELECT COUNT(*) as pending FROM borrow_requests WHERE student_id=? AND status='pending'");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$pendingResult = $stmt->get_result();
$pendingRequests = $pendingResult->fetch_assoc()['pending'] ?? 0;
$stmt->close();

// -------------------- Due Books --------------------
$stmt = $conn->prepare("SELECT b.title AS book_title, bb.due_date 
                        FROM borrowed_books bb
                        JOIN books b ON bb.book_id = b.book_id
                        WHERE bb.student_id=? AND bb.return_date IS NULL");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$dueResult = $stmt->get_result();
$dueBooks = [];
while($row = $dueResult->fetch_assoc()){
    $dueBooks[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Student Dashboard</title>
    <link rel="stylesheet" type="text/css" href="../CSS/dashboard.css">
    <script>
        function confirmLogout(event){
            event.preventDefault();
            if(confirm("Are you sure you want to logout?")){
                document.getElementById('logoutForm').submit();
            }
        }
    </script>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <h2>Student: <?php echo htmlspecialchars($student_name); ?></h2>
    <a href="dashboard.php" class="active">🏠 Dashboard</a>
    <a href="book-cat.php">📚 Book Catalog</a>
    <a href="myBorrowBook.php">📖 Borrowed Books</a>
    <a href="profile.php">👤 Profile</a>
    <a href="#" onclick="confirmLogout(event)">🚪 Logout</a>
    <form id="logoutForm" method="post" action="logout.php" style="display:none;"></form>
</div>

<!-- Main Content -->
<div class="main">
    <h1>🏠 Student Dashboard</h1>

    <!-- Summary Cards -->
    <div class="summary-cards">
        <div class="card">
            <h3>Total Books Borrowed</h3>
            <p><?php echo $totalBooks; ?></p>
        </div>
        <div class="card">
            <h3>Pending Requests</h3>
            <p><?php echo $pendingRequests; ?></p>
        </div>
    </div>

    <!-- Due Books Table -->
    <div class="due-section">
        <h2>📅 Due Books</h2>
        <?php if(!empty($dueBooks)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Book Title</th>
                        <th>Due Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($dueBooks as $book): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($book['book_title']); ?></td>
                            <td><?php echo htmlspecialchars($book['due_date']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No books due.</p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
