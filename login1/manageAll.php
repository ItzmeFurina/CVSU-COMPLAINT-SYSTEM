<?php
include 'databasecon.php';
session_start();

if (!isset($_SESSION['name'])) {
    header("Location: login.php");
    exit();
}

// Check if admin
$name = $_SESSION['name'];
$sql = "SELECT role FROM users WHERE name = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $name);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if ($user['role'] != 'admin') {
    header("Location: dashboard.php");
    exit();
}

// Handle complaint status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $complaint_id = $_POST['complaint_id'];
    $status = $_POST['status'];

    // Prevent changing a complaint that is already resolved from this page.
    $sql_check = "SELECT status FROM complaints WHERE id = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("i", $complaint_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $current = $result_check ? $result_check->fetch_assoc() : null;
    $stmt_check->close();

    if ($current && $current['status'] !== 'resolved') {
        $sql = "UPDATE complaints SET status = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $status, $complaint_id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: manageAll.php?tab=complaints");
    exit();
}

// Handle user deletion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_user'])) {
    $user_id = $_POST['user_id'];
    
    // Delete complaints first to avoid foreign key constraint
    $sql_complaints = "DELETE FROM complaints WHERE user_id = ?";
    $stmt_complaints = $conn->prepare($sql_complaints);
    $stmt_complaints->bind_param("i", $user_id);
    $stmt_complaints->execute();
    $stmt_complaints->close();
    
    // Then delete the user
    $sql = "DELETE FROM users WHERE id = ? AND role != 'admin'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
    header("Location: admin_dashboard.php?tab=users");
    exit();
}

$tab = isset($_GET['tab']) ? $_GET['tab'] : 'complaints';

if ($tab === 'resolved') {
    $complaints_result = $conn->query("SELECT c.*, u.name, u.email FROM complaints c JOIN users u ON c.user_id = u.id WHERE c.status = 'resolved' ORDER BY c.created_at DESC");
} else {
    $complaints_result = $conn->query("SELECT c.*, u.name, u.email FROM complaints c JOIN users u ON c.user_id = u.id WHERE c.status != 'resolved' ORDER BY c.created_at DESC");
}

$resolved_result = $conn->query("SELECT c.*, u.name, u.email FROM complaints c JOIN users u ON c.user_id = u.id WHERE c.status = 'resolved' ORDER BY c.created_at DESC");

// Get all users
$users_result = $conn->query("SELECT * FROM users WHERE role = 'user' ORDER BY created_at DESC");

function getStatusColor($status) {
    switch($status) {
        case 'pending': return '#ff9800';
        case 'in_progress': return '#2196F3';
        case 'resolved': return '#4CAF50';
        default: return '#999';
    }
}
?>

<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Dashboard</title>
    <style>
        /* Modern Design Overhaul */
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f8fafc; color: #1e293b; line-height: 1.5; }
        
        /* Premium Navigation & Top Bar */
        .top-nav {
            background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%);
            border-bottom: none; padding: 14px 40px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .back-nav-link {
            display: inline-flex; align-items: center; gap: 8px; color: rgba(255,255,255,0.85);
            text-decoration: none; font-size: 14px; font-weight: 600; transition: color 0.2s ease;
        }
        .back-nav-link:hover { color: white; }

        /* Modernized Header */
        .header {
            background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%);
            color: white; padding: 40px; display: flex; justify-content: space-between; 
            align-items: center; border-radius: 16px; margin-bottom: 32px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .header h1 { font-size: 28px; font-weight: 700; letter-spacing: -0.03em; margin-bottom: 4px; }
        .header p { font-size: 14px; color: rgba(255,255,255,0.85); }
        .header p strong { color: #d4edda; }
        
        .logout-btn {
            background-color: rgba(255,255,255,0.2);
            color: white;
            padding: 8px 16px;
            text-decoration: none;
            border-radius: 4px;
            border: 1px solid rgba(255,255,255,0.3);
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            font-size: 14px;
        }

        .logout-btn:hover {
            background-color: rgba(255,255,255,0.3);
            border-color: white;
        }

        /* Main Workspace Container */
        .container { max-width: 1400px; margin: 0 auto; padding: 30px 20px; }

        /* Stats Dashboard Grid */
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 40px; }
        .stat-box {
            background: white; padding: 24px; border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            text-align: left; border: 1px solid #e5e7eb; position: relative; overflow: hidden;
        }
        .stat-box::before {
            content: ''; position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #2e7d32;
        }
        .stat-box h3 { color: #64748b; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 8px; }
        .stat-box .number { font-size: 32px; font-weight: 700; color: #0f172a; }

        /* Modern Tabs (Green Accent) */
        .tabs { display: flex; gap: 8px; margin-bottom: 30px; border-bottom: 1px solid #e2e8f0; padding-bottom: 4px; }
        .tab-button {
            padding: 12px 24px; background: none; border: none; cursor: pointer;
            font-size: 15px; font-weight: 500; border-bottom: 2px solid transparent;
            color: #64748b; transition: all 0.2s ease; border-radius: 6px 6px 0 0;
            display: inline-flex; align-items: center; gap: 8px;
        }
        .tab-button.active { color: #166534; border-bottom: 2px solid #16a34a; font-weight: 600; background: #ecfdf5; }
        .tab-button:hover { color: #15803d; background: #f0fdf4; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }

        /* Sleek Cards */
        .card {
            background: white; padding: 24px; margin-bottom: 20px; border-radius: 12px;
            border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.08); transition: transform 0.3s, box-shadow 0.3s;
        }
        .card:hover { transform: translateY(-4px); box-shadow: 0 8px 25px rgba(0,0,0,0.12); }
        .complaint-card { border-left: 4px solid #2e7d32; }
        .resolved-card { border-left-color: #64748b; }
        .card-actions { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; margin-top: 18px; }
        .status-pill, .info-pill { display: inline-flex; align-items: center; gap: 6px; padding: 8px 12px; border-radius: 9999px; font-size: 13px; font-weight: 600; }
        .status-pill.pending {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-pill.in_progress {
            background-color: #cce5ff;
            color: #004085;
        }
        .status-pill.resolved {
            background-color: #d4edda;
            color: #155724;
        }
        .status-pill.archived {
            background-color: #e2e8f0;
            color: #475569;
        }
        .status-label { background: #eff6ff; color: #1d4ed8; }
        .info-pill { color: #475569; background: #f8fafc; font-weight: 500; }
        .category-badge.light { background:#e2e8f0; color:#475569; }
        .modal-description { background:#f8fafc; padding:16px; border-radius:8px; border:1px solid #e2e8f0; margin-bottom:14px; }
        .modal-note { color:#94a3b8; }
        .user-card { border-left: 4px solid #2e7d32; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 18px; }
        .user-card form { margin-left: auto; }

        /* Typography Inside Cards */
        .complaint-title { font-size: 18px; font-weight: 600; color: #0f172a; margin-bottom: 10px; }
        .complaint-meta { display: flex; gap: 16px; margin-bottom: 14px; font-size: 13px; flex-wrap: wrap; align-items: center; color: #64748b; }
        .complaint-description {
            color: #334155; margin: 14px 0; padding: 16px; background: #f8fafc;
            border-radius: 8px; font-size: 14px; border: 1px solid #f1f5f9;
        }
        .category-badge {
            display: inline-block;
            background-color: #e3f2fd;
            color: #1976d2;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        /* Forms & Inputs */
        .status-form select {
            padding: 8px 12px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 13px;
            background-color: white; color: #334155; outline: none; transition: border-color 0.2s;
        }
        .status-form select:focus { border-color: #2e7d32; }
        
        /* Modern Action Buttons */
        .view-btn, .status-form button, .action-btn {
            background: none;
            border: 2px solid #2e7d32;
            color: #2e7d32;
            padding: 8px 16px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .view-btn:hover, .status-form button:hover, .action-btn:hover {
            background-color: #2e7d32;
            color: white;
            transform: translateY(-1px);
        }

        .delete-btn {
            background: #fee2e2; color: #ef4444; padding: 10px 18px; border: 1px solid #fca5a5;
            border-radius: 8px; cursor: pointer; font-weight: 500; font-size: 13px; transition: all 0.2s;
        }
        .delete-btn:hover { background: #ef4444; color: white; transform: translateY(-1px); }

        /* User Grid Info */
        .user-info h3 { margin-bottom: 6px; color: #0f172a; font-size: 16px; font-weight: 600; }
        .user-info p { color: #475569; font-size: 13px; margin: 4px 0; }

        /* Clean Modal styling */
        .modal {
            display: none; position: fixed; z-index: 1000; left: 0; top: 0;
            width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px);
        }
        .modal-content {
            background: #fff; margin: 6% auto; padding: 30px; border-radius: 16px;
            width: 90%; max-width: 700px; max-height: 80vh; overflow-y: auto;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25); border: 1px solid #e2e8f0;
        }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
        .modal-header h3 { margin: 0; color: #0f172a; font-size: 20px; font-weight: 700; }
        .close { color: #94a3b8; font-size: 24px; font-weight: bold; cursor: pointer; transition: color 0.2s; }
        .close:hover { color: #1e293b; }
        .modal-body { line-height: 1.6; color: #334155; font-size: 14px; }
        .modal-body p { margin-bottom: 12px; }
        .modal-image { max-width: 100%; height: auto; margin-top: 16px; border-radius: 8px; border: 1px solid #e2e8f0; }

        /* Empty States */
        h2 { color: #0f172a; font-size: 20px; font-weight: 700; margin-bottom: 24px; }
        .no-items { text-align: center; padding: 60px 20px; color: #64748b; background: white; border-radius: 12px; border: 2px dashed #cbd5e1; }
    </style>
</head>
<body>

    <!-- Minimalist Top Navigation containing the Back Action Link -->
    <div class="top-nav">
        <a href='dashboard.php' class="back-nav-link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            Back to Dashboard
        </a>
        <div class="header-right">
            <a href='logout.php' class="logout-btn">Logout</a>
        </div>
    </div>

    <div class="container">
        
        <!-- Modernized Admin Header Banner -->
        <div class="header">
            <div>
                <h1>Manage Workspace</h1>
                <p>System Administrator Control Panel Panel • Active User: <strong><?php echo htmlspecialchars($_SESSION['name']); ?></strong></p>
            </div>
        </div>

        <div class="stats">
            <div class="stat-box">
                <h3>Total Complaints</h3>
                <div class="number"><?php echo $conn->query("SELECT COUNT(*) as count FROM complaints")->fetch_assoc()['count']; ?></div>
            </div>
            <div class="stat-box">
                <h3>Pending</h3>
                <div class="number"><?php echo $conn->query("SELECT COUNT(*) as count FROM complaints WHERE status = 'pending'")->fetch_assoc()['count']; ?></div>
            </div>
            <div class="stat-box">
                <h3>In Progress</h3>
                <div class="number"><?php echo $conn->query("SELECT COUNT(*) as count FROM complaints WHERE status = 'in_progress'")->fetch_assoc()['count']; ?></div>
            </div>
            <div class="stat-box">
                <h3>Resolved</h3>
                <div class="number"><?php echo $conn->query("SELECT COUNT(*) as count FROM complaints WHERE status = 'resolved'")->fetch_assoc()['count']; ?></div>
            </div>
            <div class="stat-box">
                <h3>Total Users</h3>
                <div class="number"><?php echo $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'")->fetch_assoc()['count']; ?></div>
            </div>
        </div>

        <div class="tabs">
            <button class="tab-button <?php echo $tab == 'complaints' ? 'active' : ''; ?>" onclick="switchTab('complaints', this)">
                📋 Active Complaints
            </button>
            <button class="tab-button <?php echo $tab == 'resolved' ? 'active' : ''; ?>" onclick="switchTab('resolved', this)">
                ✅ Resolved Complaints
            </button>
            <button class="tab-button <?php echo $tab == 'users' ? 'active' : ''; ?>" onclick="switchTab('users', this)">
                👥 Manage Users
            </button>
        </div>

        <div id="complaints" class="tab-content <?php echo $tab == 'complaints' ? 'active' : ''; ?>">
            <h2>All Complaints</h2>
            <?php 
            $count = 0;
            while ($row = $complaints_result->fetch_assoc()): 
                $count++;
            ?>
                <div class="card complaint-card">
                    <div class="complaint-title"><?php echo htmlspecialchars($row['title']); ?></div>
                    <div class="complaint-meta">
                        <span class="category-badge"><?php echo strtoupper($row['category']); ?></span>
                        <span>
                            By: <strong><?php echo htmlspecialchars($row['name']); ?></strong> (<?php echo htmlspecialchars($row['email']); ?>)
                        </span>
                        <span>
                            <?php echo date('F d, Y h:i A', strtotime($row['created_at'])); ?>
                        </span>
                    </div>
                    <div class="complaint-description">
                        <?php echo nl2br(htmlspecialchars($row['description'])); ?>
                    </div>
                    <div class="card-actions">
                        <button type="button" class="view-btn" onclick="openModal(<?php echo $row['id']; ?>)">
                            View Detailed Info
                        </button>
                        <?php if ($row['status'] == 'resolved'): ?>
                            <span class="status-pill resolved">Resolved</span>
                            <span class="info-pill">This complaint is already resolved.</span>
                        <?php else: ?>
                            <form method='POST' class="status-form" onsubmit="return confirm('Are you sure you want to change this complaint status?');">
                                <span class="info-pill status-label">Status:</span>
                                <input type='hidden' name='complaint_id' value='<?php echo $row['id']; ?>'>
                                <select name='status' required>
                                    <option value='pending' <?php echo $row['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value='in_progress' <?php echo $row['status'] == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value='resolved' <?php echo $row['status'] == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                </select>
                                <button type='submit' name='update_status'>Update</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
            <?php if ($count == 0): ?>
                <div class="no-items">
                    <p>No complaints found.</p>
                </div>
            <?php endif; ?>
        </div>

        <div id="resolved" class="tab-content <?php echo $tab == 'resolved' ? 'active' : ''; ?>">
            <h2>Resolved Complaints</h2>
            <?php 
            $resolved_count = 0;
            while ($row = $resolved_result->fetch_assoc()): 
                $resolved_count++;
            ?>
                <div class="card complaint-card resolved-card">
                    <div class="complaint-title"><?php echo htmlspecialchars($row['title']); ?></div>
                    <div class="complaint-meta">
                        <span class="category-badge light"><?php echo strtoupper($row['category']); ?></span>
                        <span>
                            By: <strong><?php echo htmlspecialchars($row['name']); ?></strong> (<?php echo htmlspecialchars($row['email']); ?>)
                        </span>
                        <span>
                            <?php echo date('F d, Y h:i A', strtotime($row['created_at'])); ?>
                        </span>
                    </div>
                    <div class="complaint-description">
                        <?php echo nl2br(htmlspecialchars($row['description'])); ?>
                    </div>
                    <div class="card-actions">
                        <button type="button" class="view-btn" onclick="openModal(<?php echo $row['id']; ?>)">
                            View
                        </button>
                        <span class="status-pill archived">Archived</span>
                        <span class="info-pill">This complaint is kept for record.</span>
                    </div>
                </div>
            <?php endwhile; ?>
            <?php if ($resolved_count == 0): ?>
                <div class="no-items">
                    <p>No resolved complaints found.</p>
                </div>
            <?php endif; ?>
        </div>

        <div id="users" class="tab-content <?php echo $tab == 'users' ? 'active' : ''; ?>">
            <h2>Manage Users</h2>
            <?php 
            $count = 0;
            while ($row = $users_result->fetch_assoc()): 
                $count++;
            ?>
                <div class="card user-card">
                    <div class="user-info">
                        <h3><?php echo htmlspecialchars($row['name']); ?></h3>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($row['email']); ?></p>
                        <p><strong>Address:</strong> <?php echo htmlspecialchars($row['address'] ?? 'N/A'); ?></p>
                        <p><strong>Gender:</strong> <?php echo htmlspecialchars($row['gender'] ?? 'N/A'); ?></p>
                        <p><strong>Registered:</strong> <?php echo date('F d, Y', strtotime($row['created_at'])); ?></p>
                    </div>
                    <form method='POST'>
                        <input type='hidden' name='user_id' value='<?php echo $row['id']; ?>'>
                        <button type='submit' name='delete_user' class="delete-btn" onclick="return confirm('Are you sure you want to delete this user? All their complaints will also be deleted.');">Delete User</button>
                    </form>
                </div>
            <?php endwhile; ?>
            <?php if ($count == 0): ?>
                <div class="no-items">
                    <p>No regular users found.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div id="complaintModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Complaint Details</h3>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <div class="modal-body" id="modalBody"></div>
        </div>
    </div>

    <script>
        function switchTab(tab, button) {
            document.getElementById('complaints').classList.remove('active');
            document.getElementById('resolved').classList.remove('active');
            document.getElementById('users').classList.remove('active');
            
            document.querySelectorAll('.tab-button').forEach(btn => btn.classList.remove('active'));
            
            document.getElementById(tab).classList.add('active');
            if (button) {
                button.classList.add('active');
            }
            
            window.history.replaceState(null, null, '?tab=' + tab);
        }

        function openModal(complaintId) {
            const modal = document.getElementById('complaintModal');
            const body = document.getElementById('modalBody');
            const title = document.getElementById('modalTitle');
            
            title.textContent = 'Loading...';
            body.innerHTML = '<p>Loading complaint details...</p>';
            modal.style.display = 'block';

            fetch('view_complaint_ajax.php?id=' + complaintId)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        title.textContent = 'Error';
                        body.innerHTML = '<p>' + data.error + '</p>';
                        return;
                    }

                    title.textContent = data.title;
                    let html = '<p><strong>Status:</strong> ' + data.status_readable + '</p>';
                    html += '<p><strong>Category:</strong> ' + data.category + '</p>';
                    html += '<p><strong>Submitted by:</strong> ' + data.user_name + ' (' + data.user_email + ')</p>';
                    html += '<p><strong>Date:</strong> ' + data.created_at_formatted + '</p>';
                    html += '<p><strong>Description:</strong></p><div class="modal-description">' + data.description_html + '</div>';
                    if (data.image_url) {
                        html += '<p><strong>Image:</strong></p><img src="' + data.image_url + '" class="modal-image" alt="Complaint image">';
                    } else {
                        html += '<p class="modal-note"><strong>Image:</strong> No image attached</p>';
                    }
                    body.innerHTML = html;
                })
                .catch(error => {
                    title.textContent = 'Error';
                    body.innerHTML = '<p>Failed to load complaint details.</p>';
                });
        }

        function closeModal() {
            document.getElementById('complaintModal').style.display = 'none';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('complaintModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>