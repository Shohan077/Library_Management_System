<?php
session_start();

// -------------------- Login Check --------------------
if (!isset($_SESSION['username'])) {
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

// -------------------- Logout Handling --------------------
if (isset($_POST['logout'])) {
    session_unset();
    session_destroy();
    setcookie("username", "", time() - 3600, "/");
    header("Location: login.php");
    exit();
}

// -------------------- Fetch Librarian Name --------------------
$librarianName = $_SESSION['username'];

// -------------------- Fetch Dashboard Stats --------------------
$totalBooks = $conn->query("SELECT COUNT(*) as total FROM books")->fetch_assoc()['total'];
$availableBooks = $conn->query("SELECT SUM(copies) as available FROM books")->fetch_assoc()['available'];
$pendingRequests = $conn->query("SELECT COUNT(*) as pending FROM borrow_requests WHERE status='pending'")->fetch_assoc()['pending'];
?>
<!DOCTYPE html>
<html>
<head>
  <title>Librarian Dashboard</title>
  <link rel="stylesheet" type="text/css" href="../CSS/dashboard.css">
  <script>
    function confirmLogout(event) {
      event.preventDefault(); 
      if (confirm("Are you sure you want to log out?")) {
        document.getElementById("logoutForm").submit();
      }
    }
  </script>
</head>
<body>
<!-- Sidebar -->
<div class="sidebar">
  <h2>Librarian: <?php echo htmlspecialchars($librarianName); ?></h2>
  <a href="dashboard.php">📊 Dashboard</a>
  <a href="book-handling.php">📚 Book Handling</a>
  <a href="book-availability.php">📖 Book Availability</a>
  <a href="#" onclick="confirmLogout(event)">🚪 Logout</a>
  <form id="logoutForm" method="post" style="display:none;">
      <input type="hidden" name="logout" value="1">
  </form>
</div>

<!-- Main Content -->
<div class="main">
  <h1>Dashboard Overview</h1>
  <div class="cards">
    <div class="card">
      <h3>Total Books</h3>
      <p><?php echo $totalBooks; ?></p>
    </div>
    <div class="card">
      <h3>Available Books</h3>
      <p><?php echo $availableBooks; ?></p>
    </div>
    <div class="card">
      <h3>Pending Requests</h3>
      <p><?php echo $pendingRequests; ?></p>
    </div>
  </div>
</div>
</body>
</html>
