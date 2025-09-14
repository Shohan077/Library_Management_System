<?php
// -------------------- PHP: Session Start --------------------
session_start();



// -------------------- PHP VALIDATION LOGIC --------------------

// Step 1: Define variables (start empty)
$name = $password = "";
$nameErr = $passwordErr = "";

// Step 2: Run validation only when form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
   
    // --- Validate Username ---
    if (empty($_POST["username"])) {
        $nameErr = "Username is required"; 
    } else {
        $name = test_input($_POST["username"]); 
        if (!preg_match("/^[a-zA-Z-' ]*$/",$name)) {
            $nameErr = "Only letters and spaces allowed";
        }
    }

    // --- Validate Password ---
    if (empty($_POST["password"])) {
        $passwordErr = "Password is required";
    } else {
        $password = test_input($_POST["password"]); 
        if (strlen($password) < 6) {
            $passwordErr = "Password must be at least 6 characters";
        }
    }

    // --- Session & Cookie set if credentials match ---
    if (empty($nameErr) && empty($passwordErr)) {
        // NOTE: Replace with DB validation later
        if ($name === "Shohan" && $password === "123456") {
            
            // Set session
            $_SESSION['username'] = $name;  

            // If "Remember Me" is checked, set cookie for 7 days
            if (isset($_POST['remember'])) {
                setcookie("username", $name, time() + (7 * 24 * 60 * 60), "/"); 
            } else {
                setcookie("username", "", time() - 3600, "/"); // remove cookie
            }

            header("Location: dashboard.php"); 
            exit();
        } else {
            $passwordErr = "Invalid username or password";
        }
    }
}

// Step 3: Function to clean input 
function test_input($data) {
    $data = trim($data);  
    return $data;
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Library Login</title>
  <link rel="stylesheet" type="text/css" href="../CSS/login.css">
  <script>
    // -------------------- JavaScript Validation --------------------
    function validateForm() {
        let username = document.getElementById("username").value.trim();
        let password = document.getElementById("password").value.trim();

        if (username === "") {
            alert("Username is required!");
            return false;
        }
        if (password === "") {
            alert("Password is required!");
            return false;
        }
        if (password.length < 6) {
            alert("Password must be at least 6 characters!");
            return false;
        }
        return true;
    }
  </script>
</head>
<body>

<div class="login-box">
    <h1>Librarian Login</h1>

    <form method="post" action="" onsubmit="return validateForm()">
        <!-- Username -->
        <label>Username:</label>
        <input type="text" id="username" name="username" 
               placeholder="Enter username" 
               value="<?php echo isset($_COOKIE['username']) ? $_COOKIE['username'] : $name; ?>">
        <p style="color:red"><?php echo $nameErr; ?></p>

        <!-- Password -->
        <label>Password:</label>
        <input type="password" id="password" name="password" placeholder="Enter password">
        <p style="color:red"><?php echo $passwordErr; ?></p>
        <input type="submit" value="Login">

    </form>
</div>
</body>
</html>
