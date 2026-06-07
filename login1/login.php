<?php
include "databasecon.php";
session_start();

// Kung naka-login na, diretso dashboard
if (isset($_SESSION['name'])) {
    header("Location: dashboard.php");
    exit();
}

if (isset($_POST['login'])) {

    $username = $_POST['UserName'];
    $password = $_POST['Password'];

    $sql = "SELECT * FROM users WHERE name=?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($result)) {

        if (password_verify($password, $row['password'])) {

            session_regenerate_id(true); // 🔥 SECURITY

            $_SESSION["name"] = $row['name'];
            $_SESSION["user_id"] = $row['id'];
            $_SESSION['last_activity'] = time();

            header("Location: dashboard.php");
            exit();

        } else {
            echo "<script>alert('Incorrect password');</script>";
        }

    } else {
        echo "<script>alert('User not found');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login</title>
<link rel="stylesheet" href="login.css">
</head>

<body>
<div class="container">
<form action="login.php" method="POST" autocomplete="off">

<div class="form-box">
<h2>Log In</h2>

<input type="text" name="UserName" placeholder="Username" required>
<input type="password" name="Password" placeholder="Password" required>

<button type="submit" name="login" class="login-btn">Log in</button>


<hr>

<button type="button" onclick="window.location.href='signUp.php'" class="signup-btn">
Create Account
</button>

</div>
</form>
</div>
</body>
</html>