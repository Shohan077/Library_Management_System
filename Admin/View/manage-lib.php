<?php
session_start();

// Database
$host = "localhost";
$user = "root";
$pass = "";
$db   = "library_system";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("DB Connection failed: " . $conn->connect_error);

// Admin check
if (!isset($_SESSION['admin_username'])) {
    if (isset($_COOKIE['admin_username'])) {
        $_SESSION['admin_username'] = $_COOKIE['admin_username'];
    } else {
        header("Location: login.php");
        exit();
    }
}

// Logout
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    if (isset($_COOKIE['admin_username'])) {
        setcookie("admin_username", "", time() - 3600, "/");
    }
    header("Location: login.php");
    exit();
}

// Add Librarian
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['addLibrarian'])) {
    $name     = trim($_POST['name']);
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);

    if ($name && $username && $email && $phone) {
        $check = $conn->prepare("SELECT librarian_id FROM librarians WHERE username = ? OR email = ?");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $_SESSION['msg'] = "❌ This username or email is already registered!";
        } else {
            $default_password = password_hash("123456", PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO librarians (name, username, email, phone, password, status) VALUES (?, ?, ?, ?, ?, 'Active')");
            $stmt->bind_param("sssss", $name, $username, $email, $phone, $default_password);
            $stmt->execute();
            $stmt->close();
            $_SESSION['msg'] = "✅ Librarian added successfully! Default password: 123456";
        }
        $check->close();
    } else {
        $_SESSION['msg'] = "⚠️ Please fill all fields.";
    }
}

// Delete Librarian
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['deleteLibrarian'])) {
    $librarian_id = (int)$_POST['librarian_id'];
    if ($librarian_id > 0) {
        $stmt = $conn->prepare("DELETE FROM librarians WHERE librarian_id = ?");
        $stmt->bind_param("i", $librarian_id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['msg'] = "✅ Librarian deleted successfully!";
    } else {
        $_SESSION['msg'] = "⚠️ Please select a librarian to delete!";
    }
}

// Fetch all librarians
$librarians = [];
$result = $conn->query("SELECT * FROM librarians ORDER BY librarian_id DESC");
if ($result && $result->num_rows > 0) {
    $librarians = $result->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Librarians</title>
    <link rel="stylesheet" href="../CSS/manage-lib.css">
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
    <a href="manage-lib.php?logout=1">🚪 Logout</a>
</div>

<div class="main">
    <h1>Manage Librarians</h1>

    <?php if(isset($_SESSION['msg'])): ?>
        <p style="color:green;"><?php echo $_SESSION['msg']; unset($_SESSION['msg']); ?></p>
    <?php endif; ?>

    <!-- Action Buttons -->
    <div class="action-buttons">
        <button class="btn" onclick="document.getElementById('modal').style.display='flex'">➕ Add Librarian</button>

        <form method="post" style="display:inline-block;">
            <select name="librarian_id" required>
                <option value="">Select Librarian to Delete</option>
                <?php foreach($librarians as $l): ?>
                    <option value="<?php echo $l['librarian_id']; ?>"><?php echo htmlspecialchars($l['name'] . " (" . $l['username'] . ")"); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" name="deleteLibrarian" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this librarian?');">Delete Librarian</button>
        </form>
    </div>

    <!-- Librarians Table -->
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Username</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if(!empty($librarians)): ?>
                <?php foreach($librarians as $lib): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($lib['name']); ?></td>
                        <td><?php echo htmlspecialchars($lib['username']); ?></td>
                        <td><?php echo htmlspecialchars($lib['email']); ?></td>
                        <td><?php echo htmlspecialchars($lib['phone']); ?></td>
                        <td><?php echo htmlspecialchars($lib['status']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="5">No librarians found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Add Librarian Modal -->
<div class="modal" id="modal">
    <div class="modal-content">
        <h2>Add Librarian</h2>
        <form method="post">
            <input type="text" name="name" placeholder="Full Name" required>
            <input type="text" name="username" placeholder="Username" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="text" name="phone" placeholder="Phone Number" required>
            <button type="submit" name="addLibrarian" class="btn">Save</button>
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
