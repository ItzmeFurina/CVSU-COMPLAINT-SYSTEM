<?php
include 'databasecon.php';
session_start();

if (!isset($_SESSION['name'])) {
    header("Location: login.php");
    exit();
}

// Check if user is admin - admins should use admin_dashboard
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

// Handle complaint deletion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_complaint'])) {
    $complaint_id = $_POST['complaint_id'];
    
    // Get the complaint to check if user owns it and if it's resolved
    $check = $conn->query("SELECT * FROM complaints WHERE id = $complaint_id AND user_id = $user_id AND status = 'resolved'");
    if ($check->num_rows > 0) {
        $complaint = $check->fetch_assoc();
        
        // Delete image if it exists
        if (!empty($complaint['image_filename'])) {
            $image_path = 'uploads/complaints/' . $complaint['image_filename'];
            if (file_exists($image_path)) {
                unlink($image_path);
            }
        }
        
        // Delete the complaint
        $conn->query("DELETE FROM complaints WHERE id = $complaint_id");
        echo "<script>alert('Complaint deleted successfully'); window.location.href='view_complaints.php';</script>";
    }
}

$result = $conn->query("SELECT * FROM complaints WHERE user_id = $user_id ORDER BY created_at DESC");

// Get status color
function getStatusColor($status) {
    switch($status) {
        case 'pending': return '#ff9800';
        case 'in_progress': return '#2196F3';
        case 'resolved': return '#4CAF50';
        default: return '#999';
    }
}

function getStatusBadge($status) {
    switch($status) {
        case 'pending': return 'Pending - Not Yet Reviewed';
        case 'in_progress': return 'In Progress - Being Reviewed';
        case 'resolved': return 'Resolved - Completed';
        default: return $status;
    }
}
?>

<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Complaints</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
        }
        .header {
            background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%);
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            width: 100%;
        }
        .header-title {
            font-size: 24px;
            font-weight: 700;
            flex: 1;
        }
        .back-btn {
            background-color: rgba(255,255,255,0.2);
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 6px;
            border: 2px solid white;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            font-size: 14px;
            white-space: nowrap;
            margin-left: 20px;
        }
        .back-btn:hover {
            background-color: white;
            color: #2e7d32;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 30px 20px;
        }
        h2 {
            color: #333;
            font-size: 26px;
            margin-bottom: 30px;
        }
        .complaint-card {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 5px solid #2196F3;
        }
        .complaint-title {
            font-size: 18px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }
        .complaint-category {
            display: inline-block;
            background-color: #e3f2fd;
            color: #1976d2;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            margin-bottom: 10px;
        }
        .complaint-description {
            color: #666;
            margin-bottom: 10px;
            line-height: 1.6;
        }
        .complaint-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            font-size: 14px;
            color: #999;
        }
        .status-badge {
            padding: 8px 15px;
            border-radius: 20px;
            color: white;
            font-weight: bold;
            font-size: 13px;
        }
        .no-complaints {
            background: white;
            padding: 40px;
            text-align: center;
            border-radius: 8px;
            color: #999;
        }
        .action-buttons {
            display: none;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-title">📋 My Complaints</div>
        <a href='dashboard.php' class="back-btn">← Back to Dashboard</a>
    </div>
    <div class="container">
        <h2>My Reports</h2>
        
        <?php 
        $count = 0;
        while ($row = $result->fetch_assoc()): 
            $count++;
        ?>
            <div class="complaint-card">
                <div class="complaint-title"><?php echo htmlspecialchars($row['title']); ?></div>
                <span class="complaint-category"><?php echo strtoupper($row['category']); ?></span>
                <?php if (!empty($row['image_filename'])): ?>
                    <div style="margin: 15px 0;">
                        <img src="uploads/complaints/<?php echo htmlspecialchars($row['image_filename']); ?>" alt="Complaint image" style="max-width: 100%; height: auto; border-radius: 8px; max-height: 400px;">
                    </div>
                <?php endif; ?>
                <div class="complaint-description"><?php echo nl2br(htmlspecialchars($row['description'])); ?></div>
                <div class="complaint-meta">
                    <div>
                        <strong>Submitted:</strong> <?php echo date('F d, Y h:i A', strtotime($row['created_at'])); ?>
                    </div>
                    <span class="status-badge" style="background-color: <?php echo getStatusColor($row['status']); ?>">
                        <?php echo getStatusBadge($row['status']); ?>
                    </span>
                </div>
                <?php if ($row['status'] == 'resolved'): ?>
                    <div style="margin-top: 15px;">
                        <form method='POST' style='display:inline;' onsubmit='return confirm("Delete this resolved complaint?");'>
                            <input type='hidden' name='delete_complaint' value='1'>
                            <input type='hidden' name='complaint_id' value='<?php echo $row['id']; ?>'>
                            <button type='submit' style='background-color: #ff6f00; color: white; padding: 8px 15px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px;'>Delete Complaint</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
        
        <?php if ($count == 0): ?>
            <div class="no-complaints">
                <p>You haven't submitted any complaints yet.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
