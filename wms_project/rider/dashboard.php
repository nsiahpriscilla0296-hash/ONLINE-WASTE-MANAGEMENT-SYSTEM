<?php
session_start();

if (!isset($_SESSION['rider_loggedin']) || 
    $_SESSION['rider_loggedin'] !== true || 
    $_SESSION['rider_role'] !== 'rider') {
    header("Location: login.php");
    exit();
}

require_once '../includes/db.php';

$rider_id = $_SESSION['rider_id'];

try {
    // Get assigned bin requests
    $assignedBinRequests = $pdo->prepare("SELECT 
        br.id, br.name, br.bin_type, br.status, br.date, 
        u.phone, u.email
        FROM bin_requests br
        JOIN users u ON br.name = CONCAT(u.first_name, ' ', u.last_name)
        WHERE br.rider_id = :rider_id
        ORDER BY br.date DESC");
    $assignedBinRequests->execute(['rider_id' => $rider_id]);
    
    // Get assigned pickups
    $assignedPickups = $pdo->prepare("SELECT 
        p.id, p.name, p.pickup_date, p.pickup_time, p.waste_type, 
        p.region, p.city, p.status, p.date_created,
        u.phone, u.email
        FROM pickups p
        JOIN users u ON p.name = CONCAT(u.first_name, ' ', u.last_name)
        WHERE p.rider_id = :rider_id
        ORDER BY p.pickup_date DESC");
    $assignedPickups->execute(['rider_id' => $rider_id]);
    
    // Count pending tasks
    $pendingBinRequests = $pdo->prepare("SELECT COUNT(*) 
        FROM bin_requests 
        WHERE rider_id = :rider_id AND status = 'approved'");
    $pendingBinRequests->execute(['rider_id' => $rider_id]);
    $pendingBinCount = $pendingBinRequests->fetchColumn();
    
    $pendingPickups = $pdo->prepare("SELECT COUNT(*) 
        FROM pickups 
        WHERE rider_id = :rider_id AND status = 'approved'");
    $pendingPickups->execute(['rider_id' => $rider_id]);
    $pendingPickupCount = $pendingPickups->fetchColumn();
    
    // Get recent notifications (combine bin requests and pickups)
    $recentNotifications = [];
    
    // Recent bin requests
    $recentBinRequests = $pdo->prepare("SELECT 
        br.id, br.date, br.name, br.status 
        FROM bin_requests br
        WHERE br.rider_id = :rider_id
        ORDER BY br.date DESC LIMIT 3");
    $recentBinRequests->execute(['rider_id' => $rider_id]);
    
    foreach ($recentBinRequests->fetchAll() as $request) {
        $recentNotifications[] = [
            'type' => 'bin_request',
            'text' => "Bin request assigned: {$request['name']}",
            'time' => $request['date'],
            'status' => $request['status']
        ];
    }
    
    // Recent pickups
    $recentPickups = $pdo->prepare("SELECT 
        p.id, p.pickup_date, p.name, p.status 
        FROM pickups p
        WHERE p.rider_id = :rider_id
        ORDER BY p.date_created DESC LIMIT 3");
    $recentPickups->execute(['rider_id' => $rider_id]);
    
    foreach ($recentPickups->fetchAll() as $pickup) {
        $recentNotifications[] = [
            'type' => 'pickup',
            'text' => "Pickup assigned: {$pickup['name']} on " . date('M j', strtotime($pickup['pickup_date'])),
            'time' => $pickup['pickup_date'],
            'status' => $pickup['status']
        ];
    }
    
    // Sort notifications by time (newest first)
    usort($recentNotifications, function($a, $b) {
        return strtotime($b['time']) - strtotime($a['time']);
    });
    
    // Limit to 5 most recent notifications
    $recentNotifications = array_slice($recentNotifications, 0, 5);

} catch (PDOException $e) {
    $_SESSION['toast'] = ['type' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
    $assignedBinRequests = [];
    $assignedPickups = [];
    $pendingBinCount = $pendingPickupCount = 0;
    $recentNotifications = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Rider Dashboard</title>
  <link rel="stylesheet" href="../assets/css/admin dashboard.css">
  <link rel="shortcut icon" type="image/jpg" href="../assets/images/medium bin.jpg"/>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Toastr CSS -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
  <style>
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
      margin-bottom: 1.5rem;
    }
    .card-header {
      padding: 1rem 1.25rem;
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
    .notification-list {
      list-style: none;
      padding: 0;
    }
    .notification-item {
      padding: 0.75rem 1.25rem;
      border-bottom: 1px solid rgba(0,0,0,0.05);
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .notification-item:last-child {
      border-bottom: none;
    }
    .notification-time {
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
    .status-badge.delivered {
      background-color: #d1e7ff;
      color: #084298;
    }
    .status-badge.cancelled {
      background-color: #f8d7da;
      color: #842029;
    }
    .task-table th {
      white-space: nowrap;
    }
    .task-table td {
      vertical-align: middle;
    }
    .badge-type {
      background-color: #e2e3e5;
      color: #383d41;
    }
    .stats-row {
      margin-bottom: 1.5rem;
    }
    .action-btn {
      padding: 0.25rem 0.5rem;
      font-size: 0.8rem;
    }
  </style>
</head>
<body>
  <div class="sidebar">
    <h1>♻️ WMS</h1>
    <h2>Rider</h2>
    <ul>
      <li><a href="dashboard.php" class="active">Dashboard</a></li>
      <li><a href="bin-requests.php">Assigned Bin Requests</a></li>
      <li><a href="pickups.php">Assigned Pickup Schedules</a></li>
      <li><a href="../logout.php">Logout</a></li>
    </ul>
  </div>

  <div class="main-content">
    <h1>Welcome, <?= $_SESSION['rider_first_name']; ?></h1>

    <div class="row stats-row g-4">
      <div class="col-md-6">
        <div class="card stats-card">
          <div class="card-body">
            <h5 class="card-title">🗑️ Assigned Bin Requests</h5>
            <div class="card-value"><?= count($assignedBinRequests->fetchAll()) ?></div>
            <!-- <small class="text-muted">(<?= $pendingBinCount ?> pending delivery)</small> -->
          </div>
        </div>
      </div>
      <div class="col-md-6">
        <div class="card stats-card">
          <div class="card-body">
            <h5 class="card-title">📅 Assigned Pickups</h5>
            <div class="card-value"><?= count($assignedPickups->fetchAll()) ?></div>
            <!-- <small class="text-muted">(<?= $pendingPickupCount ?> pending pickup)</small> -->
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-md-6">
        <div class="card">
          <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Recent Notifications</h5>
          </div>
          <div class="card-body">
            <ul class="notification-list">
              <?php foreach ($recentNotifications as $notification): ?>
              <li class="notification-item">
                <div>
                  <?= htmlspecialchars($notification['text']) ?>
                  <span class="notification-time"><?= date('M j, g:i a', strtotime($notification['time'])) ?></span>
                </div>
                <span class="badge status-badge <?= $notification['status'] ?>"><?= ucfirst($notification['status']) ?></span>
              </li>
              <?php endforeach; ?>
              <?php if (empty($recentNotifications)): ?>
                <li class="notification-item text-muted">No recent notifications</li>
              <?php endif; ?>
            </ul>
          </div>
        </div>
      </div>
      
      <div class="col-md-6">
        <div class="card">
          <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Today's Tasks</h5>
          </div>
          <div class="card-body">
            <?php 
            // Get today's date
            $today = date('Y-m-d');
            
            // Check for today's pickups
            $todaysPickups = $pdo->prepare("SELECT COUNT(*) 
                FROM pickups 
                WHERE rider_id = :rider_id 
                AND pickup_date = :today
                AND status = 'approved'");
            $todaysPickups->execute(['rider_id' => $rider_id, 'today' => $today]);
            $todaysPickupCount = $todaysPickups->fetchColumn();
            
            // Check for bin deliveries to do today
            $todaysBinDeliveries = $pdo->prepare("SELECT COUNT(*) 
                FROM bin_requests 
                WHERE rider_id = :rider_id 
                AND DATE(date) = :today
                AND status = 'approved'");
            $todaysBinDeliveries->execute(['rider_id' => $rider_id, 'today' => $today]);
            $todaysBinCount = $todaysBinDeliveries->fetchColumn();
            ?>
            
            <?php if ($todaysPickupCount > 0 || $todaysBinCount > 0): ?>
              <div class="alert alert-info">
                <strong>You have tasks scheduled for today:</strong>
                <ul class="mt-2 mb-0">
                  <?php if ($todaysBinCount > 0): ?>
                    <li><?= $todaysBinCount ?> bin delivery<?= $todaysBinCount > 1 ? 's' : '' ?> to complete</li>
                  <?php endif; ?>
                  <?php if ($todaysPickupCount > 0): ?>
                    <li><?= $todaysPickupCount ?> pickup<?= $todaysPickupCount > 1 ? 's' : '' ?> scheduled</li>
                  <?php endif; ?>
                </ul>
              </div>
            <?php else: ?>
              <div class="alert alert-success">
                No tasks scheduled for today. Check for new assignments.
              </div>
            <?php endif; ?>
            
            <div class="d-grid gap-2">
              <a href="bin-requests.php" class="btn btn-primary">View Bin Requests</a>
              <a href="pickups.php" class="btn btn-primary">View Pickup Schedules</a>
            </div>
          </div>
        </div>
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