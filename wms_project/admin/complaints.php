<?php
session_start();

// Verify admin authentication
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true || $_SESSION['admin_role'] !== 'admin') {
    $_SESSION['toast'] = ['type' => 'error', 'message' => 'Please login to access admin panel'];
    header("Location: login.php");
    exit();
}

require_once '../includes/db.php';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $complaintId = $_POST['complaint_id'] ?? null;
    $newStatus = $_POST['status'] ?? null;
    
    if ($complaintId && $newStatus) {
        try {
            $stmt = $pdo->prepare("UPDATE complaints SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$newStatus, $complaintId]);
            
            $_SESSION['toast'] = ['type' => 'success', 'message' => 'Complaint status updated successfully'];
            header("Location: complaints.php");
            exit();
        } catch (PDOException $e) {
            $_SESSION['toast'] = ['type' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
}

// Fetch complaints from database with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Build filter query
$filter = $_GET['filter'] ?? 'all';
$whereClause = '';
$params = [];
$queryParams = [];

if ($filter !== 'all' && in_array($filter, ['pending', 'resolved', 'rejected'])) {
    $whereClause = 'WHERE status = ?';
    $params[] = $filter;
    $queryParams['filter'] = $filter;
}

try {
    // Get total count for pagination
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM complaints $whereClause");
    $countStmt->execute($params);
    $totalComplaints = $countStmt->fetchColumn();
    $totalPages = ceil($totalComplaints / $perPage);
    
    // Get complaints data with user information
    $stmt = $pdo->prepare("
        SELECT c.*, u.email, u.phone 
        FROM complaints c
        JOIN users u ON c.user_id = u.id
        $whereClause
        ORDER BY c.created_at DESC
        LIMIT $perPage OFFSET $offset
    ");
    $stmt->execute($params);
    $complaints = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $_SESSION['toast'] = ['type' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
    $complaints = [];
    $totalPages = 1;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Manage Complaints | Admin Dashboard</title>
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
    .status-badge.resolved {
      background-color: #d4edda;
      color: #155724;
    }
    .status-badge.rejected {
      background-color: #f8d7da;
      color: #721c24;
    }
    .complaint-type {
      font-weight: bold;
    }
    .complaint-type.missed_pickup {
      color: #dc3545;
    }
    .complaint-type.damaged_bin {
      color: #fd7e14;
    }
    .complaint-type.billing {
      color: #6610f2;
    }
    .complaint-type.other {
      color: #6c757d;
    }
    .pagination .page-item.active .page-link {
      background-color: #0d6efd;
      border-color: #0d6efd;
    }
    .filter-badge {
      cursor: pointer;
    }
    /* Toastr customization */
    .toast {
      font-size: 0.85rem;
    }
    .table-responsive {
      overflow-x: auto;
    }
    .table th {
      white-space: nowrap;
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
      <li><a href="pickup-schedules.php">Manage Pickup Schedules</a></li>
      <li><a href="complaints.php" class="active">Complaints</a></li>
      <li><a href="contact-messages.php">Contact Messages</a></li>
      <li><a href="../logout.php">Logout</a></li>
    </ul>
  </div>

  <div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h1>Manage Complaints</h1>
      <div>
        <span class="me-2">Filter:</span>
        <div class="btn-group" role="group">
          <a href="complaints.php?filter=all" class="btn btn-sm btn-outline-primary <?= $filter === 'all' ? 'active' : '' ?>">All</a>
          <a href="complaints.php?filter=pending" class="btn btn-sm btn-outline-warning <?= $filter === 'pending' ? 'active' : '' ?>">Pending</a>
          <a href="complaints.php?filter=resolved" class="btn btn-sm btn-outline-success <?= $filter === 'resolved' ? 'active' : '' ?>">Resolved</a>
          <a href="complaints.php?filter=rejected" class="btn btn-sm btn-outline-danger <?= $filter === 'rejected' ? 'active' : '' ?>">Rejected</a>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <?php if (empty($complaints)): ?>
          <div class="alert alert-info">No complaints found</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>User</th>
                  <th>Type</th>
                  <th>Description</th>
                  <th>Date</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($complaints as $complaint): 
                  $complaintId = $complaint['id'] ?? 0;
                  $complaintName = htmlspecialchars($complaint['name'] ?? '');
                  $complaintEmail = $complaint['email'] ?? '';
                  $complaintPhone = $complaint['phone'] ?? '';
                  $complaintType = $complaint['complaint_type'] ?? 'other';
                  $complaintDescription = htmlspecialchars($complaint['description'] ?? '');
                  $complaintStatus = $complaint['status'] ?? 'pending';
                  $createdAt = $complaint['created_at'] ?? date('Y-m-d H:i:s');
                  $updatedAt = $complaint['updated_at'] ?? $createdAt;
                ?>
                <tr>
                  <td>#<?= $complaintId ?></td>
                  <td>
                    <div><?= $complaintName ?></div>
                    <small class="text-muted"><?= $complaintEmail ?></small>
                  </td>
                  <td>
                    <span class="complaint-type <?= $complaintType ?>">
                      <?= ucfirst(str_replace('_', ' ', $complaintType)) ?>
                    </span>
                  </td>
                  <td>
                    <div class="text-truncate" style="max-width: 250px;" title="<?= $complaintDescription ?>">
                      <?= $complaintDescription ?>
                    </div>
                  </td>
                  <td><?= date('M j, Y', strtotime($createdAt)) ?></td>
                  <td>
                    <span class="status-badge <?= $complaintStatus ?>">
                      <?= ucfirst($complaintStatus) ?>
                    </span>
                  </td>
                  <td>
                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#complaintModal<?= $complaintId ?>">
                      View/Update
                    </button>
                  </td>
                </tr>
                
                <!-- Complaint Detail Modal -->
                <div class="modal fade" id="complaintModal<?= $complaintId ?>" tabindex="-1" aria-labelledby="complaintModalLabel<?= $complaintId ?>" aria-hidden="true">
                  <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title" id="complaintModalLabel<?= $complaintId ?>">
                          Complaint #<?= $complaintId ?> - 
                          <span class="complaint-type <?= $complaintType ?>">
                            <?= ucfirst(str_replace('_', ' ', $complaintType)) ?>
                          </span>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                      </div>
                      <div class="modal-body">
                        <div class="row mb-3">
                          <div class="col-md-6">
                            <h6>User Information</h6>
                            <p>
                              <strong>Name:</strong> <?= $complaintName ?><br>
                              <strong>Email:</strong> <?= $complaintEmail ?><br>
                              <strong>Phone:</strong> <?= $complaintPhone ?><br>
                              <strong>Submitted:</strong> <?= date('M j, Y g:i a', strtotime($createdAt)) ?>
                            </p>
                          </div>
                          <div class="col-md-6">
                            <h6>Complaint Details</h6>
                            <p>
                              <strong>Status:</strong> 
                              <span class="status-badge <?= $complaintStatus ?>">
                                <?= ucfirst($complaintStatus) ?>
                              </span><br>
                              <strong>Last Updated:</strong> <?= date('M j, Y g:i a', strtotime($updatedAt)) ?>
                            </p>
                          </div>
                        </div>
                        
                        <div class="mb-3">
                          <h6>Description</h6>
                          <div class="p-3 bg-light rounded">
                            <?= nl2br($complaintDescription) ?>
                          </div>
                        </div>
                        
                        <form method="POST" action="complaints.php">
                          <input type="hidden" name="complaint_id" value="<?= $complaintId ?>">
                          <div class="mb-3">
                            <label for="status<?= $complaintId ?>" class="form-label">Update Status</label>
                            <select class="form-select" id="status<?= $complaintId ?>" name="status" required>
                              <option value="pending" <?= $complaintStatus === 'pending' ? 'selected' : '' ?>>Pending</option>
                              <option value="resolved" <?= $complaintStatus === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                              <option value="rejected" <?= $complaintStatus === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            </select>
                          </div>
                          <div class="d-flex justify-content-end">
                            <button type="button" class="btn btn-secondary me-2" data-bs-dismiss="modal">Close</button>
                            <button type="submit" name="update_status" class="btn btn-primary">Save Changes</button>
                          </div>
                        </form>
                      </div>
                    </div>
                  </div>
                </div>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          
          <!-- Pagination -->
          <nav aria-label="Complaints pagination">
            <ul class="pagination justify-content-center">
              <?php if ($page > 1): ?>
                <li class="page-item">
                  <a class="page-link" href="?page=<?= $page - 1 ?><?= !empty($queryParams) ? '&' . http_build_query($queryParams) : '' ?>" aria-label="Previous">
                    <span aria-hidden="true">&laquo;</span>
                  </a>
                </li>
              <?php endif; ?>
              
              <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                  <a class="page-link" href="?page=<?= $i ?><?= !empty($queryParams) ? '&' . http_build_query($queryParams) : '' ?>"><?= $i ?></a>
                </li>
              <?php endfor; ?>
              
              <?php if ($page < $totalPages): ?>
                <li class="page-item">
                  <a class="page-link" href="?page=<?= $page + 1 ?><?= !empty($queryParams) ? '&' . http_build_query($queryParams) : '' ?>" aria-label="Next">
                    <span aria-hidden="true">&raquo;</span>
                  </a>
                </li>
              <?php endif; ?>
            </ul>
          </nav>
        <?php endif; ?>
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