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

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $pickup_id = $_POST['pickup_id'];
    $status = $_POST['status'];
    
    try {
        // Update pickup status
        $stmt = $pdo->prepare("UPDATE pickups SET status = ? WHERE id = ? AND rider_id = ?");
        $stmt->execute([$status, $pickup_id, $rider_id]);
        
        $_SESSION['toast'] = ['type' => 'success', 'message' => 'Pickup status updated successfully!'];
    } catch (PDOException $e) {
        $_SESSION['toast'] = ['type' => 'error', 'message' => 'Error updating status: ' . $e->getMessage()];
    }
    
    header("Location: pickups.php");
    exit();
}

// Fetch all pickups assigned to this rider
try {
    $pickups = $pdo->prepare("
        SELECT p.*, u.first_name, u.last_name, u.phone as user_phone
        FROM pickups p
        JOIN users u ON p.name = CONCAT(u.first_name, ' ', u.last_name)
        WHERE p.rider_id = :rider_id
        ORDER BY p.pickup_date DESC, p.pickup_time DESC
    ");
    $pickups->execute(['rider_id' => $rider_id]);
    $pickups = $pickups->fetchAll();
    
    // Count pickups by status
    $statusCounts = [
        'approved' => 0,
        'completed' => 0,
        'cancelled' => 0
    ];
    
    foreach ($pickups as $pickup) {
        if (isset($statusCounts[$pickup['status']])) {
            $statusCounts[$pickup['status']]++;
        }
    }
    
} catch (PDOException $e) {
    $_SESSION['toast'] = ['type' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
    $pickups = [];
    $statusCounts = [
        'approved' => 0,
        'completed' => 0,
        'cancelled' => 0
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Pickup Schedules - Rider Dashboard</title>
  <link rel="stylesheet" href="../assets/css/admin dashboard.css">
  <link rel="shortcut icon" type="image/jpg" href="../assets/images/medium bin.jpg"/>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- DataTables CSS -->
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
  <!-- Toastr CSS -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
  <style>
    /* Match dashboard styling */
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
    .table {
      font-size: 0.85rem;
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
    /* Status badges */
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
    .status-badge.cancelled {
      background-color: #f8d7da;
      color: #721c24;
    }
    .status-badge.paid {
      background-color: #d4edda;
      color: #155724;
    }
    .status-badge.unpaid {
      background-color: #f8d7da;
      color: #721c24;
    }
    .map-link {
      color: #0d6efd;
      text-decoration: underline;
      cursor: pointer;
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
      <li><a href="dashboard.php">Dashboard</a></li>
      <li><a href="bin-requests.php">Assigned Bin Requests</a></li>
      <li><a href="pickups.php" class="active">Assigned Pickup Schedules</a></li>
      <li><a href="../logout.php">Logout</a></li>
    </ul>
  </div>

  <div class="main-content">
    <h1>Pickup Schedules</h1>
    
    <!-- <div class="row stats-row g-4">
      <div class="col-md-4">
        <div class="card stats-card">
          <div class="card-body">
            <h5 class="card-title">📅 Assigned Pickups</h5>
            <div class="card-value"><?= count($pickups) ?></div>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card stats-card">
          <div class="card-body">
            <h5 class="card-title">🔄 Pending Pickups</h5>
            <div class="card-value"><?= $statusCounts['approved'] ?></div>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card stats-card">
          <div class="card-body">
            <h5 class="card-title">✅ Completed Pickups</h5>
            <div class="card-value"><?= $statusCounts['completed'] ?></div>
          </div>
        </div>
      </div>
    </div> -->

    <div class="card">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Your Assigned Pickups</h5>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table id="pickupsTable" class="table table-striped table-hover">
            <thead>
              <tr>
                <th>ID</th>
                <th>Customer</th>
                <th>Phone</th>
                <th>Date & Time</th>
                <th>Waste Type</th>
                <th>Location</th>
                <th>Payment</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($pickups as $pickup): ?>
              <tr>
                <td><?= $pickup['id'] ?></td>
                <td><?= htmlspecialchars($pickup['first_name'] . ' ' . $pickup['last_name']) ?></td>
                <td><?= htmlspecialchars($pickup['user_phone']) ?></td>
                <td>
                  <?= date('M j, Y', strtotime($pickup['pickup_date'])) ?><br>
                  <?= htmlspecialchars($pickup['pickup_time']) ?>
                </td>
                <td><?= htmlspecialchars($pickup['waste_type']) ?></td>
                <td>
                  <?= htmlspecialchars($pickup['city']) ?>, <?= htmlspecialchars($pickup['region']) ?><br>
                  <a href="https://maps.google.com/?q=<?= $pickup['latitude'] ?>,<?= $pickup['longitude'] ?>" 
                     target="_blank" class="map-link">View on Map</a>
                </td>
                <td>
                  <span class="badge status-badge <?= $pickup['payment_status'] ?>">
                    <?= ucfirst($pickup['payment_status']) ?>
                  </span>
                </td>
                <td>
                  <span class="badge status-badge <?= $pickup['status'] ?>">
                    <?= ucfirst($pickup['status']) ?>
                  </span>
                </td>
                <td>
                  <?php if ($pickup['status'] == 'approved'): ?>
                    <form method="POST" action="pickups.php" style="display: inline;">
                      <input type="hidden" name="pickup_id" value="<?= $pickup['id'] ?>">
                      <input type="hidden" name="status" value="completed">
                      <button type="submit" name="update_status" class="btn btn-sm btn-success action-btn">
                        Mark Completed
                      </button>
                    </form>
                  <?php elseif ($pickup['status'] == 'completed'): ?>
                    <span class="btn btn-sm btn-outline-secondary disabled action-btn">
                      Completed
                    </span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($pickups)): ?>
                <tr>
                  <td colspan="9" class="text-center text-muted">No pickups assigned to you yet</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Bootstrap JS Bundle with Popper -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <!-- jQuery -->
  <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
  <!-- DataTables JS -->
  <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
  <!-- Toastr JS -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
  
  <script>
    $(document).ready(function() {
      // Initialize DataTable
      $('#pickupsTable').DataTable({
        responsive: true,
        columnDefs: [
          { responsivePriority: 1, targets: 1 }, // Customer
          { responsivePriority: 2, targets: 8 }, // Actions
          { responsivePriority: 3, targets: 3 }, // Date & Time
          { responsivePriority: 4, targets: 5 }, // Location
          { responsivePriority: 5, targets: 4 }, // Waste Type
          { responsivePriority: 6, targets: 7 }, // Status
          { responsivePriority: 7, targets: 6 }, // Payment
          { responsivePriority: 8, targets: 2 }, // Phone
          { responsivePriority: 9, targets: 0 }  // ID
        ],
        pageLength: 10,
        lengthMenu: [5, 10, 25, 50, 100]
      });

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