<?php
session_start();


// Connect to database
$host = "localhost";   // XAMPP default
$user = "root";        // default user
$pass = "";            // default password (empty)
$db   = "library_system";   // database name

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}


// Variables
$name = $password = "";
$nameErr = $passwordErr = "";
$remember = false;

if (isset($_COOKIE["username"])) {
    $name = $_COOKIE["username"];
}
if (isset($_COOKIE["password"])) {
    $password = $_COOKIE["password"];
}

// Validation
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = test_input($_POST["username"]);
    $password = test_input($_POST["password"]);
    $remember = isset($_POST["remember"]);

    // Check input
    if (empty($name)) {
        $nameErr = "Username is required"; 
    }
    if (empty($password)) {
        $passwordErr = "Password is required";
    }

    if (empty($nameErr) && empty($passwordErr)) {
        /* ---------------- Database login check (commented out) ----------------
        $sql = "SELECT * FROM admins WHERE username=? AND password=MD5(?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $name, $password);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $_SESSION['admin_username'] = $name;
            if ($remember) {
                setcookie("username", $name, time() + (86400 * 30), "/"); 
                setcookie("password", $password, time() + (86400 * 30), "/"); 
            } else {
                setcookie("username", "", time() - 3600, "/");
                setcookie("password", "", time() - 3600, "/");
            }
            header("Location: dashboard.php");
            exit();
        } else {
            $passwordErr = "Invalid username or password";
        }
        --------------------------------------------------------------------- */

        // Temporary login without database
        if ($name === "Admin" && $password === "123456") {
            $_SESSION['admin_username'] = $name;
            if ($remember) {
                setcookie("username", $name, time() + (86400 * 30), "/"); 
                setcookie("password", $password, time() + (86400 * 30), "/"); 
            }
            header("Location: dashboard.php");
            exit();
        } else {
            $passwordErr = "Invalid username or password";
        }
    }
}

function test_input($data) {
    $data = trim($data);
    return $data;
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Admin Login</title>
  <link rel="stylesheet" href="../CSS/login.css">
</head>
<body>

<div class="login-box">
    <h1>Admin Login</h1>

    <form method="post" action="">
        <!-- Username -->
        <label>Username:</label>
        <input type="text" id="username" name="username" placeholder="Enter username" 
               value="<?php echo htmlspecialchars($name); ?>">
        <p style="color:red"><?php echo $nameErr; ?></p>

        <!-- Password -->
        <label>Password:</label>
        <input type="password" id="password" name="password" placeholder="Enter password"
               value="<?php echo htmlspecialchars($password); ?>">
        <p style="color:red"><?php echo $passwordErr; ?></p>

       

        <input type="submit" value="Login">
    </form>
</div>
</body>
</html>
