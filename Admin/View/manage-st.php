<?php
session_start();

// Database connection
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
    if (isset($_COOKIE['admin_username'])) setcookie("admin_username", "", time() - 3600, "/");
    header("Location: login.php");
    exit();
}

// Add Student (users table) with duplicate check
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['addStudent'])) {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $password = password_hash("123456", PASSWORD_DEFAULT); // default password
    $role     = "student";

    if ($name && $email) {
        // Check duplicate username or email
        $check = $conn->prepare("SELECT user_id FROM users WHERE name=? OR email=? LIMIT 1");
        $check->bind_param("ss", $name, $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $_SESSION['msg'] = "❌ Username or email already exists!";
        } else {
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $password, $role);
            $stmt->execute();
            $stmt->close();
            $_SESSION['msg'] = "✅ Student added successfully!";
        }
        $check->close();
    } else {
        $_SESSION['msg'] = "⚠️ All fields are required!";
    }
}

// Delete Student
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['deleteStudent'])) {
    $user_id = (int)$_POST['user_id'];
    if ($user_id > 0) {
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id=? AND role='student'");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['msg'] = "✅ Student deleted successfully!";
    } else {
        $_SESSION['msg'] = "⚠️ Please select a student to delete!";
    }
}

// Fetch all students
$students = [];
$result = $conn->query("SELECT * FROM users WHERE role='student' ORDER BY user_id DESC");
if ($result && $result->num_rows > 0) {
    $students = $result->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Students</title>
    <link rel="stylesheet" href="../CSS/manage-st.css">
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
    <a href="manage-st.php?logout=1">🚪 Logout</a>
</div>

<div class="main">
    <h1>Manage Students</h1>

    <?php if(isset($_SESSION['msg'])): ?>
        <p style="color:green;"><?php echo $_SESSION['msg']; unset($_SESSION['msg']); ?></p>
    <?php endif; ?>

    <!-- Action Buttons -->
    <div class="action-buttons">
        <button class="btn" onclick="document.getElementById('modal').style.display='flex'">➕ Add Student</button>

        <form method="post" style="display:inline-block;">
            <select name="user_id" required>
                <option value="">Select Student to Delete</option>
                <?php foreach($students as $st): ?>
                    <option value="<?php echo $st['user_id']; ?>"><?php echo htmlspecialchars($st['name'] . " (" . $st['email'] . ")"); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" name="deleteStudent" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this student?');">Delete Student</button>
        </form>
    </div>

    <!-- Students Table -->
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>User ID</th>
                <th>Role</th>
            </tr>
        </thead>
        <tbody>
            <?php if(!empty($students)): ?>
                <?php foreach($students as $st): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($st['name']); ?></td>
                        <td><?php echo htmlspecialchars($st['email']); ?></td>
                        <td><?php echo htmlspecialchars($st['user_id']); ?></td>
                        <td><?php echo htmlspecialchars($st['role']); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4">No students found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Add Student Modal -->
<div class="modal" id="modal">
    <div class="modal-content">
        <h2>Add Student</h2>
        <form method="post">
            <input type="text" name="name" placeholder="Full Name" required>
            <input type="email" name="email" placeholder="Email" required>
            <button type="submit" name="addStudent" class="btn">Save</button>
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
