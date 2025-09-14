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
if($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$userName = $_SESSION['username'];

$stmt = $conn->prepare("SELECT user_id, name, email, picture FROM users WHERE name=? AND role='student' LIMIT 1");
$stmt->bind_param("s", $userName);
$stmt->execute();
$result = $stmt->get_result();
$profile = $result->fetch_assoc();
$studentName = $profile['name'] ?? $userName; // fallback to username
$studentId = $profile['user_id']; // <-- FIX: define studentId for picture upload

// -------------------- Handle Profile Update --------------------
if($_SERVER["REQUEST_METHOD"] == "POST"){

    $newName = trim($_POST['name']);
    $newEmail = trim($_POST['email']);
    $newPassword = trim($_POST['password']); // optional, update if not empty

    // Handle picture upload
    if(isset($_FILES['picture']) && $_FILES['picture']['error'] == 0){
        $uploadDir = "../uploads/";
        if(!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $fileExt = pathinfo($_FILES['picture']['name'], PATHINFO_EXTENSION);
        $fileName = "profile_" . $studentId . "." . $fileExt;
        $targetFile = $uploadDir . $fileName;

        if(move_uploaded_file($_FILES['picture']['tmp_name'], $targetFile)){
            $picturePath = $targetFile;
        } else {
            $picturePath = $profile['picture']; // keep old if upload failed
        }
    } else {
        $picturePath = $profile['picture']; // no upload, keep old
    }

    // Update query
    $updateSql = "UPDATE users SET name=?, email=?, picture=?";
    $params = [$newName, $newEmail, $picturePath];
    $types = "sss";

    // Update password if provided
    if(!empty($newPassword)){
        $hashedPass = password_hash($newPassword, PASSWORD_DEFAULT);
        $updateSql .= ", password=?";
        $types .= "s";
        $params[] = $hashedPass;
    }

    $updateSql .= " WHERE user_id=?";
    $types .= "i";
    $params[] = $studentId;

    $stmt = $conn->prepare($updateSql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $stmt->close();

    setcookie("profile_update_msg", "Profile updated successfully!", time()+5, "/");
    header("Location: profile.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Profile</title>
    <link rel="stylesheet" href="../CSS/profile.css">
    <script>
        function confirmLogout(event){
            event.preventDefault();
            if(confirm("Are you sure you want to logout?")){
                document.getElementById("logoutForm").submit();
            }
        }

        function previewImage(input){
            if(input.files && input.files[0]){
                var reader = new FileReader();
                reader.onload = function(e){
                    document.getElementById('profilePreview').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        window.onload = function(){
            <?php if(isset($_COOKIE['profile_update_msg'])): ?>
                alert("<?php echo $_COOKIE['profile_update_msg']; ?>");
                document.cookie = "profile_update_msg=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
            <?php endif; ?>
        }
    </script>
</head>
<body>
    <div class="sidebar">
        <h2>Student: <?php echo htmlspecialchars($studentName); ?></h2>
        <a href="dashboard.php">🏠 Dashboard</a>
        <a href="book-cat.php">📚 Book Catalog</a>
        <a href="myBorrowBook.php">📖 My Borrowed</a>
        <a href="profile.php" class="active">👤 Profile</a>
        <a href="login.php" onclick="confirmLogout(event)">🚪 Logout</a>
        <form id="logoutForm" method="post" action="login.php" style="display:none;"></form>
    </div>

    <div class="main">
        <h1>👤 My Profile</h1>
        <div class="profile-card">
            <form method="post" action="" enctype="multipart/form-data">
                <img id="profilePreview" src="<?php echo htmlspecialchars($profile['picture'] ?? '../uploads/default.png'); ?>" alt="Profile Picture">

                <label>Profile Picture:</label>
                <input type="file" name="picture" accept="image/*" onchange="previewImage(this)">

                <label>Name:</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($profile['name'] ?? ''); ?>" required>

                <label>Email:</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($profile['email'] ?? ''); ?>" required>

                <label>Password:</label>
                <input type="password" name="password" value="" placeholder="Enter new password if changing">

                <button type="submit">💾 Save Changes</button>
            </form>
        </div>
    </div>
</body>
</html>
