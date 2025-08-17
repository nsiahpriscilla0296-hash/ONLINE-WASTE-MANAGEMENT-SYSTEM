<?php
session_start();

// Verify admin authentication
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true || $_SESSION['admin_role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

require_once '../includes/db.php';

// Handle user deletion
if (isset($_GET['delete'])) {
    $userId = $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $_SESSION['toast'] = ['type' => 'success', 'message' => 'User deleted successfully'];
        header("Location: manage-users.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['toast'] = ['type' => 'error', 'message' => 'Error deleting user: ' . $e->getMessage()];
        header("Location: manage-users.php");
        exit();
    }
}

// Handle new user creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = $_POST['first_name'];
    $lastName = $_POST['last_name'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    try {
        $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, username, email, phone, password, role) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$firstName, $lastName, $username, $email, $phone, $password, $role]);
        $_SESSION['toast'] = ['type' => 'success', 'message' => 'User created successfully'];
        header("Location: manage-users.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['toast'] = ['type' => 'error', 'message' => 'Error creating user: ' . $e->getMessage()];
        header("Location: manage-users.php");
        exit();
    }
}

// Fetch all users
try {
    $users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
} catch (PDOException $e) {
    $_SESSION['toast'] = ['type' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
    $users = []; // Set empty array to prevent errors in view
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Manage Users - Admin Dashboard</title>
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
    /* Toastr customization */
    .toast {
      font-size: 0.85rem;
    }
  </style>
</head>
<body>
  <div class="sidebar">
    <h1>♻️ WMS</h1>
    <h2>Admin</h2>
    <ul>
      <li><a href="admin-dashboard.php">Dashboard</a></li>
      <li><a href="manage-users.php" class="active">Manage Users</a></li>
      <li><a href="bin-requests.php">Manage Bin Requests</a></li>
      <li><a href="pickup-schedules.php">Manage Pickup Schedules</a></li>
      <li><a href="complaints.php">Complaints</a></li>
      <li><a href="contact-messages.php">Contact Messages</a></li>
      <li><a href="../logout.php">Logout</a></li>
    </ul>
  </div>

  <div class="main-content">
    <h1>Manage Users</h1>

    <div class="card mb-4">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Add New User</h5>
      </div>
      <div class="card-body">
        <form method="POST" id="userForm">
          <div class="row g-3">
            <div class="col-md-6">
              <label for="first_name" class="form-label">First Name</label>
              <input type="text" class="form-control" id="first_name" name="first_name" required>
            </div>
            <div class="col-md-6">
              <label for="last_name" class="form-label">Last Name</label>
              <input type="text" class="form-control" id="last_name" name="last_name" required>
            </div>
            <div class="col-md-6">
              <label for="username" class="form-label">Username</label>
              <input type="text" class="form-control" id="username" name="username" required>
            </div>
            <div class="col-md-6">
              <label for="email" class="form-label">Email</label>
              <input type="email" class="form-control" id="email" name="email" required>
            </div>
            <div class="col-md-6">
              <label for="phone" class="form-label">Phone</label>
              <input type="tel" class="form-control" id="phone" name="phone" required>
            </div>
            <div class="col-md-6">
              <label for="password" class="form-label">Password</label>
              <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <div class="col-md-6">
              <label for="role" class="form-label">Role</label>
              <select class="form-select" id="role" name="role" required>
                <option value="user">Resident</option>
                <option value="rider">Rider</option>
                <option value="admin">Admin</option>
              </select>
            </div>
            <div class="col-12">
              <button type="submit" class="btn btn-primary">Add User</button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0">User List</h5>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table id="usersTable" class="table table-striped table-hover">
            <thead>
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Username</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Role</th>
                <th>Created</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($users as $user): ?>
              <tr>
                <td><?= $user['id'] ?></td>
                <td><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></td>
                <td><?= htmlspecialchars($user['username']) ?></td>
                <td><?= htmlspecialchars($user['email']) ?></td>
                <td><?= htmlspecialchars($user['phone']) ?></td>
                <td>
                  <span class="badge 
                    <?= $user['role'] === 'admin' ? 'bg-danger' : 
                       ($user['role'] === 'rider' ? 'bg-warning text-dark' : 'bg-primary') ?>">
                    <?= ucfirst($user['role']) ?>
                  </span>
                </td>
                <td><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
                <td>
                  <a href="edit-user.php?id=<?= $user['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                  <a href="manage-users.php?delete=<?= $user['id'] ?>" class="btn btn-sm btn-outline-danger delete-user" 
                     data-user-id="<?= $user['id'] ?>" data-user-name="<?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?>">Delete</a>
                </td>
              </tr>
              <?php endforeach; ?>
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
      $('#usersTable').DataTable({
        responsive: true,
        columnDefs: [
          { responsivePriority: 1, targets: 1 }, // Name
          { responsivePriority: 2, targets: 7 }, // Actions
          { responsivePriority: 3, targets: 2 }, // Username
          { responsivePriority: 4, targets: 3 }, // Email
          { responsivePriority: 5, targets: 5 }, // Role
          { responsivePriority: 6, targets: 4 }, // Phone
          { responsivePriority: 7, targets: 6 }, // Created
          { responsivePriority: 8, targets: 0 }  // ID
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

      // Confirm before deleting user
      $(document).on('click', '.delete-user', function(e) {
        e.preventDefault();
        const userId = $(this).data('user-id');
        const userName = $(this).data('user-name');
        const deleteUrl = $(this).attr('href');
        
        // Use Toastr confirmation (custom implementation)
        const toast = toastr.warning(
          `<div class="toast-confirm">
            <p>Are you sure you want to delete user: <strong>${userName}</strong>?</p>
            <div class="text-end mt-2">
              <button class="btn btn-sm btn-danger confirm-delete">Delete</button>
              <button class="btn btn-sm btn-secondary cancel-delete">Cancel</button>
            </div>
          </div>`,
          'Confirm Deletion',
          {
            timeOut: 0,
            extendedTimeOut: 0,
            closeButton: false,
            tapToDismiss: false
          }
        );
        
        // Handle confirm button click
        $(document).on('click', '.confirm-delete', function() {
          toastr.clear(toast);
          window.location.href = deleteUrl;
        });
        
        // Handle cancel button click
        $(document).on('click', '.cancel-delete', function() {
          toastr.clear(toast);
          toastr.info('Deletion cancelled', 'Operation Cancelled');
        });
        
        return false;
      });

      // Form submission feedback
      $('#userForm').on('submit', function() {
        toastr.info('Processing your request...', 'Please wait');
      });
    });
  </script>
</body>
</html>