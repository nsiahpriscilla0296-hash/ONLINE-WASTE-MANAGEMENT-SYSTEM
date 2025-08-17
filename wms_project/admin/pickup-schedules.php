<?php
session_start();

// Verify admin authentication
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true || $_SESSION['admin_role'] !== 'admin') {
    $_SESSION['toast'] = ['type' => 'error', 'message' => 'Please login to access admin panel'];
    header("Location: login.php");
    exit();
}

require_once '../includes/db.php';

// Handle rider assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_rider'])) {
    $pickup_id = $_POST['pickup_id'];
    $rider_id = $_POST['rider_id'];
    
    try {
        // Update pickup status and assign rider
        $stmt = $pdo->prepare("UPDATE pickups SET status = 'approved', rider_id = ? WHERE id = ?");
        $stmt->execute([$rider_id, $pickup_id]);
        
        $_SESSION['toast'] = ['type' => 'success', 'message' => 'Rider assigned successfully!'];
    } catch (PDOException $e) {
        $_SESSION['toast'] = ['type' => 'error', 'message' => 'Error assigning rider: ' . $e->getMessage()];
    }
    
    header("Location: pickup-schedules.php");
    exit();
}

// Fetch all pickup requests
try {
    $pickups = $pdo->query("
        SELECT p.*, u.first_name, u.last_name, u.phone as user_phone,
               r.first_name as rider_first, r.last_name as rider_last
        FROM pickups p
        JOIN users u ON p.name = CONCAT(u.first_name, ' ', u.last_name)
        LEFT JOIN users r ON p.rider_id = r.id
        ORDER BY p.pickup_date DESC, p.pickup_time DESC
    ")->fetchAll();
    
    // Fetch all riders for the dropdown
    $riders = $pdo->query("SELECT id, first_name, last_name FROM users WHERE role = 'rider'")->fetchAll();
} catch (PDOException $e) {
    $_SESSION['toast'] = ['type' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
    $pickups = []; // Set empty array to prevent errors in view
    $riders = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Pickup Schedules - Admin Dashboard</title>
  <link rel="stylesheet" href="../assets/css/admin dashboard.css">
  <link rel="shortcut icon" type="image/jpg" href="../assets/images/medium bin.jpg"/>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- DataTables CSS -->
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
  <!-- Toastr CSS -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
  <style>
    /* Custom styles to match admin-dashboard.php */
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
    }
    .table {
      font-size: 0.85rem;
    }
    .form-label {
      font-size: 0.9rem;
      margin-bottom: 0.3rem;
    }
    .btn {
      font-size: 0.8rem;
      padding: 0.25rem 0.5rem;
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
    /* Modal styles */
    .modal-content {
      font-size: 0.9rem;
    }
    /* Toastr customization */
    .toast {
      font-size: 0.85rem;
    }
    .map-link {
      color: #0d6efd;
      text-decoration: underline;
      cursor: pointer;
    }
  </style>
</head>
<body>
  <div class="sidebar">
    <h1>♻️ WMS</h1>
    <h2>Admin</h2>
    <ul>
      <li><a href="admin-dashboard.php">Dashboard</a></li>
      <li><a href="manage-users.php">Manage Users</a></li>
      <li><a href="bin-requests.php">Manage Bin Requests</a></li>
      <li><a href="pickup-schedules.php" class="active">Manage Pickup Schedules</a></li>
      <li><a href="complaints.php">Complaints</a></li>
      <li><a href="contact-messages.php">Contact Messages</a></li>
      <li><a href="../logout.php">Logout</a></li>
    </ul>
  </div>

  <div class="main-content">
    <h1>Pickup Schedules Management</h1>

    <div class="card">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Pickup Requests</h5>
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
                <th>Assigned Rider</th>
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
                  <?= $pickup['rider_first'] ? htmlspecialchars($pickup['rider_first'] . ' ' . $pickup['rider_last']) : 'Not Assigned' ?>
                </td>
                <td>
                  <?php if ($pickup['status'] == 'pending'): ?>
                    <button class="btn btn-sm btn-primary" 
                            onclick="openAssignModal(<?= $pickup['id'] ?>)">
                      Assign Rider
                    </button>
                  <?php elseif ($pickup['status'] == 'approved'): ?>
                    <button class="btn btn-sm btn-success" 
                            onclick="markAsCompleted(<?= $pickup['id'] ?>)">
                      Mark Completed
                    </button>
                  <?php else: ?>
                    <span class="btn btn-sm btn-outline-secondary disabled">
                      <?= ucfirst($pickup['status']) ?>
                    </span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  
  <!-- Assign Rider Modal -->
  <div class="modal fade" id="assignModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Assign Rider</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form method="POST" action="pickup-schedules.php">
          <input type="hidden" name="pickup_id" id="modalPickupId">
          <div class="modal-body">
            <div class="mb-3">
              <label for="rider_id" class="form-label">Select Rider:</label>
              <select class="form-select" name="rider_id" id="rider_id" required>
                <option value="">-- Select Rider --</option>
                <?php foreach ($riders as $rider): ?>
                  <option value="<?= $rider['id'] ?>">
                    <?= htmlspecialchars($rider['first_name'] . ' ' . $rider['last_name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" name="assign_rider" class="btn btn-primary">Assign Rider</button>
          </div>
        </form>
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
          { responsivePriority: 2, targets: 9 }, // Actions
          { responsivePriority: 3, targets: 3 }, // Date & Time
          { responsivePriority: 4, targets: 5 }, // Location
          { responsivePriority: 5, targets: 4 }, // Waste Type
          { responsivePriority: 6, targets: 7 }, // Status
          { responsivePriority: 7, targets: 6 }, // Payment
          { responsivePriority: 8, targets: 2 }, // Phone
          { responsivePriority: 9, targets: 8 }, // Assigned Rider
          { responsivePriority: 10, targets: 0 }  // ID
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

      // Initialize Bootstrap modal
      var assignModal = new bootstrap.Modal(document.getElementById('assignModal'));
      
      // Function to open modal
      window.openAssignModal = function(pickupId) {
        document.getElementById('modalPickupId').value = pickupId;
        assignModal.show();
      }
      
      // Function to mark pickup as completed
      window.markAsCompleted = function(pickupId) {
        if (confirm('Are you sure you want to mark this pickup as completed?')) {
          $.post('update-pickup-status.php', {
            pickup_id: pickupId,
            status: 'completed',
            action: 'update_status'
          }, function(response) {
            if (response.success) {
              toastr.success('Pickup marked as completed');
              setTimeout(() => location.reload(), 1500);
            } else {
              toastr.error(response.message || 'Error updating status');
            }
          }).fail(function() {
            toastr.error('Server error occurred');
          });
        }
      }
    });
  </script>
</body>
</html>