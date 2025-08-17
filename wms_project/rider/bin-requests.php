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
    $request_id = $_POST['request_id'];
    $status = $_POST['status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE bin_requests SET status = ? WHERE id = ? AND rider_id = ?");
        $stmt->execute([$status, $request_id, $rider_id]);
        
        if ($stmt->rowCount() > 0) {
            $_SESSION['toast'] = ['type' => 'success', 'message' => 'Status updated successfully!'];
        } else {
            $_SESSION['toast'] = ['type' => 'error', 'message' => 'No changes made or request not found'];
        }
    } catch (PDOException $e) {
        $_SESSION['toast'] = ['type' => 'error', 'message' => 'Error updating status: ' . $e->getMessage()];
    }
    
    header("Location: bin-requests.php");
    exit();
}

// Fetch bin requests assigned to this rider
try {
    $binRequests = $pdo->prepare("
        SELECT br.*, u.first_name, u.last_name, u.phone, u.email,
               br.city, br.region, br.latitude, br.longitude
        FROM bin_requests br
        JOIN users u ON br.name = CONCAT(u.first_name, ' ', u.last_name)
        WHERE br.rider_id = :rider_id
        ORDER BY br.date DESC
    ");
    $binRequests->execute(['rider_id' => $rider_id]);
    $binRequests = $binRequests->fetchAll();
} catch (PDOException $e) {
    $_SESSION['toast'] = ['type' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
    $binRequests = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Bin Requests - Rider Dashboard</title>
  <link rel="stylesheet" href="../assets/css/admin dashboard.css">
  <link rel="shortcut icon" type="image/jpg" href="../assets/images/medium bin.jpg"/>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- DataTables CSS -->
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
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
    .status-badge.delivered {
      background-color: #d1ecf1;
      color: #0c5460;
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
      <li><a href="bin-requests.php" class="active">Assigned Bin Requests</a></li>
      <li><a href="pickups.php">Assigned Pickup Schedules</a></li>
      <li><a href="../logout.php">Logout</a></li>
    </ul>
  </div>

  <div class="main-content">
    <h1>Assigned Bin Requests</h1>

    <div class="card">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0">My Bin Delivery Assignments</h5>
      </div>
      <div class="card-body">
        <?php if (empty($binRequests)): ?>
          <div class="alert alert-info">
            You currently have no bin delivery assignments.
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table id="binRequestsTable" class="table table-striped table-hover">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Customer</th>
                  <th>Phone</th>
                  <th>Bin Type</th>
                  <th>Location</th>
                  <th>Date Requested</th>
                  <th>Payment Status</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($binRequests as $request): ?>
                <tr>
                  <td><?= $request['id'] ?></td>
                  <td><?= htmlspecialchars($request['first_name'] . ' ' . $request['last_name']) ?></td>
                  <td><?= htmlspecialchars($request['phone']) ?></td>
                  <td><?= ucfirst(htmlspecialchars($request['bin_type'])) ?></td>
                  <td>
                    <?= htmlspecialchars($request['city']) ?>, <?= htmlspecialchars($request['region']) ?><br>
                    <?php if (!empty($request['latitude']) && !empty($request['longitude'])): ?>
                      <a href="https://maps.google.com/?q=<?= $request['latitude'] ?>,<?= $request['longitude'] ?>" 
                         target="_blank" class="map-link">View on Map</a>
                    <?php endif; ?>
                  </td>
                  <td><?= date('M j, Y g:i a', strtotime($request['date'])) ?></td>
                  <td>
                    <span class="badge status-badge <?= $request['payment_status'] ?>">
                      <?= ucfirst($request['payment_status']) ?>
                    </span>
                  </td>
                  <td>
                    <span class="badge status-badge <?= $request['status'] ?>">
                      <?= ucfirst($request['status']) ?>
                    </span>
                  </td>
                  <td>
                    <?php if ($request['status'] !== 'delivered'): ?>
                      <button class="btn btn-sm btn-success" 
                              data-bs-toggle="modal" 
                              data-bs-target="#statusModal"
                              data-request-id="<?= $request['id'] ?>">
                        Mark Delivered
                      </button>
                    <?php else: ?>
                      <span class="btn btn-sm btn-outline-secondary disabled">Completed</span>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  
  <!-- Status Update Modal -->
  <div class="modal fade" id="statusModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Update Delivery Status</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form method="POST" action="bin-requests.php">
          <input type="hidden" name="request_id" id="modalRequestId">
          <input type="hidden" name="status" value="delivered">
          <div class="modal-body">
            <p>Are you sure you want to mark this bin request as delivered?</p>
            <p>This action cannot be undone.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" name="update_status" class="btn btn-success">Confirm Delivery</button>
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
      $('#binRequestsTable').DataTable({
        responsive: true,
        columnDefs: [
          { responsivePriority: 1, targets: 1 }, // Customer
          { responsivePriority: 2, targets: 8 }, // Actions
          { responsivePriority: 3, targets: 3 }, // Bin Type
          { responsivePriority: 4, targets: 4 }, // Location
          { responsivePriority: 5, targets: 2 }, // Phone
          { responsivePriority: 6, targets: 5 }, // Date
          { responsivePriority: 7, targets: 6 }, // Payment Status
          { responsivePriority: 8, targets: 7 }, // Status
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

      // Handle status modal
      var statusModal = document.getElementById('statusModal');
      statusModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        var requestId = button.getAttribute('data-request-id');
        var modal = this;
        modal.querySelector('#modalRequestId').value = requestId;
      });
    });
  </script>
</body>
</html>