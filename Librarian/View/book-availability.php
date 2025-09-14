<?php
session_start();

// -------------------- Login Check(Session Validation) --------------------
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
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// -------------------- Fetch Books --------------------
$result = $conn->query("SELECT * FROM books");
$books = $result->fetch_all(MYSQLI_ASSOC);

// -------------------- Status Function --------------------
function getStatus($copies) {
    if ($copies == 0) return "Unavailable";
    if ($copies <= 2) return "Few Left";
    return "Available";
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Book Availability - Librarian</title>
  <link rel="stylesheet" type="text/css" href="../CSS/book-availability.css">
  <script>
    function confirmLogout(event){
        event.preventDefault();
        if(confirm("Are you sure you want to log out?")){
            document.getElementById("logoutForm").submit();
        }
    }
    function filterTable() {
      let input = document.getElementById("searchBox").value.toLowerCase();
      let rows = document.querySelectorAll("#bookTable tbody tr");
      rows.forEach(row => {
        let text = row.textContent.toLowerCase();
        row.style.display = text.includes(input) ? "" : "none";
      });
    }
  </script>
</head>
<body>
<div class="sidebar">
    <h2>Librarian: <?php echo htmlspecialchars($_SESSION['username']); ?></h2>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="book-handling.php">📚 Book Handling</a>
    <a href="book-availability.php">📖 Book Availability</a>
    <a href="logout.php" onclick="confirmLogout(event)">🚪 Logout</a>
    <form id="logoutForm" method="post" action="logout.php" style="display:none;"></form>
</div>

<div class="main">
  <h1>📖 Book Availability</h1>
  <input type="text" id="searchBox" placeholder="Search books..." onkeyup="filterTable()">
  <table id="bookTable">
    <thead>
        <tr>
          <th>Book ID</th>
          <th>Title</th>
          <th>Author</th>
          <th>Total Copies</th>
          <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($books as $book): ?>
        <tr>
            <td><?php echo $book['book_id']; ?></td>
            <td><?php echo htmlspecialchars($book['title']); ?></td>
            <td><?php echo htmlspecialchars($book['author']); ?></td>
            <td><?php echo $book['copies']; ?></td>
            <td><?php echo getStatus($book['copies']); ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
  </table>
</div>
</body>
</html>
