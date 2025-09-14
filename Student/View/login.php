<?php
session_start();

$servername = "localhost";
$usernameDB = "root";
$passwordDB = "";
$dbname = "library_system";

$conn = new mysqli($servername, $usernameDB, $passwordDB, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$username = $password = "";
$usernameErr = $passwordErr = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Username
    if (empty($_POST["username"])) $usernameErr = "Username is required";
    else $username = trim($_POST["username"]);

    // Password
    if (empty($_POST["password"])) $passwordErr = "Password is required";
    else $password = trim($_POST["password"]);

    if (empty($usernameErr) && empty($passwordErr)) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE name = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            // After verifying password
if (password_verify($password, $user['password'])) {
    $_SESSION['username'] = $user['name']; // use username instead of email
    $_SESSION['user_id'] = $user['user_id']; // optional: store user_id


                // Remember me
                if (isset($_POST['remember'])) {
                    setcookie("username", $user['name'], time() + (7*24*60*60), "/");
                } else {
                    setcookie("username", "", time() - 3600, "/");
                }

                header("Location: dashboard.php");
                exit();
            } else {
                $passwordErr = "Incorrect password";
            }
        } else {
            $usernameErr = "User not found";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Library Login</title>
  <link rel="stylesheet" type="text/css" href="../CSS/login.css">
</head>
<body>
<div class="login-box">
    <h1>Login</h1>
    <form method="post" action="">
        <label>Username:</label>
        <input type="text" name="username" value="<?php echo isset($_COOKIE['username']) ? $_COOKIE['username'] : $username; ?>">
        <p style="color:red"><?php echo $usernameErr; ?></p>

        <label>Password:</label>
        <input type="password" name="password">
        <p style="color:red"><?php echo $passwordErr; ?></p>

        <div class="options">
            <label><input type="checkbox" name="remember" <?php if(isset($_COOKIE['username'])) echo "checked"; ?>> Remember me</label>
            <a href="changePassword.php">Forgot password?</a>
        </div>

        <input type="submit" value="Login">

        <div class="register">
            Don't have an account? <a href="registration.php">Register</a>
        </div>
    </form>
</div>
</body>
</html>
