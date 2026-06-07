<?php
include "databasecon.php";
session_start();



// Regenerate session ID to prevent session fixation
if (!isset($_SESSION['regenerated'])) {
    session_regenerate_id(true);
    $_SESSION['regenerated'] = true;
}

// Check if session is expired (optional - 30 minutes)
$session_timeout = 1800; // 30 minutes
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $session_timeout) {
    session_unset();
    session_destroy();
    header("Location: login.php?expired=1");
    exit();
}
$_SESSION['last_activity'] = time();

if (!isset($_SESSION['name'])) {
    header("Location: login.php");
    exit();
}

$name = $_SESSION['name'];
$sql = "SELECT id, role FROM users WHERE name = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $name);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
$role = $user['role'];
$user_id = $user['id'];

// Get statistics for user/admin
if ($role == 'admin') {
    $total = $conn->query("SELECT COUNT(*) as count FROM complaints")->fetch_assoc()['count'];
    $pending = $conn->query("SELECT COUNT(*) as count FROM complaints WHERE status = 'pending'")->fetch_assoc()['count'];
    $resolved = $conn->query("SELECT COUNT(*) as count FROM complaints WHERE status = 'resolved'")->fetch_assoc()['count'];
    $recent = $conn->query("SELECT c.*, u.name, u.email FROM complaints c JOIN users u ON c.user_id = u.id ORDER BY c.created_at DESC LIMIT 5");
} else {
    $total = $conn->query("SELECT COUNT(*) as count FROM complaints WHERE user_id = $user_id")->fetch_assoc()['count'];
    $pending = $conn->query("SELECT COUNT(*) as count FROM complaints WHERE user_id = $user_id AND status = 'pending'")->fetch_assoc()['count'];
    $resolved = $conn->query("SELECT COUNT(*) as count FROM complaints WHERE user_id = $user_id AND status = 'resolved'")->fetch_assoc()['count'];
    $recent = $conn->query("SELECT * FROM complaints WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5");
}
?>

<!DOCTYPE html>
<html>

<head>
  <title>Dashboard - Complaints</title>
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

    /* Header Navigation */
    .header {
      background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%);
      color: white;
      padding: 15px 30px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      box-shadow: 0 4px 12px rgba(0,0,0,0.15);
      position: sticky;
      top: 0;
      z-index: 100;
    }

    .header-left {
      display: flex;
      align-items: center;
      gap: 40px;
      flex: 1;
    }

    .header-title {
      font-size: 22px;
      font-weight: 700;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .nav-links {
      display: flex;
      gap: 30px;
      list-style: none;
    }

    .nav-links a {
      color: rgba(255,255,255,0.8);
      text-decoration: none;
      font-size: 14px;
      font-weight: 500;
      transition: color 0.3s;
    }

    .nav-links a:hover {
      color: white;
    }

    .header-right {
      display: flex;
      align-items: center;
      gap: 15px;
    }

    .user-info {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 14px;
    }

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

    /* Main Container */
    .container {
      max-width: 1400px;
      margin: 0 auto;
      padding: 30px 20px;
    }

    .page-title {
      font-size: 32px;
      font-weight: 700;
      color: #222;
      margin-bottom: 30px;
    }

    /* Stats Grid */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 20px;
      margin-bottom: 40px;
    }

    .stat-card {
      background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%);
      color: white;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      display: flex;
      justify-content: space-between;
      align-items: center;
      transition: transform 0.3s, box-shadow 0.3s;
    }

    .stat-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    }

    .stat-card.pending {
      background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);
    }

    .stat-card.resolved {
      background: linear-gradient(135deg, #4CAF50 0%, #388E3C 100%);
    }

    .stat-info h3 {
      font-size: 14px;
      font-weight: 600;
      opacity: 0.9;
      margin-bottom: 10px;
      text-transform: uppercase;
      letter-spacing: 1px;
    }

    .stat-number {
      font-size: 48px;
      font-weight: 700;
    }

    .stat-icon {
      font-size: 60px;
      opacity: 0.6;
    }

    /* Main Content Grid */
    .content-grid {
      display: grid;
      grid-template-columns: 1fr 350px;
      gap: 30px;
    }

    /* Recent Incidents Section */
    .section {
      background: white;
      border-radius: 12px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.08);
      overflow: hidden;
    }

    .section-header {
      background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%);
      color: white;
      padding: 20px 25px;
      font-size: 18px;
      font-weight: 700;
    }

    .section-content {
      padding: 25px;
    }

    .incidents-table {
      width: 100%;
      border-collapse: collapse;
    }

    .incidents-table thead {
      background-color: #f5f5f5;
      border-bottom: 2px solid #eee;
    }

    .incidents-table th {
      padding: 15px;
      text-align: left;
      font-size: 13px;
      font-weight: 700;
      color: #555;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .incidents-table td {
      padding: 15px;
      border-bottom: 1px solid #eee;
      font-size: 14px;
    }

    .incidents-table tbody tr:hover {
      background-color: #f9f9f9;
    }

    .incident-title {
      font-weight: 700;
      color: #222;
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

    .status-badge {
      display: inline-block;
      padding: 6px 12px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 700;
      text-align: center;
    }

    .status-pending {
      background-color: #fff3cd;
      color: #856404;
    }

    .status-resolved {
      background-color: #d4edda;
      color: #155724;
    }

    .status-in_progress {
      background-color: #cce5ff;
      color: #004085;
    }

    .action-btn {
      background: none;
      border: 2px solid #2e7d32;
      color: #2e7d32;
      padding: 6px 12px;
      border-radius: 20px;
      cursor: pointer;
      font-size: 12px;
      font-weight: 600;
      transition: all 0.3s;
    }

    .action-btn:hover {
      background-color: #2e7d32;
      color: white;
    }

    .no-data {
      text-align: center;
      padding: 40px 20px;
      color: #999;
    }

    /* Quick Actions Sidebar */
    .quick-actions {
      display: flex;
      flex-direction: column;
      gap: 20px;
    }

    .action-card {
      background: white;
      border-radius: 12px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.08);
      overflow: hidden;
    }

    .action-card .section-header {
      background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%);
      color: white;
      padding: 20px 25px;
      font-size: 18px;
      font-weight: 700;
      border-bottom: none;
      margin-bottom: 0;
    }

    .action-card .section-content {
      padding: 25px;
      display: flex;
      flex-direction: column;
      gap: 15px;
    }

    .action-card .action-item {
      display: flex;
      justify-content: center;
      align-items: center;
      width: 100%;
      padding: 14px 20px;
      border-radius: 8px;
      font-size: 15px;
      font-weight: 600;
      text-decoration: none;
      transition: all 0.2s ease;
      cursor: pointer;
    }

    .action-item.primary {
      background-color: #2e7d32;
      color: white !important;
      border: 1px solid #2e7d32;
    }

    .action-item.primary:hover {
      background-color: #1b5e20;
      border-color: #1b5e20;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(46, 125, 50, 0.2);
    }

    .action-item.secondary {
      background-color: white;
      color: #2e7d32 !important;
      border: 1px solid #e0e0e0;
    }

    .action-item.secondary:hover {
      border-color: #2e7d32;
      color: #2e7d32;
      background-color: #f1f8f4;
      transform: translateY(-2px);
      box-shadow: 0 4px 8px rgba(0,0,0,0.05);
    }

    /* Responsive */
    @media (max-width: 768px) {
      .content-grid {
        grid-template-columns: 1fr;
      }

      .stats-grid {
        grid-template-columns: 1fr;
      }

      .nav-links {
        gap: 15px;
        font-size: 12px;
      }

      .incidents-table {
        font-size: 12px;
      }

      .incidents-table th, .incidents-table td {
        padding: 10px;
      }
    }

    
  </style>
</head>

<body>
  <div class="header">
    <div class="header-left">
      <div class="header-title">⚠️ Complaint Reporting</div>
      <ul class="nav-links">
        <li><a href="dashboard.php">Dashboard</a></li>
        <?php if ($role == 'admin'): ?>
          <li><a href="manageAll.php">Manage</a></li>
        <?php else: ?>
          <li><a href="view_complaints.php">My Reports</a></li>
        <?php endif; ?>
      </ul>
    </div>
    <div class="header-right">
      <div class="user-info">
        <span><?php echo htmlspecialchars($_SESSION['name']); ?></span>
        <?php if ($role == 'admin'): ?>
          <span style="background: rgba(255,255,255,0.3); padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: 700;">ADMIN</span>
        <?php endif; ?>
      </div>
      <a href="logout.php" class="logout-btn">Logout</a>
    </div>
  </div>

  <div class="container">
    <h1 class="page-title">Dashboard</h1>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-info">
          <h3>Total Incidents</h3>
          <div class="stat-number"><?php echo $total; ?></div>
        </div>
        <div class="stat-icon">📋</div>
      </div>

      <div class="stat-card pending">
        <div class="stat-info">
          <h3>Pending</h3>
          <div class="stat-number"><?php echo $pending; ?></div>
        </div>
        <div class="stat-icon">⏱️</div>
      </div>

      <div class="stat-card resolved">
        <div class="stat-info">
          <h3>Resolved</h3>
          <div class="stat-number"><?php echo $resolved; ?></div>
        </div>
        <div class="stat-icon">✓</div>
      </div>
    </div>

    <div class="content-grid">
      <div class="section">
        <div class="section-header">
          📋 Recent Complaints
        </div>
        <div class="section-content">
          <?php if ($recent && $recent->num_rows > 0): ?>
            <table class="incidents-table">
              <thead>
                <tr>
                  <th>Title</th>
                  <th>Category</th>
                  <th>Status</th>
                  <th>Date</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($row = $recent->fetch_assoc()): ?>
                  <tr>
                    <td class="incident-title"><?php echo htmlspecialchars(substr($row['title'], 0, 30)); ?></td>
                    <td><span class="category-badge"><?php echo strtoupper($row['category']); ?></span></td>
                    <td>
                      <span class="status-badge status-<?php echo $row['status']; ?>">
                        <?php 
                        $status_text = ['pending' => 'Pending', 'in_progress' => 'In Progress', 'resolved' => 'Resolved'];
                        echo $status_text[$row['status']] ?? $row['status'];
                        ?>
                      </span>
                    </td>
                    <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                    <td>
                      <button class="action-btn" onclick="alert('Title: ' + '<?php echo htmlspecialchars($row['title']); ?>' + '\n\nDescription: ' + '<?php echo htmlspecialchars(substr($row['description'], 0, 100)); ?>')">View</button>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          <?php else: ?>
            <div class="no-data">
              <p>📭 No Complaint reported yet.</p>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="quick-actions">
        <div class="action-card">
          <div class="section-header">⚡ Quick Actions</div>
          <div class="section-content">
            <?php if ($role !== 'admin'): ?>
              <a href="submit_complaint.php" class="action-item primary">+ Report New Complaint</a>
            <?php endif; ?>
            <?php if ($role == 'admin'): ?>
              <a href="manageAll.php" class="action-item secondary">👥 Manage All</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    // Force page refresh when using browser back/forward to ensure session is valid
    window.addEventListener('pageshow', function(event) {
      if (event.persisted) {
        location.reload();
      }
    });

    // Prevent browser from going back to login page
    window.addEventListener('pagehide', function() {
      if (performance.navigation.type === 2) {
        location.reload();
      }
    });

    // Additional cache busting - add timestamp to prevent any caching
    if (window.history.replaceState) {
      window.history.replaceState(null, null, window.location.href + (window.location.href.indexOf('?') > -1 ? '&' : '?') + 't=' + Date.now());
    }

    // Check session every 5 minutes
    setInterval(function() {
      fetch(window.location.href, {
        method: 'HEAD',
        cache: 'no-cache'
      }).then(function(response) {
        if (response.status === 302 || response.redirected) {
          window.location.href = 'login.php';
        }
      }).catch(function() {
        // If fetch fails, assume session expired
        window.location.href = 'login.php';
      });
    }, 300000); // 5 minutes
  </script>
</body>

</html>