<?php
session_start();

// Database connection
$servername = "localhost";
$usernameDB = "root";
$passwordDB = "";
$dbname = "library_system";

$conn = new mysqli($servername, $usernameDB, $passwordDB, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Variables
$username = $email = $password = $confirmPassword = "";
$usernameErr = $emailErr = $passwordErr = $confirmPasswordErr = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Username validation
    if (empty($_POST["username"])) {
        $usernameErr = "Username is required";
    } else {
        $username = trim($_POST["username"]);
    }

    // Email validation
    if (empty($_POST["email"])) {
        $emailErr = "Email is required";
    } else {
        $email = trim($_POST["email"]);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $emailErr = "Invalid email format";
        }
    }

    // Password validation
    if (empty($_POST["password"])) {
        $passwordErr = "Password is required";
    } else {
        $password = trim($_POST["password"]);
        if (strlen($password) < 6) {
            $passwordErr = "Password must be at least 6 characters";
        }
    }

    // Confirm password validation
    if (empty($_POST["confirmPassword"])) {
        $confirmPasswordErr = "Confirm your password";
    } else {
        $confirmPassword = trim($_POST["confirmPassword"]);
        if ($confirmPassword !== $password) {
            $confirmPasswordErr = "Passwords do not match";
        }
    }

    // Insert into DB if no errors
    if (empty($usernameErr) && empty($emailErr) && empty($passwordErr) && empty($confirmPasswordErr)) {
        $checkUser = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $checkUser->bind_param("s", $email);
        $checkUser->execute();
        $result = $checkUser->get_result();

        if ($result->num_rows > 0) {
            $emailErr = "Email already registered!";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $username, $email, $hashedPassword);

            if ($stmt->execute()) {
                $_SESSION["username"] = $username;
                $_SESSION["email"] = $email;
                setcookie("username", $username, time() + 86400, "/");
                header("Location: login.php");
                exit();
            } else {
                echo "Error: " . $stmt->error;
            }
            $stmt->close();
        }
        $checkUser->close();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Library Registration</title>
    <link rel="stylesheet" type="text/css" href="../CSS/registration.css">
</head>
<body>
<div class="register-box">
  <h1>Register</h1>
  <form method="post" action="">
    <label>Username:</label>
    <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>">
    <p style="color:red"><?php echo $usernameErr; ?></p>

    <label>Email:</label>
    <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>">
    <p style="color:red"><?php echo $emailErr; ?></p>

    <label>Password:</label>
    <input type="password" name="password">
    <p style="color:red"><?php echo $passwordErr; ?></p>

    <label>Confirm Password:</label>
    <input type="password" name="confirmPassword">
    <p style="color:red"><?php echo $confirmPasswordErr; ?></p>

    <input type="submit" value="Register">
    <div class="login">
      Already have an account? <a href="login.php">Login</a>
    </div>
  </form>
</div>
</body>
</html>
