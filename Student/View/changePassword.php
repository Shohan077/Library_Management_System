<?php
session_start();

// Check if form is submitted
if (isset($_POST['changePassword'])) {
    $userId = $_SESSION['user_id'];
    $old = $_POST['old'];
    $new = $_POST['new'];
    $con = $_POST['con'];

    // Check if new password and confirm match
    if ($new !== $con) {
        $msg = "❌ New password and Confirm password do not match!";
    } else {
        // Verify old password from DB
        $sql = "SELECT password FROM users WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        if (password_verify($old, $row['password'])) {
            // Hash new password and update
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $update = "UPDATE users SET password = ? WHERE id = ?";
            $stmt2 = $conn->prepare($update);
            $stmt2->bind_param("si", $hashed, $userId);
            if ($stmt2->execute()) {
                $msg = "✅ Password changed successfully!";
            } else {
                $msg = "❌ Error updating password!";
            }
        } else {
            $msg = "❌ Current password is incorrect!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Profile</title>
<link rel="stylesheet" href="../CSS/changePassword.css">
</head>
<body>

<div class="box">
    <h3>Change Password</h3>
    <form method="POST">
        <input type="password" name="old" placeholder="Current password" required>
        <input type="password" name="new" placeholder="New password" required>
        <input type="password" name="con" placeholder="Confirm new password" required>
        <button type="submit" name="changePassword">Change Password</button>
    </form>
    <?php if (isset($msg)) echo "<p>$msg</p>"; ?>
</div>

</body>
</html>
