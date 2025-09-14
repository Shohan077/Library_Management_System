<?php
session_start();

// Database connection
$host = "localhost";
$user = "root";
$pass = "";
$db   = "library_system";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("DB Connection failed: " . $conn->connect_error);

// Admin login check
if (!isset($_SESSION['admin_username'])) {
    if (isset($_COOKIE['admin_username'])) $_SESSION['admin_username'] = $_COOKIE['admin_username'];
    else { header("Location: login.php"); exit(); }
}

// Logout
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    if (isset($_COOKIE['admin_username'])) setcookie("admin_username", "", time() - 3600, "/");
    header("Location: login.php");
    exit();
}

// Add Book
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['addBook'])) {
    $title  = trim($_POST['title']);
    $author = trim($_POST['author']);
    $copies = (int)$_POST['copies'];

    if ($title && $author && $copies) {
        $check = $conn->prepare("SELECT book_id FROM books WHERE title = ? AND author = ? LIMIT 1");
        $check->bind_param("ss", $title, $author);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $_SESSION['msg'] = "❌ This book already exists!";
        } else {
            $stmt = $conn->prepare("INSERT INTO books (title, author, copies, status) VALUES (?, ?, ?, 'Available')");
            $stmt->bind_param("ssi", $title, $author, $copies);
            $stmt->execute();
            $stmt->close();
            $_SESSION['msg'] = "✅ Book added successfully!";
        }
        $check->close();
    } else {
        $_SESSION['msg'] = "⚠️ All fields are required!";
    }
}

// Delete Book
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['deleteBook'])) {
    $book_id = (int)$_POST['book_id'];
    if ($book_id > 0) {
        $stmt = $conn->prepare("DELETE FROM books WHERE book_id = ?");
        $stmt->bind_param("i", $book_id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['msg'] = "✅ Book deleted successfully!";
    } else {
        $_SESSION['msg'] = "⚠️ Please select a book to delete!";
    }
}

// Fetch all books
$books = [];
$result = $conn->query("SELECT * FROM books ORDER BY book_id DESC");
if ($result && $result->num_rows > 0) {
    $books = $result->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Books</title>
    <link rel="stylesheet" href="../CSS/manage-book.css">
    <style>
        .modal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; }
        .modal-content { background:#fff; padding:20px; border-radius:5px; width:300px; }
        .btn { padding:10px 20px; cursor:pointer; background:#007bff; color:#fff; border:none; border-radius:5px; margin-right:10px; }
        .btn-delete { background:#dc3545; }
        table { width:100%; border-collapse:collapse; margin-top:20px; }
        th, td { padding:10px; border:1px solid #ccc; text-align:left; }
        .action-buttons { margin-bottom: 20px; }
        select { padding:5px; margin-right:10px; }
    </style>
</head>
<body>
<div class="sidebar">
    <h2>Admin</h2>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="manage-lib.php">👨‍💼 Manage Librarians</a>
    <a href="manage-st.php">🎓 Manage Students</a>
    <a href="manage-book.php">📚 Manage Books</a>
    <a href="manage-book.php?logout=1">🚪 Logout</a>
</div>

<div class="main">
    <h1>Manage Books</h1>

    <?php if(isset($_SESSION['msg'])): ?>
        <p style="color:green;"><?php echo $_SESSION['msg']; unset($_SESSION['msg']); ?></p>
    <?php endif; ?>

    <!-- Action Buttons -->
    <div class="action-buttons">
        <button class="btn" onclick="document.getElementById('modal').style.display='flex'">➕ Add Book</button>

        <form method="post" style="display:inline-block;">
            <select name="book_id" required>
                <option value="">Select Book to Delete</option>
                <?php foreach($books as $b): ?>
                    <option value="<?php echo $b['book_id']; ?>"><?php echo htmlspecialchars($b['title'] . " by " . $b['author']); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" name="deleteBook" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this book?');">Delete Book</button>
        </form>
    </div>

    <!-- Books Table -->
    <table>
        <thead>
            <tr>
                <th>Title</th>
                <th>Author</th>
                <th>Copies</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if(!empty($books)): ?>
                <?php foreach($books as $book): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($book['title']); ?></td>
                        <td><?php echo htmlspecialchars($book['author']); ?></td>
                        <td><?php echo htmlspecialchars($book['copies']); ?></td>
                        <td><?php echo htmlspecialchars($book['status']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4">No books found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Add Book Modal -->
<div class="modal" id="modal">
    <div class="modal-content">
        <h2>Add Book</h2>
        <form method="post">
            <input type="text" name="title" placeholder="Book Title" required>
            <input type="text" name="author" placeholder="Author" required>
            <input type="number" name="copies" placeholder="Copies" required>
            <button type="submit" name="addBook" class="btn">Save</button>
        </form>
        <button class="btn" onclick="document.getElementById('modal').style.display='none'" style="margin-top:10px;background:#dc3545;">Cancel</button>
    </div>
</div>

<script>
    window.onclick = function(event) {
        let modal = document.getElementById('modal');
        if (event.target == modal) modal.style.display = "none";
    }
</script>
</body>
</html>
