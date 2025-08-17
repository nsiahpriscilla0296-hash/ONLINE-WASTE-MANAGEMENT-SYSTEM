<?php
session_start();

// Verify admin authentication
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true || $_SESSION['admin_role'] !== 'admin') {
    $_SESSION['toast'] = ['type' => 'error', 'message' => 'Please login as admin first'];
    header("Location: login.php");
    exit();
}

require_once '../includes/db.php';

// Get user ID from URL
$userId = $_GET['id'] ?? null;

if (!$userId) {
    $_SESSION['toast'] = ['type' => 'error', 'message' => 'User ID not specified'];
    header("Location: manage-users.php");
    exit();
}

// Fetch user data
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        $_SESSION['toast'] = ['type' => 'error', 'message' => 'User not found'];
        header("Location: manage-users.php");
        exit();
    }
} catch (PDOException $e) {
    $_SESSION['toast'] = ['type' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
    header("Location: manage-users.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = $_POST['first_name'];
    $lastName = $_POST['last_name'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $role = $_POST['role'];
    $password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_DEFAULT) : null;

    try {
        if ($password) {
            $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, username = ?, email = ?, phone = ?, role = ?, password = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$firstName, $lastName, $username, $email, $phone, $role, $password, $userId]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, username = ?, email = ?, phone = ?, role = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$firstName, $lastName, $username, $email, $phone, $role, $userId]);
        }

        $_SESSION['toast'] = ['type' => 'success', 'message' => 'User updated successfully'];
        header("Location: manage-users.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['toast'] = ['type' => 'error', 'message' => 'Error updating user: ' . $e->getMessage()];
        header("Location: edit-user.php?id=" . $userId);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Edit User - Admin Dashboard</title>
  <link rel="stylesheet" href="../assets/css/admin dashboard.css">
  <link rel="shortcut icon" type="image/jpg" href="../assets/images/medium bin.jpg"/>
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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
    .form-label {
      font-size: 0.9rem;
      margin-bottom: 0.3rem;
    }
    .btn {
      font-size: 0.8rem;
      padding: 0.25rem 0.5rem;
    }
    dl dt {
      font-size: 0.85rem;
    }
    dl dd {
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
      <li><a href="manage-users.php">Manage Users</a></li>
      <li><a href="bin-requests.php">Manage Bin Requests</a></li>
      <li><a href="pickup-schedules.php">Manage Pickup Schedules</a></li>
      <li><a href="complaints.php">Complaints</a></li>
      <li><a href="contact-messages.php">Contact Messages</a></li>
      <li><a href="../logout.php">Logout</a></li>
    </ul>
  </div>

  <div class="main-content">
    <h1>Edit User: <?= htmlspecialchars($user['first_name'] . ' ' . htmlspecialchars($user['last_name'])) ?></h1>

    <div class="card">
      <div class="card-header bg-primary text-white">
        <h5 class="mb-0">User Information</h5>
      </div>
      <div class="card-body">
        <form method="POST">
          <div class="row g-3">
            <div class="col-md-6">
              <label for="first_name" class="form-label">First Name</label>
              <input type="text" class="form-control" id="first_name" name="first_name" 
                     value="<?= htmlspecialchars($user['first_name']) ?>" required>
            </div>
            <div class="col-md-6">
              <label for="last_name" class="form-label">Last Name</label>
              <input type="text" class="form-control" id="last_name" name="last_name" 
                     value="<?= htmlspecialchars($user['last_name']) ?>" required>
            </div>
            <div class="col-md-6">
              <label for="username" class="form-label">Username</label>
              <input type="text" class="form-control" id="username" name="username" 
                     value="<?= htmlspecialchars($user['username']) ?>" required>
            </div>
            <div class="col-md-6">
              <label for="email" class="form-label">Email</label>
              <input type="email" class="form-control" id="email" name="email" 
                     value="<?= htmlspecialchars($user['email']) ?>" required>
            </div>
            <div class="col-md-6">
              <label for="phone" class="form-label">Phone</label>
              <input type="tel" class="form-control" id="phone" name="phone" 
                     value="<?= htmlspecialchars($user['phone']) ?>" required>
            </div>
            <div class="col-md-6">
              <label for="password" class="form-label">Password (leave blank to keep current)</label>
              <input type="password" class="form-control" id="password" name="password">
            </div>
            <div class="col-md-6">
              <label for="role" class="form-label">Role</label>
              <select class="form-select" id="role" name="role" required>
                <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>Resident</option>
                <option value="rider" <?= $user['role'] === 'rider' ? 'selected' : '' ?>>Rider</option>
                <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
              </select>
            </div>
            <div class="col-12">
              <button type="submit" class="btn btn-primary">Update User</button>
              <a href="manage-users.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
          </div>
        </form>
      </div>
    </div>

    <div class="card mt-4">
      <div class="card-header bg-info text-white">
        <h5 class="mb-0">User Activity</h5>
      </div>
      <div class="card-body">
        <dl class="row">
          <dt class="col-sm-3">Account Created</dt>
          <dd class="col-sm-9"><?= date('M j, Y g:i a', strtotime($user['created_at'])) ?></dd>
          
          <dt class="col-sm-3">Last Updated</dt>
          <dd class="col-sm-9">
            <?= $user['updated_at'] ? date('M j, Y g:i a', strtotime($user['updated_at'])) : 'Never' ?>
          </dd>
        </dl>
      </div>
    </div>
  </div>

  <!-- Bootstrap JS Bundle with Popper -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <!-- jQuery -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <!-- Toastr JS -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
  
  <script>
    // Display toast notifications
    $(document).ready(function() {
      <?php if (isset($_SESSION['toast'])): ?>
        toastr.<?= $_SESSION['toast']['type'] ?>('<?= $_SESSION['toast']['message'] ?>');
        <?php unset($_SESSION['toast']); ?>
      <?php endif; ?>
    });
  </script>
</body>
</html>