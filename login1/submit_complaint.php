<?php
include 'databasecon.php';
session_start();

if (!isset($_SESSION['name'])) {
    header("Location: login.php");
    exit();
}

// Check if user is admin - admins cannot submit complaints
$name = $_SESSION['name'];
$sql = "SELECT id, role FROM users WHERE name = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $name);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if ($user['role'] == 'admin') {
    header("Location: admin_dashboard.php");
    exit();
}

$user_id = $user['id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $category = $_POST['category'];
    $image_filename = '';

    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = array('jpg', 'jpeg', 'png', 'gif');
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $upload_dir = 'uploads/complaints/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $unique_filename = time() . '_' . rand(1000, 9999) . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $unique_filename)) {
                $image_filename = $unique_filename;
            }
        }
    }

    $stmt = $conn->prepare("INSERT INTO complaints (user_id, title, description, category, image_filename) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $title, $description, $category, $image_filename);
    if ($stmt->execute()) {
        echo "<script>alert('Complaint submitted successfully!'); window.location.href='view_complaints.php';</script>";
    } else {
        echo "Error: " . $conn->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Complaint</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h2 {
            color: #333;
            text-align: center;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        input[type='text'],
        textarea,
        select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
        }
        textarea {
            resize: vertical;
            min-height: 120px;
        }
        button {
            background-color: #4CAF50;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            width: 100%;
        }
        button:hover {
            background-color: #45a049;
        }
        .back-link {
            display: inline-block;
            margin-top: 15px;
            color: #007bff;
            text-decoration: none;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Submit a Complaint</h2>
        <form method='POST' enctype='multipart/form-data'>
            <div class="form-group">
                <label>Category:</label>
          <select name="category" required>
    <option value="">-- Select Category --</option>
    <option value="comlab">Computer Laboratory Issue</option>
    <option value="classroom">Classroom Issue</option>
    <option value="facility">School Facility Damage</option>
    <option value="electrical">Electrical Problem</option>
    <option value="internet">Internet / WiFi Issue</option>
    <option value="equipment">School Equipment (PC, projector, etc.)</option>
    <option value="cleanliness">Cleanliness / Maintenance</option>
    <option value="security">Security Concern</option>
    <option value="other">Other</option>
</select>
            </div>
            <div class="form-group">
                <label>Title:</label>
                <input type='text' name='title' placeholder="Brief title of your complaint" required>
            </div>
            <div class="form-group">
                <label>Description:</label>
                <textarea name='description' placeholder="Provide detailed description of the complaint" required></textarea>
            </div>
            <div class="form-group">
                <label>Upload Image (Optional):</label>
                <input type='file' name='image' accept='image/*' style='padding: 8px; border: 1px solid #ddd; border-radius: 4px;'>
                <small style='display: block; margin-top: 5px; color: #666;'>Accepted formats: JPG, JPEG, PNG, GIF (Max 5MB)</small>
            </div>
            <button type='submit'>Submit Complaint</button>
        </form>
        <a href='dashboard.php' class="back-link">← Back to Dashboard</a>
    </div>
</body>
</html>
