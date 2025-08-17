<?php
session_start();

// Verify admin authentication
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true || $_SESSION['admin_role'] !== 'admin') {
    $_SESSION['toast'] = ['type' => 'error', 'message' => 'Please login to access admin panel'];
    header("Location: login.php");
    exit();
}

require_once '../includes/db.php';

// Fetch statistics from database
try {
    // Get resident count
    $residentsCount = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
    
    // Get rider count
    $ridersCount = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'rider'")->fetchColumn();
    
    // Get bin requests statistics
    $binStats = $pdo->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
        FROM bin_requests")->fetch();
    
    // Get pickup schedules statistics
    $pickupStats = $pdo->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
        FROM pickups")->fetch();
    
    // Get recent activities (combine different types)
    $recentActivities = [];
    
    // Recent bin requests
    $recentBinRequests = $pdo->query("SELECT 
        br.id, br.date, u.first_name, u.last_name, br.status 
        FROM bin_requests br
        JOIN users u ON br.name = CONCAT(u.first_name, ' ', u.last_name)
        ORDER BY br.date DESC LIMIT 3")->fetchAll();
    
    foreach ($recentBinRequests as $request) {
        $recentActivities[] = [
            'type' => 'bin_request',
            'text' => "New bin request from {$request['first_name']} {$request['last_name']}",
            'time' => $request['date'],
            'status' => $request['status']
        ];
    }
    
    // Recent pickups
    $recentPickups = $pdo->query("SELECT 
        p.id, p.pickup_date, u.first_name, u.last_name, p.status 
        FROM pickups p
        JOIN users u ON p.name = CONCAT(u.first_name, ' ', u.last_name)
        ORDER BY p.date_created DESC LIMIT 3")->fetchAll();
    
    foreach ($recentPickups as $pickup) {
        $recentActivities[] = [
            'type' => 'pickup',
            'text' => "Pickup scheduled for {$pickup['first_name']} {$pickup['last_name']} on " . date('M j', strtotime($pickup['pickup_date'])),
            'time' => $pickup['pickup_date'],
            'status' => $pickup['status']
        ];
    }
    
    // Recent user signups
    $newUsers = $pdo->query("SELECT first_name, last_name, created_at 
        FROM users 
        ORDER BY created_at DESC LIMIT 2")->fetchAll();
    
    foreach ($newUsers as $user) {
        $recentActivities[] = [
            'type' => 'user',
            'text' => "New user signup: {$user['first_name']} {$user['last_name']}",
            'time' => $user['created_at'],
            'status' => 'completed'
        ];
    }
    
    // Sort activities by time (newest first)
    usort($recentActivities, function($a, $b) {
        return strtotime($b['time']) - strtotime($a['time']);
    });
    
    // Limit to 5 most recent activities
    $recentActivities = array_slice($recentActivities, 0, 5);

} catch (PDOException $e) {
    $_SESSION['toast'] = ['type' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
    $residentsCount = $ridersCount = 0;
    $binStats = ['total' => 0, 'pending' => 0];
    $pickupStats = ['total' => 0, 'pending' => 0];
    $recentActivities = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="../assets/css/admin dashboard.css">
  <link rel="shortcut icon" type="image/jpg" href="../assets/images/medium bin.jpg"/>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Toastr CSS -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
  <style>
    /* Custom styles to match other admin pages */
    body {
      font-size: 14px;
    }
    .sidebar {
      width: 220px;
    }
    h1 {
      font-size: 1.8rem;
      margin-bottom: 1.5rem;
    }
    h2 {
      font-size: 1.4rem;
      margin-bottom: 1rem;
    }
    h5 {
      font-size: 1.1rem;
    }
    .card {
      font-size: 0.9rem;
      border: none;
      box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);
    }
    .card-body {
      padding: 1.25rem;
    }
    .stats-card {
      text-align: center;
      padding: 1.5rem;
      margin-bottom: 1.5rem;
    }
    .stats-card .card-title {
      font-size: 1rem;
      margin-bottom: 0.5rem;
    }
    .stats-card .card-value {
      font-size: 1.5rem;
      font-weight: bold;
    }
    .activity-list {
      list-style: none;
      padding: 0;
    }
    .activity-item {
      padding: 0.75rem 1.25rem;
      border-bottom: 1px solid rgba(0,0,0,0.05);
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .activity-item:last-child {
      border-bottom: none;
    }
    .activity-time {
      font-size: 0.75rem;
      color: #6c757d;
    }
    .status-badge {
      padding: 0.25rem 0.5rem;
      border-radius: 0.25rem;
      font-size: 0.75rem;
      font-weight: bold;
      text-transform: capitalize;
    }
    .status-badge.pending {
      background-color: #fff3cd;
      color: #856404;
    }
    .status-badge.approved {
      background-color: #d4edda;
      color: #155724;
    }
    .status-badge.completed {
      background-color: #d1ecf1;
      color: #0c5460;
    }
    /* Toastr customization */
    .toast {
      font-size: 0.85rem;
    }
    .stats-row {
      margin-bottom: 1.5rem;
    }
  </style>
</head>
<body>
  <div class="sidebar">
    <h1>♻️ WMS</h1>
    <h2>Admin</h2>
    <ul>
      <li><a href="admin-dashboard.php" class="active">Dashboard</a></li>
      <li><a href="manage-users.php">Manage Users</a></li>
      <li><a href="bin-requests.php">Manage Bin Requests</a></li>
      <li><a href="pickup-schedules.php">Manage Pickup Schedules</a></li>
      <li><a href="complaints.php">Complaints</a></li>
      <li><a href="contact-messages.php">Contact Messages</a></li>
      <li><a href="../logout.php">Logout</a></li>
    </ul>
  </div>

  <div class="main-content">
    <h1>Welcome, Admin</h1>

    <div class="row stats-row g-4">
      <div class="col-md-3">
        <div class="card stats-card">
          <div class="card-body">
            <h5 class="card-title">👥 Residents</h5>
            <div class="card-value"><?= $residentsCount ?></div>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card stats-card">
          <div class="card-body">
            <h5 class="card-title">🛵 Riders</h5>
            <div class="card-value"><?= $ridersCount ?></div>
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card stats-card">
          <div class="card-body">
            <h5 class="card-title">🗑️ Bin Requests</h5>
            <div class="card-value"><?= $binStats['total'] ?></div>
            <!-- <small class="text-muted">(<?= $binStats['pending'] ?> pending)</small> -->
          </div>
        </div>
      </div>
      <div class="col-md-3">
        <div class="card stats-card">
          <div class="card-body">
            <h5 class="card-title">📅 Pickups</h5>
            <div class="card-value"><?= $pickupStats['total'] ?></div>
            <!-- <small class="text-muted">(<?= $pickupStats['pending'] ?> pending)</small> -->
          </div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Recent Activities</h5>
      </div>
      <div class="card-body">
        <ul class="activity-list">
          <?php foreach ($recentActivities as $activity): ?>
          <li class="activity-item">
            <div>
              <?= htmlspecialchars($activity['text']) ?>
              <span class="activity-time"><?= date('M j, g:i a', strtotime($activity['time'])) ?></span>
            </div>
            <span class="badge status-badge <?= $activity['status'] ?>"><?= ucfirst($activity['status']) ?></span>
          </li>
          <?php endforeach; ?>
          <?php if (empty($recentActivities)): ?>
            <li class="activity-item text-muted">No recent activities found</li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </div>

  <!-- Bootstrap JS Bundle with Popper -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <!-- jQuery -->
  <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
  <!-- Toastr JS -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
  
  <script>
    $(document).ready(function() {
      // Toastr options
      toastr.options = {
        "closeButton": true,
        "debug": false,
        "newestOnTop": true,
        "progressBar": true,
        "positionClass": "toast-top-right",
        "preventDuplicates": false,
        "onclick": null,
        "showDuration": "300",
        "hideDuration": "1000",
        "timeOut": "5000",
        "extendedTimeOut": "1000",
        "showEasing": "swing",
        "hideEasing": "linear",
        "showMethod": "fadeIn",
        "hideMethod": "fadeOut"
      };

      // Show toast message if set in session
      <?php if (isset($_SESSION['toast'])): ?>
        toastr.<?= $_SESSION['toast']['type'] ?>('<?= $_SESSION['toast']['message'] ?>');
        <?php unset($_SESSION['toast']); ?>
      <?php endif; ?>
    });
  </script>
</body>
</html>