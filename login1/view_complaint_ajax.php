<?php
include 'databasecon.php';
session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['name'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$name = $_SESSION['name'];
// get user info
$sql = "SELECT id, role FROM users WHERE name = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $name);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($res);
if (!$user) {
    echo json_encode(['error' => 'User not found']);
    exit();
}
$user_id = $user['id'];
$user_role = $user['role'];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['error' => 'Invalid complaint id']);
    exit();
}

$complaint_id = (int) $_GET['id'];

$sql = "SELECT c.*, u.name as user_name, u.email as user_email FROM complaints c JOIN users u ON c.user_id = u.id WHERE c.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $complaint_id);
$stmt->execute();
$result = $stmt->get_result();
$complaint = $result->fetch_assoc();

if (!$complaint) {
    echo json_encode(['error' => 'Complaint not found']);
    exit();
}

// permission check: admins can view all, users can view their own
if ($user_role !== 'admin' && $complaint['user_id'] != $user_id) {
    echo json_encode(['error' => 'Access denied']);
    exit();
}

function statusReadable($s) {
    switch ($s) {
        case 'pending': return 'Pending';
        case 'in_progress': return 'In Progress';
        case 'resolved': return 'Resolved';
        default: return $s;
    }
}

$image_url = null;
if (!empty($complaint['image_filename'])) {
    $path = 'uploads/complaints/' . $complaint['image_filename'];
    if (file_exists($path)) {
        $image_url = $path;
    }
}

echo json_encode([
    'title' => $complaint['title'],
    'description_html' => nl2br(htmlspecialchars($complaint['description'])),
    'category' => $complaint['category'],
    'status' => $complaint['status'],
    'status_readable' => statusReadable($complaint['status']),
    'created_at_formatted' => date('F d, Y h:i A', strtotime($complaint['created_at'])),
    'user_name' => $complaint['user_name'],
    'user_email' => $complaint['user_email'],
    'image_url' => $image_url
]);
