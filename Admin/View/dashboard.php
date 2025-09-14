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

// Dashboard counts
$totalLibrarians  = $conn->query("SELECT COUNT(*) AS total FROM librarians")->fetch_assoc()['total'] ?? 0;
$totalStudents = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role='student'")->fetch_assoc()['total'] ?? 0;
$totalBooks       = $conn->query("SELECT COUNT(*) AS total FROM books")->fetch_assoc()['total'] ?? 0;

// Corrected table names here
$issuedBooks      = $conn->query("SELECT COUNT(*) AS total FROM borrowed_books WHERE status='Issued'")->fetch_assoc()['total'] ?? 0;
$pendingRequests  = $conn->query("SELECT COUNT(*) AS total FROM borrow_requests WHERE status='Pending'")->fetch_assoc()['total'] ?? 0;
$reportsGenerated = $conn->query("SELECT COUNT(*) AS total FROM reports")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../CSS/dashboard.css">
</head>
<body>
<div class="sidebar">
    <h2>Admin</h2>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="manage-lib.php">👨‍💼 Manage Librarians</a>
    <a href="manage-st.php">🎓 Manage Students</a>
    <a href="manage-book.php">📚 Manage Books</a>
    <a href="dashboard.php?logout=1">🚪 Logout</a>
</div>

<div class="main">
    <h1>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?> 👋</h1>
    <h2>Admin Dashboard Overview</h2>
    <div class="cards">
        <div class="card"><h3>Total Librarians</h3><p><?php echo $totalLibrarians; ?></p></div>
        <div class="card"><h3>Total Students</h3><p><?php echo $totalStudents; ?></p></div>
        <div class="card"><h3>Total Books</h3><p><?php echo $totalBooks; ?></p></div>
    </div>
</div>
</body>
</html>
