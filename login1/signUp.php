<?php
include "databasecon.php";

if(isset($_POST['submit'])){
    $name = $_POST['name'];
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $email = $_POST['email'];
    $address = $_POST['address'] ?? '';
    $birthdate = $_POST['birthdate'];
    $gender = $_POST['sex'];
    $role = 'user';

    // Check if email already exists
    $check_sql = "SELECT id FROM users WHERE email = ?";
    $check_stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($check_stmt, "s", $email);
    mysqli_stmt_execute($check_stmt);
    mysqli_stmt_store_result($check_stmt);

    if (mysqli_stmt_num_rows($check_stmt) > 0) {
        echo "<script>alert('Email already exists! Please use a different email.'); window.location.href='signUp.php';</script>";
        exit();
    }
    mysqli_stmt_close($check_stmt);

    // Insert new user
    $sql = "INSERT INTO users(name, password, email, address, birthdate, gender, role) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sssssss", $name, $pass, $email, $address, $birthdate, $gender, $role);

    if (mysqli_stmt_execute($stmt)) {
        echo "<script>alert('Registration successful! Please login.'); window.location.href='login.php';</script>";
    } else {
        echo "Error: " . mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="signup.css">

  <title>Sign up page</title>
</head>

<body>
  <div class="container">
    
    <form id="signUpForm"  action="signUp.php" method="post" onsubmit="return validateForm()">
      <div class="formbox">

        <h2>Welcome to signUp page</h2>

        <input type="text" id="userName" name = "name" placeholder="Username" required>



        <input type="password" id="password" name = "password" placeholder="Password" required>
        <input type="password" id="passverification"  name="passverification" placeholder="Confirm your password" required>

        <input type="email" id="email" name="email" placeholder="email" required>

        <input type="text" id="address" name="address" placeholder="Enter Address" required>

        <label>Birthdate
          <input type="date" id="birthdate" name="birthdate" placeholder="Birthdate" required>
        </label>

        <div class="radio-group">
          <label for="male">
            <input type="radio" id="male" name="sex" value="male" required>male
          </label>

          <label for="female">
            <input type="radio" id="female" name="sex" value="female"> female
          </label>

        </div>

        <div class="checkbox-group">
          <input type="checkbox" id="chkAgree" required>
          <label for="chkAgree" class="check">you agree to our <b>terms and privacy policies</b></label>
        </div>


        <button type="submit" id ="submit" name ="submit" >Submit</button>
         

    </form>
 
  <button type="button" onclick="document.location='login.php'">Cancel</button>
  </div>
 
  </div>

  




</body>
<script src="signup.js"></script>

</html>
