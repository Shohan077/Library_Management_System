<?php
session_start();

if(!isset($_SESSION['username'])){
    header("Location: login.php");
    exit();
}

$servername = "localhost";
$dbusername = "root"; 
$dbpassword = "";     
$dbname = "library_system";

$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// -------------------- Fetch student name using email --------------------
$userEmail = $_SESSION['username'];
$stmt = $conn->prepare("SELECT name FROM users WHERE email=? AND role='student' LIMIT 1");
$stmt->bind_param("s", $userEmail);
$stmt->execute();
$result = $stmt->get_result();
$studentRow = $result->fetch_assoc();
$studentName = $studentRow ? $studentRow['name'] : $userEmail; // fallback to email
$stmt->close();

// -------------------- Fetch Books from Database --------------------
$books = [];
$sql = "SELECT * FROM books";
$result = $conn->query($sql);
if($result->num_rows > 0){
    while($row = $result->fetch_assoc()){
        $books[] = $row;
    }
}

// -------------------- Handle Search / Filter --------------------
$searchTitle = $_GET['title'] ?? '';
$searchAuthor = $_GET['author'] ?? '';
$searchAvailability = $_GET['availability'] ?? '';

$filteredBooks = array_filter($books, function($book) use ($searchTitle, $searchAuthor, $searchAvailability){
    $match = true;

    if($searchTitle && stripos($book['title'], $searchTitle) === false){
        $match = false;
    }
    if($searchAuthor && stripos($book['author'], $searchAuthor) === false){
        $match = false;
    }

    // Availability filter based on copies
    if($searchAvailability !== '' && $searchAvailability !== 'all'){
        if($searchAvailability === 'available' && $book['copies'] <= 0){
            $match = false;
        }
        if($searchAvailability === 'unavailable' && $book['copies'] > 0){
            $match = false;
        }
    }

    return $match;
});
?>
<!DOCTYPE html>
<html>
<head>
    <title>Book Catalog - Student</title>
    <link rel="stylesheet" type="text/css" href="../CSS/book-cat.css">
</head>
<body>

<div class="sidebar">
    <h2>Student: <?php echo htmlspecialchars($studentName); ?></h2>
    <a href="dashboard.php">🏠 Dashboard</a>
    <a href="book-cat.php" class="active">📚 Book Catalog</a>
    <a href="myBorrowBook.php">📖 My Borrowed</a>
    <a href="profile.php">👤 Profile</a>
    <a href="login.php" onclick="confirmLogout(event)">🚪 Logout</a>

    <form id="logoutForm" method="post" action="login.php" style="display:none;"></form>
</div>

<div class="main">
    <h1>📚 Book Catalog</h1>

    <form method="get" action="" class="search-form">
        <input type="text" name="title" placeholder="Search by Title" value="<?php echo htmlspecialchars($searchTitle); ?>">
        <input type="text" name="author" placeholder="Search by Author" value="<?php echo htmlspecialchars($searchAuthor); ?>">
        <select name="availability">
            <option value="all" <?php if($searchAvailability=='all') echo 'selected'; ?>>All</option>
            <option value="available" <?php if($searchAvailability=='available') echo 'selected'; ?>>Available</option>
            <option value="unavailable" <?php if($searchAvailability=='unavailable') echo 'selected'; ?>>Unavailable</option>
        </select>
        <button type="submit">🔍 Search</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Author</th>
                <th>Availability</th>
            </tr>
        </thead>
        <tbody>
            <?php if(count($filteredBooks) > 0): ?>
                <?php foreach($filteredBooks as $book): ?>
                    <tr>
                        <td><?php echo $book['book_id']; ?></td>
                        <td><?php echo htmlspecialchars($book['title']); ?></td>
                        <td><?php echo htmlspecialchars($book['author']); ?></td>
                        <td>
                            <?php echo $book['copies'] > 0 ? "Available ({$book['copies']})" : "Unavailable"; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align:center;">No books found</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
function confirmLogout(event){
    event.preventDefault();
    if(confirm("Are you sure you want to logout?")){
        document.getElementById("logoutForm").submit();
    }
}
</script>
</body>
</html>
